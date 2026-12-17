@extends('layouts.app')
@section('content')
@php
$locale=app()->getLocale();
$copy=[
 'ar'=>[
  'pasha'=>'أيام الباشا','table'=>'الطاولات','card_back'=>'ظهر الورق','text_color'=>'ألوان الكتابة','name_color'=>'ألوان الأسماء','emoji_pack'=>'الإيموجي','badge'=>'الشارات','effect'=>'المؤثرات والثيمات','profile_cover'=>'أغلفة البروفايل','competition_ticket'=>'تذاكر المنافسات','xp_booster'=>'معزز النقاط','inventory'=>'مشترياتي','all'=>'الكل','beginner'=>'مبتدئ','medium'=>'متوسط','featured'=>'مميز','pro'=>'محترف','legendary'=>'أسطوري','animated'=>'متحرك','free'=>'مجاني','laugh'=>'ضحك','happy'=>'فرح','angry'=>'غضب','sad'=>'حزن','vip'=>'VIP'],
 'en'=>[
  'pasha'=>'Pasha Days','table'=>'Tables','card_back'=>'Card Backs','text_color'=>'Chat Colors','name_color'=>'Name & Glow','emoji_pack'=>'Emojis','badge'=>'Badges','effect'=>'Effects & Themes','profile_cover'=>'Profile Covers','competition_ticket'=>'Competition Tickets','xp_booster'=>'XP Boosters','inventory'=>'My Items','all'=>'All','beginner'=>'Beginner','medium'=>'Medium','featured'=>'Featured','pro'=>'Professional','legendary'=>'Legendary','animated'=>'Animated','free'=>'Free','laugh'=>'Laugh','happy'=>'Happy','angry'=>'Angry','sad'=>'Sad','vip'=>'VIP'],
];
$locale=in_array($locale,['ar','en'],true)?$locale:'en';
$t=$copy[$locale];
$isAr=$locale==='ar';
$ui=$isAr ? [
 'receipt_verified'=>'إيصال موثّق','search_placeholder'=>'ابحث داخل القسم الحالي فقط...','search_results'=>'النتائج','search_empty'=>'لا توجد عناصر تطابق البحث أو عوامل التصفية.','my_items'=>'مشترياتي','my_items_desc'=>'كل ما تملكه يظهر هنا للتفعيل والمعاينة.','item_fallback'=>'عنصر','preview'=>'معاينة','activate'=>'تفعيل','active'=>'مفعّل','no_purchases'=>'لا توجد مشتريات بعد.','default_description'=>'مقتنى فاخر داخل ورقنا','name_preview'=>'معاينة لون الاسم مباشرة','chat_preview'=>'رسالة دردشة تجريبية','buy'=>'شراء','no_products'=>'لا توجد منتجات في هذا القسم حاليًا.','generic_section'=>'منتجات هذا القسم هنا فقط.',
] : [
 'receipt_verified'=>'Receipt verified','search_placeholder'=>'Search this category only...','search_results'=>'Results','search_empty'=>'No items match your search or filters.','my_items'=>'My Items','my_items_desc'=>'Everything you own appears here for activation and preview.','item_fallback'=>'Item','preview'=>'Preview','activate'=>'Activate','active'=>'Active','no_purchases'=>'No purchases yet.','default_description'=>'A premium Warqnaa collectible','name_preview'=>'Live name color preview','chat_preview'=>'Sample chat message','buy'=>'Buy','no_products'=>'No products are currently available in this category.','generic_section'=>'Products in this category appear here only.',
];
$sectionDescriptions=$isAr ? [
 'pasha'=>'اشتراكات الباشا وأيام التميز تظهر هنا فقط.','table'=>'كل الطاولات هنا فقط، مع معاينة شكل الطاولة قبل الشراء.','card_back'=>'كل ظهور الورق هنا فقط، وتظهر على أوراقك داخل اللعبة.','text_color'=>'ألوان كتابة الدردشة هنا فقط.','name_color'=>'ألوان الأسماء والـ Glow هنا فقط.','emoji_pack'=>'باقات الإيموجي هنا فقط.','badge'=>'الشارات والهوية هنا فقط.','effect'=>'مؤثرات الفوز والثيمات الأسطورية هنا فقط.','profile_cover'=>'أغلفة البروفايل الفاخرة هنا فقط.','competition_ticket'=>'تذاكر الدخول إلى المنافسات هنا فقط.','xp_booster'=>'معززات النقاط هنا فقط.',
] : [
 'pasha'=>'Pasha subscriptions and premium days appear here only.','table'=>'All tables appear here, with a preview before purchase.','card_back'=>'All card backs appear here and are applied to your cards in game.','text_color'=>'Chat text colors appear here only.','name_color'=>'Name colors and glow effects appear here only.','emoji_pack'=>'Emoji packs appear here only.','badge'=>'Badges and identity items appear here only.','effect'=>'Victory effects and legendary themes appear here only.','profile_cover'=>'Premium profile covers appear here only.','competition_ticket'=>'Competition entry tickets appear here only.','xp_booster'=>'XP boosters appear here only.',
];
$labels=[];
foreach(['pasha','table','card_back','text_color','name_color','emoji_pack','badge','effect','profile_cover','competition_ticket','xp_booster','inventory'] as $key) $labels[$key]=$t[$key];
$icons=['pasha'=>'👑','table'=>'🟩','card_back'=>'🂠','text_color'=>'✍️','name_color'=>'🌈','emoji_pack'=>'😄','badge'=>'🏅','effect'=>'✨','profile_cover'=>'🖼️','competition_ticket'=>'🎟️','xp_booster'=>'🚀','inventory'=>'🎒'];
$tierLabels=['all'=>$t['all'],'beginner'=>$t['beginner'],'medium'=>$t['medium'],'featured'=>$t['featured'],'pro'=>$t['pro'],'legendary'=>$t['legendary'],'animated'=>$t['animated']];
$emojiTiers=['all'=>$t['all'],'free'=>$t['free'],'laugh'=>$t['laugh'],'happy'=>$t['happy'],'angry'=>$t['angry'],'sad'=>$t['sad'],'vip'=>$t['vip'],'animated'=>$t['animated']];
$firstActive='pasha';
foreach($labels as $k=>$v){ if($k!=='inventory' && (($items[$k] ?? collect())->count())){ $firstActive=$k; break; } }
@endphp


