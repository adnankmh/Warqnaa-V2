@extends('layouts.app')
@section('title', app()->isLocale('ar')?'إدارة عروض المتجر':'Store offers')
@section('content')
@php
$ar=app()->isLocale('ar');
$t=fn($a,$e)=>$ar?$a:$e;
$periods=['daily'=>$t('يومي','Daily'),'weekly'=>$t('أسبوعي','Weekly'),'monthly'=>$t('شهري','Monthly'),'annual'=>$t('سنوي','Annual'),'custom'=>$t('مخصص','Custom')];
$selected=(array)old('items',$edit->item_keys ?? []);
$rev=fn($offer)=>\App\Http\Controllers\CommerceAdminController::revision($offer);
$preview=session('offer_preview');
$locale=app()->getLocale();
@endphp
<style>
.blue-offers{--line:#34567e;--ink:#eaf5ff;--gold:#ffda94;box-sizing:border-box;max-width:70rem;width:100%;margin:auto;padding:clamp(.9rem,3vw,2rem);border:1px solid var(--line);border-radius:26px;background:radial-gradient(ellipse at right top,#154270,transparent 48%),#071a33;color:var(--ink);overflow-wrap:anywhere}
.blue-offers *{box-sizing:border-box;min-width:0}
.blue-offers .row703,.blue-offers .item703{display:flex;align-items:center;gap:.75rem;flex-wrap:wrap;justify-content:space-between}
.blue-offers h1,.blue-offers h2,.blue-offers h3{margin:.35rem 0;color:#fff;line-height:1.45}
.blue-offers h1{font-size:clamp(1.5rem,4vw,2.2rem)}.blue-offers h2{font-size:1.15rem}
.blue-offers small,.blue-offers p{color:#bfd4ef;font-size:.9rem;line-height:1.6;margin:.45rem 0}
.blue-offers strong,.blue-offers .money703{color:var(--gold);font-variant-numeric:tabular-nums}
.blue-offers .grid703{display:grid;gap:1rem;grid-template-columns:1fr 1fr}
.blue-offers .pane703,.blue-offers .quote703{background:#0c2546;border:1px solid var(--line);border-radius:18px;margin-block:1rem;padding:clamp(.7rem,2vw,1.2rem)}
.blue-offers .quote703{background:#0b3645;border-color:#2b967f}.blue-offers .quote703 b{color:#83eed8}
.blue-offers label{display:grid;gap:.3rem;margin:.65rem 0;font-size:.9rem;font-weight:600}
.blue-offers input:not([type=checkbox]),.blue-offers textarea,.blue-offers select{width:100%;padding:.7rem;border:1px solid #486a91;border-radius:10px;background:#071c38;color:#fff;max-width:100%;color-scheme:dark;font:inherit}
.blue-offers input[type=checkbox]{width:19px;height:19px;flex:none;accent-color:#79ead4}
.blue-offers a,.blue-offers button{display:inline-block;color:var(--ink);background:#163c65;border:1px solid #476a94;border-radius:12px;cursor:pointer;font-weight:700;line-height:1.4;text-decoration:none;min-height:42px;padding:.65rem 1rem}
.blue-offers button.gold703{color:#132844;background:linear-gradient(110deg,#ffe5af,#ffc266)}
.blue-offers :focus-visible{outline:3px solid var(--gold);outline-offset:3px}
.blue-offers .pick703{max-height:22rem;overflow:auto;overscroll-behavior:contain;padding-inline:.25rem}
.blue-offers .item703{border-block-end:1px solid var(--line);padding:.6rem 0;margin:0;flex-wrap:nowrap}
.blue-offers .item703 span{flex:1}.blue-offers .item703 small{display:block;font-size:.76rem}
.blue-offers .item703:has(:checked){background:#154966}
.blue-offers .item703[hidden],.blue-offers [hidden]{display:none!important}
.blue-offers .campaign703{border-top:1px solid var(--line);padding-block:.9rem}
.blue-offers time{display:inline-block;direction:ltr;font-size:.85rem}
.blue-offers .tag703{padding:.25rem .6rem;border-radius:20px;background:#163e59;color:#91eedc;font-size:.85rem}
.blue-offers [role=alert]{color:#ffc2b8}.blue-offers [role=status]{color:#91eedc}
@media(max-width:760px){.blue-offers .grid703{grid-template-columns:minmax(0,1fr);gap:0}.blue-offers .pane703{margin-block:.5rem}.blue-offers .pick703{max-height:15rem}}
</style>
<section class="blue-offers" dir="{{ $ar?'rtl':'ltr' }}">
<header class="row703">
 <div><strong>WARQNAA BLUE　/　{{ $t('المتجر','STORE') }}</strong><h1>{{ $t('عروض التوكنز','Token offers') }}</h1></div>
 <div class="row703"><a href="{{ route('admin') }}">{{ $t('لوحة الإدارة','Admin') }}</a><a href="{{ route('admin.commerce.offers') }}">＋ {{ $t('عرض جديد','New offer') }}</a></div>
</header>
@if(session('offer_saved'))<p role="status">{{ $t('تم حفظ التغييرات.','Changes saved.') }}</p>@endif
@if($errors->any())<ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
@if($preview)
<div class="quote703" id="offer-preview">
 <h2>{{ $t('معاينة قبل النشر','Preview before publishing') }}</h2>
 <p>{{ $t('السعر عند','Price at') }} <time>{{ $preview['at'] }}</time> · {{ $t('نهاية العرض','Ends') }} <time>{{ $preview['end'] }}</time> {{ config('app.timezone') }}</p>
 @foreach($preview['rows'] as $q)
  <div class="row703 campaign703"><bdi>{{ $q['key'] }}</bdi>
   <span dir="ltr"><del>{{ number_format($q['old']) }}</del> → <strong>{{ number_format($q['price']) }}</strong></span>
   <b>{{ $t('التوفير','Savings') }} {{ number_format($q['old']-$q['price']) }}</b>
   <span>{{ $t('العرض المطبّق','Winning offer') }} <bdi>{{ $q['winner'] ?? '—' }}</bdi></span>
  </div>
 @endforeach
 <small>{{ $t('لم يتم النشر. عند التداخل يُطبَّق أقوى خصم، وعند التعادل يفوز العرض الأقدم.','Unpublished preview. The largest discount wins. Ties go to the oldest offer.') }}</small>
</div>
@endif
<form id="campaign-editor" method="post" action="{{ route('admin.commerce.offer.save') }}">@csrf
@if($edit->exists)
 <input type="hidden" name="offer_id" value="{{ $edit->id }}">
 <input type="hidden" name="revision" value="{{ old('revision',$rev($edit)) }}">
@endif
<div class="grid703">
 <div class="pane703">
  <h2>{{ $t('١ · تفاصيل العرض','1 · Offer details') }}</h2>
  <label>{{ $t('رمز العرض','Offer code') }}<input name="key" dir="ltr" required maxlength="80" @readonly($edit->exists) value="{{ old('key',$edit->key) }}" placeholder="blue_wave"></label>
  <div class="grid703">
   <label>العنوان بالعربية<input dir="rtl" name="title_ar" required maxlength="120" value="{{ old('title_ar',$edit->title['ar'] ?? '') }}"></label>
   <label>English title<input dir="ltr" name="title_en" required maxlength="120" value="{{ old('title_en',$edit->title['en'] ?? '') }}"></label>
  </div>
  <details @if(old('description_ar') || old('description_en')) open @endif><summary>{{ $t('الوصف باللغتين','Descriptions') }}</summary>
   @foreach(['ar','en'] as $lang)<label>{{ $lang==='ar'?'الوصف':'Description' }}<textarea dir="{{ $lang==='ar'?'rtl':'ltr' }}" name="description_{{ $lang }}" maxlength="300">{{ old('description_'.$lang,$edit->description[$lang] ?? '') }}</textarea></label>@endforeach
  </details>
  <div class="grid703">
   <label>{{ $t('الفئة','Period') }}<select name="cadence">@foreach($periods as $key=>$label)<option value="{{ $key }}" @selected(old('cadence',$edit->description['cadence'] ?? ($edit->exists?'custom':'weekly'))===$key)>{{ $label }}</option>@endforeach</select></label>
   <label>{{ $t('الخصم','Discount') }} %<input type="number" required min="1" max="95" name="discount_percent" value="{{ old('discount_percent',$edit->discount_percent ?? 25) }}"></label>
  </div>
  <label>{{ $t('البداية','Starts') }} · {{ config('app.timezone') }}<input dir="ltr" type="datetime-local" name="starts_at" required value="{{ old('starts_at',($edit->starts_at ?? now())->format('Y-m-d\TH:i')) }}"></label>
  <label>{{ $t('النهاية','Ends') }} · {{ config('app.timezone') }}<input dir="ltr" type="datetime-local" name="ends_at" value="{{ old('ends_at',$edit->ends_at?->format('Y-m-d\TH:i')) }}"></label>
  <p>{{ $t('اترك النهاية فارغة لحساب يوم أو أسبوع أو شهر أو سنة من البداية. العرض المخصص يحتاج نهاية محددة. لا يتكرر النشر تلقائيًا.','Leave the end blank for one day, week, month or year from the start. Custom offers require an end. Offers do not repeat automatically.') }}</p>
 </div>
 <div class="pane703">
  <div class="row703"><h2>{{ $t('٢ · اختيار المقتنيات','2 · Select items') }}</h2><strong id="selected-count"></strong></div>
  <label>{{ $t('البحث بالاسم أو الرمز أو الفئة','Find by name, code or category') }}<input type="search" id="sku-search"></label>
  <label class="row703"><span>{{ $t('المحددة فقط','Selected only') }}</span><input type="checkbox" id="selected-only"></label>
  <div class="pick703">
  @foreach($products as $product)
   <label class="item703" data-search="{{ implode(' ', $product->name ?? []) }} {{ $product->category }} {{ $product->key }}">
    <input type="checkbox" name="items[]" value="{{ $product->key }}" @checked(in_array($product->key,$selected,true))>
    <span>{{ $product->name[$locale] ?? $product->key }}<small><bdi>{{ $product->key }}</bdi></small></span><strong>{{ number_format($product->price) }}</strong>
   </label>
  @endforeach
  </div>
  <p id="no-products" hidden>{{ $t('لا نتائج مطابقة','No matches') }}</p>
  <p>{{ $t('الأسعار بالتوكنز قبل الخصم. يمكنك اختيار 60 منتجًا كحد أقصى.','Prices in tokens before discounts. Select up to 60 items.') }}</p>
 </div>
</div>
<div class="row703"><input type="hidden" name="active" value="0"><label class="row703"><input type="checkbox" name="active" value="1" @checked(old('active',$edit->active))>{{ $t('نشر خلال الفترة المحددة','Publish during this period') }}</label>
<div class="row703"><button name="intent" value="preview">{{ $t('معاينة السعر','Preview prices') }}</button>
<button class="gold703" name="intent" value="save">{{ $t('حفظ العرض','Save offer') }}</button></div></div>
</form>
<div class="pane703">
<h2>{{ $t('جدول العروض','Offer schedule') }} · {{ $campaigns->total() }}</h2>
@forelse($campaigns as $row)
 @php
 $ended=$row->ends_at?->lte(now());
 $state=$ended?$t('منتهٍ','Ended'):(!$row->active?$t('متوقف','Paused'):($row->starts_at?->isFuture()?$t('مجدول','Scheduled'):$t('مباشر','Live')));
 $revision=$rev($row);
 @endphp
 <article class="row703 campaign703" data-offer="{{ $row->key }}">
  <div><span class="tag703">{{ $state }}</span> <strong>{{ $row->discount_percent }}%</strong> {{ $row->title[$locale] ?? $row->key }}
   <p><bdi>{{ $row->key }}</bdi> · <time>{{ $row->starts_at?->format('Y-m-d H:i') }} → {{ $row->ends_at?->format('Y-m-d H:i') }}</time></p></div>
  <div class="row703"><a href="{{ route('admin.commerce.offers',['edit'=>$row->id]) }}">{{ $t('تعديل','Edit') }}</a>
  @unless($ended)
   <form method="post" action="{{ route('admin.commerce.offer.toggle',$row) }}">@csrf<input type="hidden" name="revision" value="{{ $revision }}"><button>{{ $row->active?$t('إيقاف','Pause'):$t('استئناف','Resume') }}</button></form>
  @endunless
  @unless($row->active && !$ended)
   <details><summary>{{ $t('حذف','Delete') }}</summary><form method="post" action="{{ route('admin.commerce.offer.delete',$row) }}">@csrf<input type="hidden" name="revision" value="{{ $revision }}"><button>{{ $t('تأكيد الحذف','Confirm deletion') }}</button></form></details>
  @endunless
  </div>
 </article>
@empty
 <p>{{ $t('لا توجد عروض بعد.','No offers yet.') }}</p>
@endforelse
@if($campaigns->previousPageUrl())<a href="{{ $campaigns->previousPageUrl() }}">{{ $t('السابق','Previous') }}</a>@endif
@if($campaigns->nextPageUrl())<a href="{{ $campaigns->nextPageUrl() }}">{{ $t('التالي','Next') }}</a>@endif
</div>
</section>
<script>
(()=>{
 const root=document.getElementById('campaign-editor'), search=root.querySelector('#sku-search'), only=root.querySelector('#selected-only');
 const rows=[...root.querySelectorAll('.item703')];
 function filter(){
  let count=0, visible=0;
  for(const row of rows){
   const checked=row.querySelector('input').checked;
   if(checked) count++;
   row.hidden=(only.checked&&!checked)||!row.dataset.search.toLowerCase().includes(search.value.trim().toLowerCase());
   if(!row.hidden) visible++;
  }
  root.querySelector('#selected-count').textContent=count+' / 60';
  root.querySelector('#no-products').hidden=visible>0;
 }
 root.addEventListener('input',e=>{
  if(e.target!==search && e.target!==only) document.getElementById('offer-preview')?.setAttribute('hidden','');
  filter();
 });
 filter();
})();
</script>
@endsection
