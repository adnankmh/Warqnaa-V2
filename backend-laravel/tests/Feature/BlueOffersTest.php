<?php
namespace Tests\Feature;

use App\Http\Controllers\CommerceAdminController;
use App\Models\{User,Wallet,Profile,StoreItem,StoreOffer};
use App\Services\Commerce\StoreOfferPricingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlueOffersTest extends TestCase
{
    use RefreshDatabase;
    private const URL = '/admin/commerce/offers';

    private function setupCampaign(): array
    {
        $this->travelTo(now()->setDate(2027,1,31)->setTime(12,0));
        $this->actingAs(User::factory()->create(['is_admin'=>true,'admin_permissions'=>['commerce'=>true]]));
        StoreItem::create(['key'=>'wave703','name'=>['ar'=>'الموج','en'=>'Wave'],'category'=>'profile_cover',
            'price'=>1001,'active'=>true,'payload'=>['cover'=>'wave703','r91_price_normalized'=>true,'r91_base_price'=>1001]]);
        return ['intent'=>'save','key'=>'blue703','items'=>['wave703'],'title_ar'=>'عرض الموج','title_en'=>'Wave deal',
            'discount_percent'=>25,'starts_at'=>'2027-01-31T12:00','active'=>1,'cadence'=>'monthly'];
    }

    public function test_calendar_preview_and_competing_discounts(): void
    {
        $data=$this->setupCampaign();
        $this->get(self::URL)->assertOk()->assertSee('عروض التوكنز');
        $this->from(self::URL)->post(self::URL,['intent'=>'preview']+$data)->assertSessionHasNoErrors()
            ->assertSessionHas('offer_preview',fn($preview)=>$preview['rows'][0]['price']===751 && $preview['end']==='2027-02-28 12:00');
        $this->assertDatabaseMissing('store_offers',['key'=>'blue703']);
        $this->get(self::URL)->assertOk()->assertSee('751');
        $this->post(self::URL,$data)->assertSessionHas('offer_saved');
        $first=StoreOffer::where('key','blue703')->firstOrFail();
        $this->get(self::URL.'?edit='.$first->id)->assertOk()->assertSee(CommerceAdminController::revision($first));
        $this->post(self::URL,['intent'=>'preview','key'=>'less','discount_percent'=>15]+$data)
            ->assertSessionHas('offer_preview',fn($preview)=>$preview['rows'][0]['winner']==='blue703');
        $this->post(self::URL,['key'=>'strong','discount_percent'=>40,'cadence'=>'daily']+$data)->assertSessionHas('offer_saved');
        $pricing=app(StoreOfferPricingService::class);
        $item=StoreItem::where('key','wave703')->firstOrFail();
        $this->assertSame(601,$pricing->quote($item)['price']);
        $this->travelTo(now()->addDay());
        $this->assertSame(751,$pricing->quote($item)['price']);
        $this->assertSame('monthly',$pricing->quote($item)['offer_cadence']);
        $this->travelTo($first->ends_at);
        $this->assertSame(1001,$pricing->quote($item)['price']);
    }

    public function test_rights_audit_stale_changes_and_invalid_products(): void
    {
        $data=$this->setupCampaign();
        $this->post(self::URL,['items'=>['unknown']]+$data)->assertSessionHasErrors('items');
        $this->post(self::URL,['cadence'=>'custom']+$data)->assertSessionHasErrors('ends_at');
        $this->post(self::URL,$data)->assertSessionHas('offer_saved');
        $offer=StoreOffer::where('key','blue703')->firstOrFail();
        $id=$offer->id;
        $revision=CommerceAdminController::revision($offer);
        $this->post(self::URL.'/'.$id.'/toggle',compact('revision'))->assertSessionHas('offer_saved');
        $this->assertFalse($offer->refresh()->active);
        $this->post(self::URL,['offer_id'=>$id,'revision'=>$revision]+$data)->assertStatus(409);
        $this->assertDatabaseHas('admin_audit_logs',['target_id'=>$id,'action'=>'commerce.offer.toggle']);
        $this->post(self::URL,['offer_id'=>$id,'revision'=>CommerceAdminController::revision($offer),'title_en'=>'Wave 2']+$data)
            ->assertSessionHas('offer_saved');
        $this->assertSame('Wave 2',$offer->refresh()->title['en']);
        $this->actingAs(User::factory()->create(['is_admin'=>true,'admin_permissions'=>['clubs'=>true]]));
        $this->get(self::URL)->assertForbidden();
        $this->post(self::URL,$data)->assertForbidden();
        $this->post(self::URL.'/'.$id.'/toggle',compact('revision'))->assertForbidden();
    }

    public function test_real_web_and_mobile_charges_match_offer_and_reject_old_prices(): void
    {
        $data=$this->setupCampaign();
        $this->post(self::URL,['cadence'=>'weekly','ends_at'=>'2027-01-31T15:00']+$data)->assertSessionHas('offer_saved');
        foreach (['web','mobile'] as $channel) {
            $player=User::factory()->create();
            Wallet::create(['user_id'=>$player->id,'tokens'=>2000,'gems'=>0]);
            Profile::create(['user_id'=>$player->id,'display_name'=>$player->username,'country_code'=>'PS','country_name'=>'Palestine']);
            $this->actingAs($player);
            $item=StoreItem::where('key','wave703')->firstOrFail();
            if ($channel==='web') {
                $this->get('/store')->assertOk()->assertSee('عرض الموج')->assertSee('751');
                $url=route('store.buy',$item);
                $this->postJson($url,['expected_price'=>1001])->assertJsonPath('ok',false);
            } else {
                $rows=$this->getJson('/api/mobile/v1/bootstrap')->assertOk()->json('store');
                $row=collect($rows)->firstWhere('key','wave703');
                $this->assertSame('weekly',$row['offer_cadence']);
                $this->assertSame(250,$row['savings']);
                $this->assertSame('Wave deal',$row['offer_title']['en']);
                $url='/api/mobile/v1/store/purchase';
                $this->postJson($url,['key'=>'wave703','confirmed'=>true,'expected_price'=>1001])->assertStatus(409);
            }
            $this->assertSame(2000,(int)$player->wallet()->firstOrFail()->tokens);
            $this->postJson($url,['key'=>'wave703','confirmed'=>true,'expected_price'=>751])
                ->assertOk()->assertJsonPath('pricing.price',751)->assertJsonPath('pricing.offer_key','blue703');
            $this->assertSame(1249,(int)$player->wallet()->firstOrFail()->tokens);
        }
    }
}
