<?php
namespace App\Http\Controllers;

use App\Models\{SiteSetting,StoreOffer,PurchaseReceipt};
use Illuminate\Http\Request;
use App\Models\StoreItem;
use App\Services\Commerce\StoreOfferPricingService;
use App\Services\Platform\AdminAuditService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\{Rule,ValidationException};

class CommerceAdminController
{
    private function guard(): void { abort_unless(auth()->user()?->hasAdminPermission('commerce'),403); }

    public function saveSettings(Request $request)
    {
        $this->guard();
        $data=$request->validate([
            'commerce_enabled'=>'nullable|boolean','ads_rewarded_enabled'=>'nullable|boolean','ads_interstitial_enabled'=>'nullable|boolean',
            'rewarded_daily_limit'=>'required|integer|min:0|max:25','interstitial_min_minutes'=>'required|integer|min:5|max:180',
        ]);
        SiteSetting::setValue('commerce_enabled',$request->boolean('commerce_enabled'),'bool','commerce','Real-money commerce');
        SiteSetting::setValue('ads_rewarded_enabled',$request->boolean('ads_rewarded_enabled'),'bool','ads','Rewarded ads');
        SiteSetting::setValue('ads_interstitial_enabled',$request->boolean('ads_interstitial_enabled'),'bool','ads','Interstitial ads');
        SiteSetting::setValue('rewarded_daily_limit',(int)$data['rewarded_daily_limit'],'int','ads','Rewarded daily limit');
        SiteSetting::setValue('interstitial_min_minutes',(int)$data['interstitial_min_minutes'],'int','ads','Interstitial spacing');
        // Safety invariant: never display interstitial advertising during a live match.
        SiteSetting::setValue('ads_during_match',false,'bool','ads','Ads during match');
        return back()->with('ok','تم حفظ إعدادات التجارة والإعلانات. الإعلانات داخل المباراة تبقى معطلة دائمًا.');
    }

    public static function revision(StoreOffer $offer): string
    {
        return hash('sha256', json_encode($offer->getRawOriginal(), JSON_THROW_ON_ERROR));
    }

    public function offers(Request $request)
    {
        $this->guard();
        app(\App\Services\WarqnaPro\StoreCatalogService::class)->sync();
        $edit = $request->filled('edit') ? StoreOffer::findOrFail($request->integer('edit')) : new StoreOffer;
        return view('admin.offers', [
            'edit'=>$edit,
            'products'=>StoreItem::where('active',true)->where('price','>',0)->orderBy('category')->orderBy('key')->get(),
            'campaigns'=>StoreOffer::orderByDesc('starts_at')->orderByDesc('id')->paginate(20),
        ]);
    }

    private function checkRevision(StoreOffer $offer, Request $request): void
    {
        abort_unless(hash_equals(self::revision($offer), (string)$request->input('revision')), 409,
            app()->isLocale('ar') ? 'تغيّر العرض. أعد تحميل الصفحة لمراجعة آخر تعديل.' : 'Offer changed. Reload to review the latest version.');
    }