<section class="store-separated-v127" id="storeV127" data-warqna-store-contract="v158">
 <header class="store-separated-hero-v127">
  <div>
   <span class="v127-kicker">Warqnaa Store</span>
   <h1>{{ $isAr ? 'متجر ورقنا الفاخر' : 'Warqnaa Premium Store' }}</h1>
   <p>{{ $isAr ? 'استكشف المقتنيات وراجع سعر كل عنصر قبل الشراء.' : 'Every category is clearly organized with live previews and the new R9.1 economy pricing.' }}</p>
  </div>
  <div class="store-wallet-v127"><b>🪙 {{ token_display(auth()->user()) }}</b><span>{{ $isAr ? 'رصيدك' : 'Balance' }}</span></div>
 </header>
 <nav aria-label="{{ $isAr ? 'مكافآت المتجر' : 'Store rewards' }}" style="margin:1rem 0">
  <a href="{{ route('rewards') }}#daily-pack" style="display:flex;align-items:center;gap:.6rem;min-height:48px;padding:.65rem 1rem;border-radius:12px;border:1px solid #539bc3;background:#143d60;color:#fff;font-weight:700;text-decoration:none">
   <span aria-hidden="true">🎁</span>{{ $isAr ? 'الحزمة اليومية وسجل جوائزي' : 'Daily pack and reward history' }}
  </a>
 </nav>


 @php
 $deals = collect();
 foreach ($items as $group=>$products) {
     if (!isset($labels[$group])) continue;
     foreach ($products as $product) {
         $price=$priceQuotes[$product->id] ?? [];
         if (($price['savings'] ?? 0)>0) $deals->push([$product,$price,$group]);
     }
 }
 $periodNames=$isAr?['daily'=>'يومي','weekly'=>'أسبوعي','monthly'=>'شهري','annual'=>'سنوي','event'=>'خاص']:['daily'=>'Daily','weekly'=>'Weekly','monthly'=>'Monthly','annual'=>'Annual','event'=>'Special'];
 @endphp
 @if($deals->isNotEmpty())
 <style>
 #blue-deals{background:linear-gradient(115deg,#0a213f,#103c65);color:#ecf6ff;padding:1rem;border:1px solid #3a709a;border-radius:18px;margin:1rem 0;min-width:0}
 #blue-deals h2{font-size:1.25rem;color:#ffdb94;margin:.35rem 0}
 #blue-deals .rail{display:flex;gap:.8rem;padding:.5rem 0;overflow:auto;scroll-snap-type:x proximity}
 #blue-deals article{flex:0 0 min(100%,17rem);box-sizing:border-box;scroll-snap-align:start;display:grid;gap:.45rem;border:1px solid #5685ac;background:#0c2747;padding:.9rem;border-radius:14px;overflow-wrap:anywhere}
 #blue-deals strong{color:#8af3d7}#blue-deals small{color:#cadeef}
 #blue-deals button{background:#ffd38a;color:#102747;font-weight:bold;border-radius:10px;padding:.65rem;border:0;cursor:pointer}
 #blue-deals :focus-visible{outline:3px solid #fff;outline-offset:2px}
 </style>
 <section id="blue-deals">
 <h2>{{ $isAr?'عروض التوكنز':'Token offers' }} · {{ $deals->count() }}</h2>
 <small>{{ $isAr?'مرتبة حسب التوفير. يُطبَّق أفضل خصم لكل مقتنى.':'Ranked by savings. Each item receives its best discount.' }}</small>
 <div class="rail">
 @foreach($deals->sortByDesc(fn($d)=>$d[1]['savings']) as [$product,$price,$group])
 <article data-deal="{{ $product->id }}">
  <small>{{ $price['offer_title'][$locale] ?? $price['offer_key'] }} · {{ $periodNames[$price['offer_cadence']] ?? '' }}</small>
  <b>{{ $product->name[$locale] ?? $product->key }}</b>
  <span>🪙 {{ number_format($price['price']) }} <del>{{ number_format($price['original_price']) }}</del> <bdi>−{{ $price['discount_percent'] }}%</bdi></span>
  <strong>{{ $isAr?'التوفير':'Savings' }} {{ number_format($price['savings']) }} {{ $isAr?'توكن':'tokens' }}</strong>
  @if($price['offer_ends_at'])<small>{{ $isAr?'ينتهي':'Ends' }} <time datetime="{{ $price['offer_ends_at'] }}">{{ $price['offer_ends_at'] }}</time></small>@endif
  <button type="button" data-group="{{ $group }}">{{ $isAr?'عرض المقتنى':'View item' }}</button>
 </article>
 @endforeach
 </div>
 </section>
 @endif
 @if(!empty($commerceOffers) || !empty($commerceCatalog['packages']))
 <section class="pro-card r101-web-commerce" style="margin:14px 0">
  <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap"><div><span class="v127-kicker">WARQNAA BLUE</span><h2>{{ $isAr?'العروض والشراء الحقيقي':'Offers & real-money store' }}</h2><p>{{ $isAr?'الدفع الحقيقي لا يمنح أي رصيد إلا بعد تحقق الخادم من الإيصال.':'Paid rewards are granted only after server-side receipt verification.' }}</p></div><span class="btn">🔒 {{ $ui['receipt_verified'] }}</span></div>
  <div class="r101-commerce-grid">
   @foreach(($commerceCatalog['packages'] ?? []) as $pack)
    <div class="r101-commerce-stat"><small>{{$pack['badge'] ?? 'PACK'}}</small><b>{{$pack['icon'] ?? '🪙'}} {{number_format($pack['tokens'] ?? 0)}} {{ $isAr?'توكن':'Tokens' }}</b><span>{{($pack['currency'] ?? 'USD')}} {{number_format(($pack['price_minor'] ?? 0)/100,2)}}</span></div>
   @endforeach
  </div>
 </section>
 @endif

 <nav class="store-category-tabs-v127">
  @foreach($labels as $key=>$label)
   <button type="button" data-store-tab-v127="{{$key}}" class="{{$key===$firstActive?'active':''}}">
    <span>{{$icons[$key]}}</span><b>{{$label}}</b>
    @if($key!=='inventory')<small>{{ ($items[$key] ?? collect())->count() }}</small>@endif
   </button>
  @endforeach
 </nav>

 <div class="store-search-row-v127">
  <input id="storeSearchV127" placeholder="{{ $ui['search_placeholder'] }}">
  <div id="storeTierFiltersV127" class="store-tier-filters-v127">
   @foreach($tierLabels as $tk=>$tl)<button type="button" data-store-tier-v127="{{$tk}}" class="{{$tk==='all'?'active':''}}">{{$tl}}</button>@endforeach
  </div>
  <div id="emojiTierFiltersV127" class="store-tier-filters-v127 hidden">
   @foreach($emojiTiers as $ek=>$el)<button type="button" data-emoji-tier-v127="{{$ek}}" class="{{$ek==='all'?'active':''}}">{{$el}}</button>@endforeach
  </div>
 </div>
 <p id="storeSearchStatusV127" aria-live="polite" style="margin:8px 2px;color:#e7faff;font-weight:800"></p>
 <div id="storeSearchEmptyV127" class="empty-store-v127" role="status" hidden>{{ $ui['search_empty'] }}</div>

 <main class="store-section-frame-v127">
  @foreach($labels as $cat=>$label)
   @if($cat==='inventory')
    <section class="store-category-section-v127" data-store-section-v127="inventory" hidden>
     <div class="store-section-head-v127"><h2>🎒 {{ $ui['my_items'] }}</h2><p>{{ $ui['my_items_desc'] }}</p></div>
     <div class="store-products-grid-v127 inventory-grid-v127">
      @forelse(($inventory ?? collect()) as $inv)
       @php $si=$inv->storeItem; @endphp
       <article class="store-product-card-v127 inventory-owned" data-category="inventory" data-name="{{ strtolower(($si?->name['ar'] ?? '').' '.($si?->name['en'] ?? '').' '.($si?->key ?? '')) }}">
        @php $ownedAsset=$si?->payload['asset_url'] ?? $si?->payload['table_image'] ?? $si?->payload['card_back_image'] ?? null; @endphp
        <div class="product-preview-v127">@if($ownedAsset)<div class="admin-uploaded-cosmetic-preview" style="background-image:url('{{$ownedAsset}}')"></div>@else<div class="shop-icon product-generic-v127">{{ $si?->payload['preview_icon'] ?? '🎁' }}</div>@endif</div>
        <div class="product-info-v127"><h3>{{ $si?->name[$locale] ?? $si?->name['en'] ?? $si?->name['ar'] ?? $ui['item_fallback'] }}</h3><p>{{ $si?->category ?? '' }}</p></div>
        <div class="product-actions-v127">
         <button type="button" onclick="previewStoreItem(this)">{{ $ui['preview'] }}</button>
         @if($inv && !$inv->active)
          <form method="post" action="{{ route('inventory.activate',$inv) }}">@csrf<button class="primary" type="submit">{{ $ui['activate'] }}</button></form>
         @else
          <span class="active-owned-v131">{{ $ui['active'] }}</span>
         @endif
        </div>
       </article>
      @empty
       <div class="empty-store-v127">{{ $ui['no_purchases'] }}</div>
      @endforelse
     </div>
    </section>
   @else
    @php $group=$items[$cat] ?? collect(); @endphp
    <section class="store-category-section-v127 {{$cat===$firstActive?'active':''}}" data-store-section-v127="{{$cat}}" {{$cat===$firstActive?'':'hidden'}}>
     <div class="store-section-head-v127">
      <h2>{{$icons[$cat]}} {{$label}}</h2>
      <p>{{ $sectionDescriptions[$cat] ?? $ui['generic_section'] }}</p>
     </div>

     <div class="store-products-grid-v127">
      @forelse($group as $item)
       @php
        $payload=$item->payload ?: [];
        $color=$payload['color'] ?? ($payload['color1'] ?? '#d4af37');
        $color2=$payload['color2'] ?? '#064e3b';
        $pattern=$payload['pattern'] ?? 'classic';
        $emblem=$payload['emblem'] ?? 'WZ';
        $tier=$payload['tier'] ?? $payload['tab'] ?? 'pro';
        $emojiTier=$payload['emoji_tier'] ?? (($item->price==0)?'free':'vip');
        $name=$item->name[$locale] ?? $item->name['en'] ?? $item->name['ar'] ?? $item->key;
        $quote=$priceQuotes[$item->id] ?? ['price'=>(int)$item->price,'original_price'=>(int)$item->price,'discount_percent'=>0];
        $previewIcon=$payload['preview_icon'] ?? $payload['icon'] ?? $icons[$cat] ?? '🎁';
        $assetUrl=$payload['asset_url'] ?? $payload['table_image'] ?? $payload['card_back_image'] ?? null;
       @endphp
       <form method="post" action="{{ route('store.buy',$item) }}"
        id="product-{{ $item->id }}" class="store-product-card-v127 store-card"
        data-category="{{$cat}}"
        data-tier="{{$tier}}"
        data-emoji-tier="{{$emojiTier}}"
        data-color="{{$color}}"
        data-item-key="{{$item->key}}"
        data-animated="{{ !empty($payload['animated']) ? '1' : '0' }}"
        data-sound-key="{{$payload['sound_key'] ?? ''}}"
        data-name="{{ strtolower(($item->name['ar'] ?? '').' '.($item->name['en'] ?? '').' '.$item->key.' '.$cat) }}">
        @csrf
        <input type="hidden" name="expected_price" value="{{ $quote['price'] }}">
        <div class="product-preview-v127 type-{{$cat}}" style="--item-color:{{$color}};--item-color2:{{$color2}};--item-pattern:{{$pattern}}">
         @if($cat==='table')
          <div class="product-table-v127 table-real-preview-v128 r101-inlay {{$payload['table_class'] ?? $payload['table'] ?? ''}}" @if($assetUrl) style="--r101-table-art:url('{{$assetUrl}}')" @endif><i>{{$assetUrl?'':$emblem}}</i></div>
         @elseif($cat==='card_back')
          <div class="product-cardback-v127 cardback-real-preview-v128 {{$payload['card_back_class'] ?? $payload['card_back'] ?? ''}}" @if($assetUrl) style="background-image:url('{{$assetUrl}}');background-size:cover;background-position:center" @endif><i>{{$assetUrl?'':$emblem}}</i></div>
         @elseif($cat==='emoji_pack')
          <div class="emoji-store-icon product-emoji-v127">{{ $payload['emojis'] ?? $previewIcon }}</div>
         @elseif($cat==='xp_booster')
          <div class="booster-lux-r91" style="--boost-color:{{$color}}"><div class="booster-lux-r91__shield"><span>⚡</span><b>XP</b><i>🚀</i></div><strong>×{{ $payload['multiplier'] ?? '1.5' }} XP</strong></div>
         @elseif($cat==='name_color')
          <div class="name-color-live-preview-v136" style="--sample-color:{{$color}}">
           <img loading="lazy" decoding="async" src="{{ auth()->user()?->profile?->avatar ?: '/assets/avatars/default.svg' }}" alt="avatar">
           <b>{{ auth()->user()?->profile?->display_name ?: auth()->user()?->username }}</b>
           <small>{{ $ui['name_preview'] }}</small>
          </div>
         @elseif($cat==='text_color')
          <div class="product-color-v127 text-color-live-preview-v136" style="--sample-color:{{$color}}"><b>{{ $ui['chat_preview'] }}</b></div>
         @else
          <div class="shop-icon product-generic-v127">{{ $previewIcon }}</div>
         @endif
        </div>
        <div class="product-info-v127">
         <h3>{{ $name }}</h3>
         <p>{{ $item->description[$locale] ?? $item->description['en'] ?? $item->description['ar'] ?? $ui['default_description'] }}</p>
        </div>
        <div class="product-actions-v127">
         <span class="price">@if($cat==='pasha')<img loading="lazy" decoding="async" class="pasha-price-icon-v134" src="/assets/store/basha1.png?v=36-luxury" alt="باشا">@endif 🪙 {{ number_format($quote['price']) }}@if(($quote['discount_percent'] ?? 0)>0)<small style="display:block;color:#ffe996;font-weight:800"><del>{{ number_format($quote['original_price']) }}</del> −{{ $quote['discount_percent'] }}%</small>@endif</span>
         @unless($cat==='pasha')<button type="button" onclick="previewStoreItem(this)">{{ $ui['preview'] }}</button>@endunless
         <button class="primary" type="submit">{{ $ui['buy'] }}</button>
        </div>
       </form>
      @empty
       <div class="empty-store-v127">{{ $ui['no_products'] }}</div>
      @endforelse
     </div>
    </section>
   @endif
  @endforeach
 </main>
