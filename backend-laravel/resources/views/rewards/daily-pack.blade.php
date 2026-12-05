<section id="daily-pack" class="blue-pack" aria-labelledby="pack-title">
 <div class="blue-pack__top">
  <div>
   <h2 id="pack-title"><span aria-hidden="true">🎁</span> {{ $ar ? 'حزمتي اليومية' : 'My daily pack' }}</h2>
   <p>{{ $ar ? 'حزمة مجانية لكل يوم بحسب توقيت الخادم، وبفاصل 12 ساعة على الأقل بين حزمتين.' : 'One free pack per server calendar day, at least 12 hours apart.' }}</p>
  </div>
  <form action="{{ route('rewards.pack.open') }}" method="post">
   @csrf
   <button class="blue-pack__action" type="submit" @disabled(!$pack['available'])>{{ $ar ? 'فتح الحزمة' : 'Open pack' }}</button>
  </form>
 </div>
 @error('pack')<p role="alert">{{ $message }}</p>@enderror
 @if(session('pack_received'))<p class="blue-pack__receipt" role="status">{{ $ar ? 'استلمت جائزتك. ستجد تفاصيلها في أول السجل.' : 'Reward received. Its details appear first in your history.' }}</p>@endif
 @if(!$pack['available'])
  <p class="blue-pack__next">{{ $ar ? 'تتاح الحزمة التالية في' : 'Next pack opens at' }}
   <time dir="auto" data-next datetime="{{ $pack['next_available_at'] }}">{{ $pack['next_available_at'] }}</time>
  </p>
 @endif
 <h3>{{ $ar ? 'آخر جوائزي' : 'My recent rewards' }}</h3>
 @if(count($pack['history']))
 <ol class="blue-pack__history">
  @foreach($pack['history'] as $row)
   <li>
    <span class="blue-pack__icon" aria-hidden="true">{{ $row['icon'] }}</span>
    <div><strong>{{ $row[$ar?'label_ar':'label_en'] }}</strong>
     @if($row['opened_at'])
     <small>{{ $ar ? 'استُلمت في' : 'Received' }} <time dir="auto" datetime="{{ $row['opened_at'] }}">{{ $row['opened_at'] }}</time></small>
     @endif
     @if($row['expires_at'])
      <small>{{ \Carbon\Carbon::parse($row['expires_at'])->isFuture() ? ($ar?'تنتهي الصلاحية في':'Expires') : ($ar?'انتهت الصلاحية في':'Expired') }}
       <time dir="auto" datetime="{{ $row['expires_at'] }}">{{ $row['expires_at'] }}</time></small>
     @endif
    </div>
   </li>
  @endforeach
 </ol>
 @else
 <p>{{ $ar ? 'بعد فتح أول حزمة، تظهر جائزتك هنا.' : 'Open your first pack to see your reward here.' }}</p>
 @endif
</section>
<style>
body:has(#daily-pack) .topbar,body:has(#daily-pack) .userbar{position:relative!important;inset:auto!important}
.blue-pack__top form{flex:1 0 100%;margin:0}
.blue-pack__top .blue-pack__action{display:block;width:100%;scroll-margin-block:8rem}

.blue-pack{margin:1rem 0;padding:clamp(16px,3vw,32px);border:1px solid #539bc3;border-radius:20px;background:linear-gradient(130deg,#102a48,#123d62);color:#f1f8ff;scroll-margin-top:5rem}
.blue-pack h2,.blue-pack h3{color:#fff;margin:0 0 .5rem}.blue-pack h3{margin-top:1.4rem;font-size:1.1rem}
.blue-pack p{color:#dbeaf8;line-height:1.6;margin:.4rem 0}.blue-pack__top{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem}
.blue-pack button.blue-pack__action{color:#1c2738;background:#ffda84;font:inherit;font-weight:700;border:0;border-radius:12px;padding:.65rem 1.5rem;min-height:44px}
.blue-pack button.blue-pack__action:disabled{background:#324d68;color:#d6e6f2}.blue-pack button:focus-visible{outline:3px solid white;outline-offset:3px}
.blue-pack__history{margin:0;padding:0;display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,250px),1fr));gap:.6rem;list-style:none}
.blue-pack__history li{display:flex;gap:.8rem;align-items:center;border:1px solid #386480;border-radius:12px;background:#102f4b;padding:.75rem}
.blue-pack__icon{font-size:1.65rem}.blue-pack small{display:block;color:#c7dced;margin-top:.25rem}.blue-pack__receipt{border-inline-start:3px solid #90dfbd;padding-inline-start:.6rem}
</style>
<script>
(() => {
 // On this page, start with room for the receipt. Keep the player's chat
 // preference for other pages, and leave the regular reopen control available.
 window.addEventListener('DOMContentLoaded', () => {
   const dock = document.getElementById('chatDock');
   const reopen = document.getElementById('chatReopen');
   if (!dock || !reopen) return;
   dock.classList.add('hidden');
   dock.classList.remove('chat-expanded','chat-maximized','chat-minimized');
   dock.style.removeProperty('display');
   reopen.classList.remove('hidden');
   reopen.style.removeProperty('display');
   reopen.addEventListener('click', () => {
     dock.classList.remove('hidden','closed','chat-closed','minimized','chat-minimized');
     dock.classList.add('chat-expanded');
     dock.style.removeProperty('display');
     reopen.classList.add('hidden');
     reopen.style.removeProperty('display');
   });
 }, {once:true});
 const section = document.getElementById('daily-pack');
 const locale = @js($ar ? 'ar' : 'en');
 const formatter = new Intl.DateTimeFormat(locale, {year:'numeric',month:'short',day:'numeric',hour:'numeric',minute:'2-digit',timeZoneName:'short'});
 for (const time of section.querySelectorAll('time')) {
   const stamp = Date.parse(time.dateTime);
   if (Number.isFinite(stamp)) time.textContent = formatter.format(stamp);
 }
 const next = section.querySelector('[data-next]');
 if (!next) return;
 // Anchor to the server clock even on devices whose wall clock is inaccurate.
 const remaining = Date.parse(next.dateTime) - Date.parse(@js(now()->toIso8601String()));
 const start = performance.now();
 function sync() {
   if (performance.now()-start < remaining) return;
   section.querySelector('button').disabled = false;
   next.parentElement.hidden = true;
   clearInterval(timer);
   document.removeEventListener('visibilitychange',sync);
 }
 const timer = setInterval(sync, 1000);
 document.addEventListener('visibilitychange',sync);
 sync();
})();
</script>