    public function saveOffer(Request $request, StoreOfferPricingService $pricing, AdminAuditService $audit)
    {
        $this->guard();
        $data = $request->validate([
            'offer_id'=>'nullable|integer|min:1','revision'=>'nullable|string|size:64',
            'key'=>'required|string|max:80|regex:/^[a-z0-9_.:-]+$/i',
            'cadence'=>['required',Rule::in(['daily','weekly','monthly','annual','custom'])],
            'title_ar'=>'required|string|max:120','title_en'=>'required|string|max:120',
            'description_ar'=>'nullable|string|max:300','description_en'=>'nullable|string|max:300',
            'discount_percent'=>'required|integer|min:1|max:95',
            'starts_at'=>'required|date_format:Y-m-d\TH:i',
            'ends_at'=>'required_if:cadence,custom|nullable|date_format:Y-m-d\TH:i|after:starts_at',
            'items'=>'required|array|min:1|max:60','items.*'=>'required|string|max:160|distinct:strict',
            'active'=>'nullable|boolean','intent'=>'required|in:preview,save',
        ]);
        $start = Carbon::parse($data['starts_at']);
        $end = !empty($data['ends_at']) ? Carbon::parse($data['ends_at']) : match ($data['cadence']) {
            'daily'=>$start->copy()->addDay(),
            'weekly'=>$start->copy()->addWeek(),
            'monthly'=>$start->copy()->addMonthNoOverflow(),
            'annual'=>$start->copy()->addYearNoOverflow(),
        };
        $ar = app()->isLocale('ar');
        if ($end->lte(now()) && ($request->boolean('active') || $data['intent']==='preview')) {
            throw ValidationException::withMessages(['ends_at'=>$ar?'اختر نهاية في المستقبل.':'Choose a future end time.']);
        }
        return DB::transaction(function () use ($request,$data,$start,$end,$ar,$pricing,$audit) {
            $items = StoreItem::whereIn('key',$data['items'])->where('active',true)
                ->where('price','>',0)->orderBy('id')->lockForUpdate()->get();
            if ($items->count()!==count($data['items']) || array_diff($data['items'],$items->pluck('key')->all())) {
                throw ValidationException::withMessages(['items'=>$ar?'اختر منتجات متاحة بسعر موجب.':'Select available, priced products.']);
            }
            $offer = new StoreOffer;
            if (!empty($data['offer_id'])) {
                $offer = StoreOffer::lockForUpdate()->findOrFail($data['offer_id']);
                $this->checkRevision($offer,$request);
                abort_unless($offer->key===$data['key'],409);
            } elseif (StoreOffer::where('key',$data['key'])->exists()) {
                throw ValidationException::withMessages(['key'=>$ar?'رمز العرض مستخدم بالفعل.':'This offer code is in use.']);
            }
            $before = $offer->exists ? $offer->toArray() : null;
            $offer->fill([
                'key'=>$data['key'],
                'title'=>array_replace($offer->title ?? [],['ar'=>$data['title_ar'],'en'=>$data['title_en']]),
                'description'=>array_replace($offer->description ?? [],['ar'=>$data['description_ar'] ?? '', 'en'=>$data['description_en'] ?? '', 'cadence'=>$data['cadence']]),
                'discount_percent'=>(int)$data['discount_percent'],'item_keys'=>array_values($data['items']),
                'starts_at'=>$start,'ends_at'=>$end,'active'=>$request->boolean('active'),
            ]);
            if ($data['intent']==='preview') {
                $at = $start->isFuture() ? $start : now();
                $others = $pricing->activeOffers($at)->reject(fn($row)=>$row->id===$offer->id)->values();
                $others->push($offer);
                $pool = $others->sortBy(fn($row)=>$row->id ?? PHP_INT_MAX);
                $rows = [];
                foreach ($items as $item) {
                    $quote = $pricing->quote($item,$at,$pool);
                    $rows[] = ['key'=>$item->key, 'old'=>$quote['original_price'], 'price'=>$quote['price'],
                        'winner'=>$quote['offer_key']];
                }
                return back()->withInput()->with('offer_preview',[
                    'at'=>$at->format('Y-m-d H:i'), 'end'=>$end->format('Y-m-d H:i'), 'rows'=>$rows,
                ]);
            }
            $offer->save();
            $audit->record($request,'commerce.offer.save',$offer,$before,$offer->fresh()->toArray());
            return redirect()->route('admin.commerce.offers',['edit'=>$offer->id])->with('offer_saved',true);
        });
    }

    public function toggleOffer(Request $request, StoreOffer $offer, AdminAuditService $audit)
    {
        $this->guard();
        DB::transaction(function () use ($request,$offer,$audit) {
            $record = StoreOffer::lockForUpdate()->findOrFail($offer->id);
            $this->checkRevision($record,$request);
            $before = $record->toArray();
            if (!$record->active && $record->ends_at?->lte(now())) {
                throw ValidationException::withMessages(['ends_at'=>app()->isLocale('ar')?'عدّل تاريخ انتهاء العرض أولًا.':'Update the end date first.']);
            }
            $record->update(['active'=>!$record->active]);
            $audit->record($request,'commerce.offer.toggle',$record,$before,$record->fresh()->toArray());
        });
        return back()->with('offer_saved',true);
    }

    public function deleteOffer(Request $request, StoreOffer $offer, AdminAuditService $audit)
    {
        $this->guard();
        DB::transaction(function () use ($request,$offer,$audit) {
            $record = StoreOffer::lockForUpdate()->findOrFail($offer->id);
            $this->checkRevision($record,$request);
            $audit->record($request,'commerce.offer.delete',$record,$record->toArray(),null);
            $record->delete();
        });
        return redirect()->route('admin.commerce.offers')->with('offer_saved',true);
    }

    public function receiptStats(): array
    {
        return [
            'verified'=>PurchaseReceipt::where('status','verified')->count(),
            'pending'=>PurchaseReceipt::where('status','pending')->count(),
            'rejected'=>PurchaseReceipt::where('status','rejected')->count(),
        ];
    }
}
