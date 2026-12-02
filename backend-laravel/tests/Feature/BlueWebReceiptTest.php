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
}
