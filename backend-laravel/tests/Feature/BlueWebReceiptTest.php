<?php
namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BlueWebReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_payment_matches_player_price_currency_and_mode_and_credits_only_once(): void
    {
        config(['warqna_commerce.enabled'=>true, 'warqna_commerce.sandbox'=>false,
            'warqna_commerce.providers.web.enabled'=>true,
            'warqna_commerce.providers.web.stripe_secret'=>'fixture',
            'warqna_commerce.packages'=>['blue'=>['product_id'=>'blue.100','usd_minor'=>199,'tokens'=>100]]]);
        $user = User::factory()->create();
        $this->withToken($user->createToken('receipt')->plainTextToken);
        $payment = ['id'=>'pi_blue123', 'status'=>'succeeded', 'livemode'=>true,
            'amount_received'=>199, 'currency'=>'usd',
            'metadata'=>['warqnaa_product_id'=>'blue.100', 'warqnaa_user_id'=>(string)$user->id]];
        $url = '/api/mobile/v1/commerce/verify-receipt';
        $body = ['provider'=>'web','product_id'=>'blue.100','package_key'=>'blue','receipt_token'=>$payment['id']];
        $rejected = [['amount_received'=>1], ['currency'=>'eur'], ['livemode'=>false],
            ['metadata'=>['warqnaa_product_id'=>'blue.100','warqnaa_user_id'=>'other']]];
        $responses = Http::fakeSequence();
        foreach ($rejected as $change) $responses->push(array_replace($payment,$change));
        $responses->push($payment);
        foreach ($rejected as $_) $this->postJson($url,$body)->assertStatus(422);
        $this->postJson($url,$body)->assertOk()->assertJsonPath('credited_tokens',100);
        $this->postJson($url,$body)->assertOk()->assertJsonPath('duplicate',true);
        Http::assertSentCount(5);
    }

    public function test_hosted_checkout_is_test_only_and_requires_confirmed_payment(): void
    {
        config(['warqna_commerce.enabled'=>true, 'warqna_commerce.sandbox'=>true,
            'warqna_commerce.providers.web.enabled'=>true,
            'warqna_commerce.providers.web.stripe_secret'=>'sk_test_fixture',
            'warqna_commerce.packages'=>['blue'=>['product_id'=>'blue.100','usd_minor'=>199,'tokens'=>100]]]);
        $user = User::factory()->create();
        $this->actingAs($user);
        $player = (string)$user->id;
        $session = ['id'=>'cs_test_example', 'livemode'=>false, 'client_reference_id'=>$player,
            'url'=>'https://checkout.stripe.com/c/pay/example','payment_intent'=>'pi_blue123'];
        Http::fakeSequence()->push($session)
            ->push($session+['payment_status'=>'unpaid'])
            ->push($session+['payment_status'=>'paid'])
            ->push(['id'=>'pi_blue123','status'=>'succeeded','livemode'=>false,
                'amount_received'=>199,'currency'=>'usd',
                'metadata'=>['warqnaa_user_id'=>$player,'warqnaa_product_id'=>'blue.100']]);
        $pack = app(\App\Services\Commerce\CommerceCatalogService::class)->catalog()['packages'][0];
        $order = (string)\Illuminate\Support\Str::uuid();
        $body = ['order'=>$order,'package'=>'blue','quote'=>hash('sha256',json_encode($pack))];
        $this->get(route('store.offers'))->assertOk()->assertSee('blueCheckout');
        $this->post(route('blue.checkout.start'),$body)->assertRedirect($session['url']);
        $confirm = route('blue.checkout.confirm');
        $this->post($confirm,['order'=>$order])->assertRedirect(route('store.offers'));
        $this->assertFalse(\App\Models\PurchaseReceipt::where('receipt_token','pi_blue123')->exists());
        $this->post($confirm,['order'=>$order])->assertRedirect(route('store.offers'));
        $this->assertSame('verified',\App\Models\PurchaseReceipt::where('receipt_token','pi_blue123')->value('status'));
        config(['warqna_commerce.sandbox'=>false]);
        $this->postJson(route('blue.checkout.start'),$body)->assertStatus(503);
        Http::assertSentCount(4);
    }
}
