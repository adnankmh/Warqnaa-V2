<?php
namespace App\Http\Controllers;

use App\Services\Commerce\{CommerceCatalogService, ReceiptVerificationService};
use App\Services\Wallet\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class BlueCheckoutController extends Controller
{
    public static function available(): bool
    {
        return app()->environment('local', 'testing', 'staging')
            && \App\Models\SiteSetting::getValue('commerce_enabled', true)
            && config('warqna_commerce.enabled') && config('warqna_commerce.sandbox')
            && config('warqna_commerce.providers.web.enabled')
            && str_starts_with((string)config('warqna_commerce.providers.web.stripe_secret'), 'sk_test_');
    }

    private function api()
    {
        return Http::baseUrl('https://api.stripe.com/v1')
            ->withToken(config('warqna_commerce.providers.web.stripe_secret'))->timeout(15);
    }

    public function start(Request $request, CommerceCatalogService $catalog)
    {
        abort_unless(self::available(), 503);
        $input = $request->validate(['package'=>'required|string|max:80','quote'=>'required|string|size:64','order'=>'required|uuid']);
        $pack = collect($catalog->catalog()['packages'])->firstWhere('key', $input['package']);
        abort_unless($pack && $pack['price_minor'] > 0 && $pack['tokens'] > 0
            && hash_equals(hash('sha256',json_encode($pack)), $input['quote']), 409);
        $player = (string)$request->user()->id;
        $order = $input['order'];
        $base = rtrim(config('app.url'), '/').route('store.offers', [], false);
        $response = $this->api()->asForm()->withHeaders(['Idempotency-Key'=>"blue-$player-$order"])
            ->post('checkout/sessions', [
                'mode'=>'payment', 'payment_method_types'=>['card'], 'client_reference_id'=>$player,
                'success_url'=>$base.'?order='.$order, 'cancel_url'=>$base,
                'payment_intent_data'=>['metadata'=>['warqnaa_user_id'=>$player,'warqnaa_product_id'=>$pack['product_id']]],
                'line_items'=>[['quantity'=>1,'price_data'=>['currency'=>strtolower($pack['currency']),
                    'unit_amount'=>$pack['price_minor'],'product_data'=>['name'=>'Warqnaa Blue · '.$pack['tokens'].' tokens']]]],
            ]);
        $url = $response->json('url');
        $id = $response->json('id');
        abort_unless($response->successful() && $response->json('livemode') === false
            && is_string($id) && str_starts_with($id,'cs_test_')
            && is_string($url) && str_starts_with($url,'https://checkout.stripe.com/'), 502);
        $request->session()->put("blueOrders.$player.$order", ['id'=>$id,'pack'=>$pack]);
        return redirect()->away($url,303);
    }

    public function confirm(Request $request, CommerceCatalogService $catalog,
        ReceiptVerificationService $verifier, WalletService $wallet)
    {
        abort_unless(self::available(), 503);
        $order = $request->validate(['order'=>'required|uuid'])['order'];
        $player = (string)$request->user()->id;
        $key = "blueOrders.$player.$order";
        $saved = $request->session()->get($key);
        abort_unless($saved,404);
        $response = $this->api()->get('checkout/sessions/'.rawurlencode($saved['id']));
        abort_unless($response->successful() && $response->json('id') === $saved['id']
            && $response->json('client_reference_id') === $player && $response->json('livemode') === false,502);
        $ar = app()->isLocale('ar');
        if ($response->json('payment_status') !== 'paid') {
            if ($response->json('status') === 'expired') $request->session()->forget($key);
            return redirect()->route('store.offers')->with('blueNotice',$ar ? 'لم يُؤكّد الدفع. لم تتم إضافة رصيد.' : 'Payment unconfirmed. No tokens added.');
        }
        $pack = $saved['pack'];
        $intent = $response->json('payment_intent');
        abort_unless(is_string($intent) && str_starts_with($intent,'pi_')
            && collect($catalog->catalog()['packages'])->firstWhere('key',$pack['key']) === $pack,409);
        $request->merge(['provider'=>'web','receipt_token'=>$intent,'product_id'=>$pack['product_id'],'package_key'=>$pack['key']]);
        $result = app(MobileCommerceController::class)->verifyReceipt($request,$catalog,$verifier,$wallet);
        abort_unless($result->getData()->ok,409);
        $request->session()->forget($key);
        return redirect()->route('store.offers')->with('blueNotice',$ar ? 'تم تأكيد الرصيد التجريبي.' : 'Test tokens confirmed.');
    }
}