</section>

<script>
(function(){
 const root=document.getElementById('storeV127');
 const search=document.getElementById('storeSearchV127');
 const tabs=[...document.querySelectorAll('[data-store-tab-v127]')];
 const tierBtns=[...document.querySelectorAll('[data-store-tier-v127]')];
 const emojiBtns=[...document.querySelectorAll('[data-emoji-tier-v127]')];
 const tierBox=document.getElementById('storeTierFiltersV127');
 const emojiBox=document.getElementById('emojiTierFiltersV127');
 const status=document.getElementById('storeSearchStatusV127');
 const empty=document.getElementById('storeSearchEmptyV127');
 const resultPrefix=@json($ui['search_results']);

 function normalized(value){ return String(value||'').normalize('NFKD').replace(/[\u064B-\u065F\u0670\u06D6-\u06ED]/g,'').replace(/[أإآٱ]/g,'ا').replace(/ى/g,'ي').replace(/ة/g,'ه').toLowerCase().trim(); }

 function activeCat(){ return document.querySelector('[data-store-tab-v127].active')?.dataset.storeTabV127 || 'pasha'; }
 function activeTier(){ return document.querySelector('[data-store-tier-v127].active')?.dataset.storeTierV127 || 'all'; }
 function activeEmoji(){ return document.querySelector('[data-emoji-tier-v127].active')?.dataset.emojiTierV127 || 'all'; }

 function apply(){
  const cat=activeCat();
  const q=normalized(search?.value);
  const tier=activeTier();
  const emoji=activeEmoji();
  document.querySelectorAll('[data-store-section-v127]').forEach(sec=>{
   const on=sec.dataset.storeSectionV127===cat;
   sec.hidden=!on; sec.classList.toggle('active',on);
  });
  tierBox?.classList.toggle('hidden', !['table','card_back','xp_booster','effect','badge','profile_cover'].includes(cat));
  emojiBox?.classList.toggle('hidden', cat!=='emoji_pack');

  const section=document.querySelector(`[data-store-section-v127="${CSS.escape(cat)}"]`);
  if(!section) return;
  const cards=[...section.querySelectorAll('.store-product-card-v127')];
  let visible=0;
  cards.forEach(card=>{
   const okText=!q||normalized(card.dataset.name).includes(q);
   const okTier=!['table','card_back','xp_booster','effect','badge','profile_cover'].includes(cat) || tier==='all' || (card.dataset.tier||'pro')===tier;
   const okEmoji=cat!=='emoji_pack' || emoji==='all' || (card.dataset.emojiTier||'vip')===emoji;
   card.hidden=!(okText&&okTier&&okEmoji);
   if(!card.hidden) visible++;
  });
  if(status) status.textContent=`${resultPrefix}: ${visible} / ${cards.length}`;
  if(empty) empty.hidden=cards.length===0||visible>0;
 }

 tabs.forEach(btn=>btn.addEventListener('click',()=>{
  tabs.forEach(b=>b.classList.toggle('active',b===btn));
  if(search) search.value='';
  apply();
 }));
 tierBtns.forEach(btn=>btn.addEventListener('click',()=>{tierBtns.forEach(b=>b.classList.toggle('active',b===btn)); apply();}));
 emojiBtns.forEach(btn=>btn.addEventListener('click',()=>{emojiBtns.forEach(b=>b.classList.toggle('active',b===btn)); apply();}));
 document.querySelectorAll('#blue-deals article').forEach(deal=>{
  const time=deal.querySelector('time');
  if(time) time.textContent=new Date(time.dateTime).toLocaleString(document.documentElement.lang);
  deal.querySelector('button').addEventListener('click',e=>{
   const card=document.getElementById('product-'+deal.dataset.deal);
   if(!card)return;
   tierBtns.forEach(b=>b.classList.toggle('active',b.dataset.storeTierV127==='all'));
   emojiBtns.forEach(b=>b.classList.toggle('active',b.dataset.emojiTierV127==='all'));
   tabs.find(b=>b.dataset.storeTabV127===e.currentTarget.dataset.group)?.click();
   card.scrollIntoView({block:'center'});
   card.querySelector('button')?.focus({preventScroll:true});
  });
 });
 search?.addEventListener('input',apply);
 apply();
})();
</script>
@endsection
