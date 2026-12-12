@extends('layouts.app')
@section('title', app()->isLocale('ar') ? 'إدارة محتوى اللعبة' : 'Game content management')
@section('content')
@php
$ar = app()->isLocale('ar');
$t = fn($arabic,$english) => $ar ? $arabic : $english;
$names = ['games'=>$t('الألعاب','Games'),'competitions'=>$t('المنافسات','Competitions'),'clubs'=>$t('النوادي','Clubs'),'tokens'=>$t('حركة التوكنز','Token ledger')];
@endphp
<style>
.wb-content{box-sizing:border-box;overflow-wrap:anywhere;min-width:0;width:100%;max-width:64rem;margin:auto;padding:clamp(1rem,3vw,2rem);background:#0a2040;color:#eef6ff;border-radius:1rem}
.wb-content nav,.wb-content .paging{display:flex;flex-wrap:wrap;gap:.65rem;margin:1rem 0}
.wb-content nav a,.wb-content button,.wb-content .paging a{padding:.55rem .95rem;border-radius:.55rem;color:#eef6ff;background:#164478;border:1px solid #447cb0;text-decoration:none}
.wb-content nav [aria-current=page],.wb-content button{background:#efd596;color:#132942;font-weight:700}
.wb-content details,.wb-content .ledger{border:1px solid #355979;border-radius:.65rem;margin:.65rem 0;padding:.85rem;background:#102e50}
.wb-content summary{cursor:pointer;font-weight:700}.wb-content small{color:#b3cbe0}
.wb-content .fields{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,16rem),1fr));gap:.8rem;margin:1rem 0}
.wb-content label{display:grid;gap:.3rem}.wb-content input,.wb-content select,.wb-content textarea{box-sizing:border-box;width:100%;padding:.6rem;background:#081e35;color:white;border:1px solid #7297b9;border-radius:.4rem;font:inherit}
.wb-content :focus-visible{outline:3px solid #ffd583;outline-offset:2px}.wb-content .ledger{display:flex;gap:1rem;flex-wrap:wrap}.wb-content .filter{display:flex;gap:.75rem;align-items:end;flex-wrap:wrap}
.wb-content .fields>* , .wb-content label, .wb-content input, .wb-content textarea, .wb-content select{min-width:0;max-width:100%}
@media(max-width:600px){.wb-content .fields{grid-template-columns:minmax(0,1fr)}.wb-content h1{font-size:1.4rem}.wb-content .filter label{width:100%}}
</style>
<section class="wb-content" dir="{{ $ar?'rtl':'ltr' }}">
<h1>{{ $t('إدارة محتوى اللعبة','Game content management') }}</h1>
<nav aria-label="{{ $t('أقسام الإدارة','Management sections') }}">@foreach($tabs as $tab)<a href="{{ route('admin.content',$tab) }}" @if($section===$tab) aria-current="page" @endif>{{ $names[$tab] }}</a>@endforeach</nav>
@if(session('content_saved'))<p role="status">{{ $t('تم حفظ التعديل.','Changes saved.') }}</p>@endif
@if($errors->any())<ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
<h2>{{ $names[$section] }} <small>({{ number_format($rows->total()) }})</small></h2>
@if($section==='tokens')
<form class="filter" method="get"><label>{{ $t('رقم حساب اللاعب','Player account ID') }}<input type="number" min="1" name="account" value="{{ request('account') }}"></label><button>{{ $t('بحث','Search') }}</button></form>
@endif
@forelse($rows as $row)
@if($section==='tokens')
<div class="ledger"><b>#{{ $row->id }}</b><time>{{ $row->created_at }}</time><bdi>{{ $row->type }}</bdi><span>{{ $t('الحساب','Account') }} #{{ $row->user_id }}</span>@if($row->counterparty_id)<span>{{ $t('الطرف المقابل','Counterparty') }} #{{ $row->counterparty_id }}</span>@endif<span>{{ $t('المبلغ','Amount') }} <bdi>{{ $row->amount }}</bdi></span><span>{{ $t('الرسوم','Fee') }} {{ $row->fee }}</span></div>
@else
@php($retry = $errors->any() && (int) old('_row') === $row->id)
<details @if($retry) open @endif>
<summary>{{ $section==='clubs' ? $row->name : ($row->name[app()->getLocale()] ?? $row->key ?? $names[$section]) }} <small>#{{ $row->id }}</small></summary>
<form method="post" action="{{ route('admin.content.update',[$section,$row->id]) }}">@csrf @method('patch')
<input type="hidden" name="_row" value="{{ $row->id }}"><input type="hidden" name="revision" value="{{ $retry ? old('revision') : \App\Http\Controllers\AdminContentController::revision($row) }}">
@if($section==='clubs')
<div class="fields"><label>{{ $t('اسم النادي','Club name') }}<input name="name" required maxlength="120" value="{{ $retry ? old('name') : $row->name }}"></label>
<label>{{ $t('الانضمام','Membership') }}<select name="visibility">@foreach(['public'=>$t('مفتوح','Public'),'request'=>$t('بطلب','By request'),'private'=>$t('خاص','Private')] as $key=>$label)<option value="{{ $key }}" @selected(($retry ? old('visibility') : $row->visibility)===$key)>{{ $label }}</option>@endforeach</select></label>
<label>{{ $t('وصف النادي','Club description') }}<textarea name="description" maxlength="1000">{{ $retry ? old('description') : $row->description }}</textarea></label></div>
@else
@if($section==='competitions')<p>{{ $t('رسوم الدخول','Entry fee') }} {{ $row->entry_fee }} · {{ $t('صندوق الجوائز','Prize pool') }} {{ $row->prize_pool }}</p>@endif
<div class="fields">@foreach(['ar'=>$t('العربية','Arabic'),'en'=>$t('الإنجليزية','English')] as $lang=>$label)
<div lang="{{ $lang }}" dir="{{ $lang==='ar'?'rtl':'ltr' }}"><label>{{ $t('الاسم','Name') }} · {{ $label }}<input name="name_{{ $lang }}" required maxlength="120" value="{{ $retry ? old('name_'.$lang) : ($row->name[$lang] ?? '') }}"></label>
<label>{{ $section==='games' ? $t('ملاحظات القواعد','Rule notes') : $t('وصف المنافسة','Competition description') }} · {{ $label }}<textarea rows="4" name="text_{{ $lang }}" maxlength="10000">{{ $retry ? old('text_'.$lang) : ($section==='games' ? ($row->rules['rules_'.$lang] ?? '') : ($row->description[$lang] ?? '')) }}</textarea></label></div>
@endforeach</div>
@endif
<button>{{ $t('حفظ التعديل','Save changes') }}</button></form>
</details>
@endif
@empty<p>{{ $t('لا توجد سجلات مطابقة.','No matching records.') }}</p>@endforelse
@if($rows->hasPages())<div class="paging">@if($rows->previousPageUrl())<a href="{{ $rows->previousPageUrl() }}">{{ $t('السابق','Previous') }}</a>@endif<span>{{ $rows->currentPage() }} / {{ $rows->lastPage() }}</span>@if($rows->nextPageUrl())<a href="{{ $rows->nextPageUrl() }}">{{ $t('التالي','Next') }}</a>@endif</div>@endif
</section>
<script>
    // Keep the chat available as an icon while editing, without changing the player's preference.
    window.addEventListener('load', () => {
        const dock = document.getElementById('chatDock');
        const reopen = document.getElementById('chatReopen');
        if (!dock || !reopen) return;
        dock.classList.remove('chat-expanded', 'chat-maximized', 'chat-minimized');
        dock.classList.add('hidden', 'chat-closed');
        dock.style.display = 'none';
        reopen.classList.remove('hidden');
        reopen.style.display = 'grid';
    });
</script>
@endsection
