<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title', app()->getLocale() === 'en' ? 'Warqnaa | Social card games' : 'Warqnaa | منصة ألعاب ورق عربية')</title>
    <meta name="description" content="{{ app()->getLocale() === 'en' ? 'Warqnaa is a social card-game platform for Tarneeb, Hand, Banakel, Baloot, Trix and Tawla, with rooms, clubs, competitions and a store.' : 'Warqnaa منصة ألعاب ورق عربية اجتماعية: طرنيب، هاند، بناكل، بلوت، تركس وطاولة مع غرف، مجموعات، منافسات ومتجر.' }}">
    <meta name="keywords" content="{{ app()->getLocale() === 'en' ? 'card games, Tarneeb, Hand, Banakel, Baloot, Trix, Tawla, Warqnaa' : 'ألعاب ورق, طرنيب, هاند, بناكل, بلوت, تركس, طاولة, Warqnaa' }}">
    <meta property="og:title" content="Warqnaa">
    <meta property="og:description" content="{{ app()->getLocale() === 'en' ? 'A polished, secure and social card-game platform.' : 'منصة ألعاب ورق عربية احترافية وآمنة وممتعة.' }}">
    <meta name="theme-color" content="#0879c8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/assets/icons/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/assets/icons/icon-192.png">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta name="robots" content="index,follow,max-image-preview:large">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <script type="application/ld+json">
    {"@context":"https://schema.org","@type":"WebApplication","name":"Warqnaa","applicationCategory":"GameApplication","operatingSystem":"Web","inLanguage":"{{ app()->getLocale() === 'en' ? 'en' : 'ar' }}","description":"{{ app()->getLocale() === 'en' ? 'A polished social card-game platform' : 'منصة ألعاب ورق عربية اجتماعية احترافية' }}"}
    </script>
    <link rel="stylesheet" href="/assets/css/app.css?v=139-mobile-app-no-studio">
    <link rel="stylesheet" href="/assets/css/mobile-app.css?v=139-mobile-app-no-studio">
    <link rel="stylesheet" href="/assets/css/v201-r4-store.css?v=4">
    <link rel="stylesheet" href="/assets/css/r9-design-system.css?v=209">
    <link rel="stylesheet" href="/assets/css/r11-social-world.css?v=230">
    <link rel="stylesheet" href="/assets/css/r12-competitive-arena.css?v=240">
    <link rel="stylesheet" href="/assets/css/b303-global-premium.css?v=303">
    <link rel="stylesheet" href="/assets/css/b304-vertical-legend.css?v=304">
    <script>window.WARQNAA_R64={version:'1.7.0',build:640,playRoomsEconomyCommunity:true};</script>
    <script>window.WARQNAA_R61={version:'1.4.0',build:610,homeProfileSocialNavigation:true,pairedTableCardBacks:true}; window.WARQNAA_R11={version:'0.6.0',build:230,socialWorld:true}; window.WARQNAA_R12={version:'0.7.0',build:240,competitiveArena:true}; window.WARQNAA_R13={version:'0.8.0',build:250,engineGold:true}; window.WARQNAA_R14={version:'1.0.0',build:260,globalRelease:true}; window.WARQNAA_R14_3={version:'1.0.3',build:263,ciEngineSecurity:true,accountSecurity:true}; window.WARQNAA_B303={version:'1.2.0',build:303,premiumRuntime:true,socialStability:true}; window.WARQNA_V130=true; window.WARQNA_V129=true; window.WARQNA_V128=true; window.WARQNA_V122=true; window.WARQNA_V123=true; window.WARQNA_V124=true; window.CSRF='{{ csrf_token() }}'; window.WARQNA_LOCALE='{{ app()->getLocale() }}'; window.AUTH_ID={{ auth()->check() ? auth()->id() : 'null' }}; window.PREF_URL='{{ auth()->check() ? route('preferences.quick') : '' }}';</script>
    <script defer src="/assets/js/r48-card-art.js?v=48"></script>
    @if(session()->has('warqna_locale'))
    <script>
        try { localStorage.setItem('warqnaLang', document.documentElement.lang); } catch (error) {}
    </script>
    @endif
    <script defer src="/assets/js/app.js?v=48-approved-card-faces"></script>
    <script defer src="/assets/js/mobile-app.js?v=701-admin1"></script>
    <script defer src="/assets/js/r36-rummy-workspace.js?v=40-turn-controls"></script>
<link rel="stylesheet" href="{{ asset('assets/css/r10-1-experience.css') }}?v=221">
<link rel="stylesheet" href="{{ asset('assets/css/b306-app-parity.css') }}?v=306-parity">
<link rel="stylesheet" href="{{ asset('assets/css/b307-cardroom-ui.css') }}?v=40-rummy-turn-controls">
    <link rel="stylesheet" href="{{ asset('assets/css/r5-world-class.css') }}?v=r5">
    <link rel="stylesheet" href="{{ asset('assets/css/r6-1-world-class.css') }}?v=640">
    <link rel="stylesheet" href="{{ asset('assets/css/r48-approved-art.css') }}?v=52">
    <link rel="stylesheet" href="{{ asset('assets/css/r43-reference-screens.css') }}?v=43">
@if(request()->routeIs('admin.commerce.offers','store'))
<style>
@media(min-width:1150px){
 html body.warqna-b304 div.topbar {
  position:relative!important;inset:auto!important;box-sizing:border-box!important;
  width:calc(100% - 28px)!important;max-height:none!important;margin:10px auto!important;
  flex-direction:row!important;flex-wrap:wrap!important;align-items:center!important;
  overflow:visible!important
 }
 html body.warqna-b304 main.page,html body.warqna-b304 .userbar {
  box-sizing:border-box!important;width:calc(100% - 28px)!important;margin:12px auto!important
 }
}
/* Keep the chat accessible below the catalog and leave room for the picker on narrow screens. */
html body #chatDock.chat-dock.chat-expanded {
 position:relative!important;inset:auto!important;transform:none!important;margin:1rem auto 6rem!important;
 max-width:min(96vw,34rem)!important;z-index:1!important
}
@media(max-width:900px){
 html body nav.mobile-bottom-nav{position:relative!important;inset:auto!important;transform:none!important;margin:1rem auto!important}
 html{scroll-padding-block:4rem 5rem}
}
</style>
@endif
</head>
@php
    $english = app()->getLocale() === 'en';
    $localeCode = $english ? 'en' : 'ar';
    $fallbackLocale = $english ? 'ar' : 'en';
    $t = fn(string $ar, string $en) => $english ? $en : $ar;
    $studioBrand = \App\Models\SiteSetting::getValue('studio_brand_'.$localeCode,'');
    $studioStore = \App\Models\SiteSetting::getValue('studio_store_label_'.$localeCode,'');
    $currentUser = auth()->user();
    $currentProfile = $currentUser?->profile;
    $soundEnabled = $currentUser ? (($currentProfile?->sound_enabled !== false) ? '1' : '0') : '1';
    $nameColor = $currentProfile?->name_color ?? '#facc15';
    $textColor = $currentProfile?->chat_color ?? ($currentProfile?->text_color ?? '#ffffff');
    $globalTheme = class_exists('\App\Models\SiteSetting') ? \App\Models\SiteSetting::getValue('default_theme','dark') : 'royal';
    $forceGlobalTheme = class_exists('\App\Models\SiteSetting') ? \App\Models\SiteSetting::getValue('force_global_theme',false) : false;
    $siteTheme = $forceGlobalTheme ? $globalTheme : ($currentProfile?->active_site_theme ?? $globalTheme ?? 'dark');
    $nameFrame = $currentProfile?->active_name_frame ?? 'glow-gold';
    $ownedEmojis = $currentUser ? $currentUser->inventoryItems()->with('storeItem')->whereHas('storeItem', fn($q)=>$q->where('category','emoji_pack'))->get()->flatMap(fn($inv)=>preg_split('//u', (string)($inv->storeItem?->payload['emojis'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))->filter()->values()->all() : [];
    $freeEmojis = ['😂','🤣','😍','👋','👍','😡','😢','😭','😱','🤔','☕','🌹','😀','😄','😁','👏','🙌','👌','😉','😊'];
    $emojiList = array_values(array_unique(array_merge($freeEmojis,$ownedEmojis)));
    $publicGameKeys=array_keys(\App\Services\Games\GameCatalog::all());
    $navGames = $currentUser ? \App\Models\Game::where('active',true)->whereIn('key',$publicGameKeys)->orderBy('id')->get() : collect();
    $recentNotifs = $currentUser ? $currentUser->notifications()->latest()->limit(8)->get() : collect();
    $clubNotif = $currentUser ? $currentUser->notifications()->where('read',false)->where('type','like','%club%')->count() : 0;
    $gameNotif = $currentUser ? $currentUser->notifications()->where('read',false)->whereIn('type',['room_invite','game_invite'])->count() : 0;
    $tourNotif = $currentUser ? $currentUser->notifications()->where('read',false)->where('type','like','%tournament%')->count() : 0;
    $msgNotif = $currentUser ? $currentUser->notifications()->where('read',false)->whereIn('type',['private_message','friend_request'])->count() : 0;
    $activeRoom = $currentUser ? \App\Models\Room::with('game')->whereHas('players', fn($q)=>$q->where('user_id',$currentUser->id)->where('is_bot',false))->whereIn('status',['waiting','bidding','playing'])->latest()->first() : null;
@endphp
@php $globalAnnouncement = class_exists('\App\Models\SiteSetting') ? \App\Models\SiteSetting::getValue('global_announcement','') : ''; $customCss = class_exists('\App\Models\SiteSetting') ? \App\Models\SiteSetting::getValue('custom_css','') : ''; @endphp
<body class="warqna-pro-social warqna-r9 warqna-b303 warqna-b304 warqna-r61 theme-{{ $siteTheme }} {{ request()->routeIs('store') ? 'is-store-page' : '' }} {{ request()->routeIs('room.show') ? 'is-room-page' : '' }}" data-sound="{{ $soundEnabled }}" data-user="{{ $currentUser?->username ?? '' }}" data-theme="{{ $siteTheme }}" data-theme-locked="{{ $forceGlobalTheme ? '1' : '0' }}" data-theme-authority="{{ $currentUser ? 'server' : 'local' }}" data-country-code="{{ $currentProfile?->country_code ?? 'PS' }}" data-country-name="{{ country_name($currentProfile?->country_code ?? 'PS') }}" style="--my-name-color:{{ $nameColor }};--my-text-color:{{ $textColor }}">
    @if($globalAnnouncement)<div class="global-announcement">{{ $globalAnnouncement }}</div>@endif
    @if($customCss)<style id="adminCustomCss">{!! $customCss !!}</style>@endif
    @php
        $uiGet = fn($key,$default)=> class_exists('\App\Models\SiteSetting') ? \App\Models\SiteSetting::getValue($key,$default) : $default;
        $uiPx = fn($key,$default)=> (int)$uiGet($key,$default).'px';
        $uiPct = fn($key,$default)=> (int)$uiGet($key,$default).'%';
        $uiColor = fn($key,$default)=> preg_match('/^#[0-9a-fA-F]{6}$/',(string)$uiGet($key,$default)) ? $uiGet($key,$default) : $default;
        $buttonStyle=$uiGet('ui_button_style','gradient');
        $cardShadow=$uiGet('ui_card_shadow','medium');
        $tableShape=$uiGet('ui_table_shape','rounded');
        $animationLevel=$uiGet('ui_animation_level','soft');
    @endphp
    <style id="adminNoCodeDesignerCss">
    body{
        --admin-btn-w:{{$uiPx('ui_button_width',126)}};--admin-btn-h:{{$uiPx('ui_button_height',46)}};--admin-btn-radius:{{$uiPx('ui_button_radius',16)}};--admin-btn-font:{{$uiPx('ui_button_font',14)}};--admin-btn-gap:{{$uiPx('ui_button_gap',8)}};
        --admin-btn-bg:{{$uiColor('ui_button_bg','#2e225f')}};--admin-btn-text:{{$uiColor('ui_button_text','#ffffff')}};--admin-primary-1:{{$uiColor('ui_primary_bg','#facc15')}};--admin-primary-2:{{$uiColor('ui_primary_bg2','#ec4899')}};
        --admin-panel-bg:{{$uiColor('ui_panel_bg','#0f172a')}};--admin-card-bg:{{$uiColor('ui_card_bg','#1e293b')}};--admin-site-bg1:{{$uiColor('ui_site_bg1','#07170f')}};--admin-site-bg2:{{$uiColor('ui_site_bg2','#020617')}};
        --admin-card-radius:{{$uiPx('ui_card_radius',24)}};--admin-card-padding:{{$uiPx('ui_card_padding',18)}};--admin-card-gap:{{$uiPx('ui_card_gap',16)}};--admin-card-min-h:{{$uiPx('ui_card_min_height',220)}};
        --admin-page-padding:{{$uiPx('ui_page_padding',18)}};--admin-page-max:{{$uiPx('ui_page_max_width',1500)}};--admin-nav-height:{{$uiPx('ui_nav_height',60)}};--admin-nav-radius:{{$uiPx('ui_nav_radius',16)}};
        --admin-store-card-w:{{$uiPx('ui_store_card_width',220)}};--admin-store-card-h:{{$uiPx('ui_store_card_height',270)}};--admin-store-icon:{{$uiPx('ui_store_icon_size',72)}};--admin-store-price:{{$uiColor('ui_store_price_color','#facc15')}};
        --admin-game-card-w:{{$uiPx('ui_game_card_width',230)}};--admin-game-card-h:{{$uiPx('ui_game_card_height',230)}};--admin-game-icon:{{$uiPx('ui_game_icon_size',64)}};
        --admin-table-radius:{{$uiPx('ui_table_radius',46)}};--admin-table-border:{{$uiPx('ui_table_border',16)}};--admin-table-height:{{$uiPx('ui_table_min_height',610)}};--admin-table-scale:{{(int)$uiGet('ui_table_center_scale',92)}};--admin-table-bg1:{{$uiColor('ui_table_bg1','#16a34a')}};--admin-table-bg2:{{$uiColor('ui_table_bg2','#064e3b')}};--admin-table-border-color:{{$uiColor('ui_table_border_color','#5b3718')}};
        --admin-play-card-w:{{$uiPx('ui_card_play_width',58)}};--admin-play-card-h:{{$uiPx('ui_card_play_height',82)}};--admin-player-avatar:{{$uiPx('ui_player_avatar',56)}};
        --admin-chat-w:{{$uiPx('ui_chat_width',340)}};--admin-chat-h:{{$uiPx('ui_chat_height',560)}};--admin-chat-radius:{{$uiPx('ui_chat_radius',24)}};--admin-chat-font:{{$uiPx('ui_chat_font',14)}};--admin-chat-btn-w:{{$uiPx('ui_chat_button_width',82)}};--admin-chat-btn-h:{{$uiPx('ui_chat_button_height',40)}};--admin-chat-btn-radius:{{$uiPx('ui_chat_button_radius',14)}};--admin-chat-input-h:{{$uiPx('ui_chat_input_height',44)}};--admin-chat-emoji:{{$uiPx('ui_chat_emoji_size',34)}};--admin-chat-gap:{{$uiPx('ui_chat_gap',8)}};--admin-notif-w:{{$uiPx('ui_notif_width',420)}};--admin-profile-w:{{$uiPx('ui_profile_width',560)}};--admin-profile-font:{{$uiPx('ui_profile_font',13)}};--admin-nav-bg:{{$uiColor('ui_nav_bg','#020617')}};--admin-chat-bg:{{$uiColor('ui_chat_bg','#0f172a')}};--admin-chat-head:{{$uiColor('ui_chat_header_bg','#312e81')}};--admin-chat-btn-bg:{{$uiColor('ui_chat_button_bg','#2e225f')}};--admin-chat-btn-text:{{$uiColor('ui_chat_button_text','#ffffff')}};--admin-chat-input-bg:{{$uiColor('ui_chat_input_bg','#020617')}};--admin-chat-message-bg:{{$uiColor('ui_chat_message_bg','#1e293b')}};
        background:radial-gradient(circle at top,var(--admin-site-bg1),var(--admin-site-bg2) 68%)!important;
    }
    .page{max-width:var(--admin-page-max)!important;margin-inline:auto!important;padding:var(--admin-page-padding)!important}.topbar,.userbar{min-height:var(--admin-nav-height)!important;border-radius:0 0 var(--admin-nav-radius) var(--admin-nav-radius)!important;background:color-mix(in srgb,var(--admin-nav-bg),transparent 8%)!important}.btn,button,.topbar a,.userbar button{min-height:var(--admin-btn-h)!important;border-radius:var(--admin-btn-radius)!important;font-size:var(--admin-btn-font)!important;gap:var(--admin-btn-gap)!important;color:var(--admin-btn-text)!important}@if($buttonStyle==='gradient').btn,button,.topbar a,.userbar button{background:linear-gradient(135deg,var(--admin-btn-bg),color-mix(in srgb,var(--admin-primary-2),#000 10%))!important}.primary,button.primary{background:linear-gradient(135deg,var(--admin-primary-1),var(--admin-primary-2))!important}@elseif($buttonStyle==='glass').btn,button,.topbar a,.userbar button{background:color-mix(in srgb,var(--admin-btn-bg),transparent 48%)!important;backdrop-filter:blur(16px)!important;border:1px solid color-mix(in srgb,var(--admin-primary-1),transparent 55%)!important}@elseif($buttonStyle==='outline').btn,button,.topbar a,.userbar button{background:transparent!important;border:1px solid var(--admin-primary-1)!important}.primary,button.primary{background:var(--admin-primary-1)!important;color:#06110d!important}@else.btn,button,.topbar a,.userbar button{background:var(--admin-btn-bg)!important}.primary,button.primary{background:var(--admin-primary-1)!important;color:#06110d!important}@endif
    .game-card,.store-card,.club-card,.tournament-card,.room-card,.pro-card,.mini-card,.admin-card,.builder-card,.store-product-card-v127{border-radius:var(--admin-card-radius)!important;padding:var(--admin-card-padding)!important;background:linear-gradient(145deg,var(--admin-card-bg),color-mix(in srgb,var(--admin-panel-bg),#000 20%))!important;min-height:var(--admin-card-min-h)}@if($cardShadow==='strong').game-card,.store-card,.pro-card,.mini-card{box-shadow:0 28px 90px rgba(0,0,0,.58)!important}@elseif($cardShadow==='medium').game-card,.store-card,.pro-card,.mini-card{box-shadow:0 18px 48px rgba(0,0,0,.38)!important}@elseif($cardShadow==='soft').game-card,.store-card,.pro-card,.mini-card{box-shadow:0 10px 28px rgba(0,0,0,.24)!important}@else.game-card,.store-card,.pro-card,.mini-card{box-shadow:none!important}@endif
    .store-grid,.store-products-grid-v127{grid-template-columns:repeat(auto-fill,minmax(var(--admin-store-card-w),1fr))!important;gap:var(--admin-card-gap)!important}.store-card,.store-product-card-v127{min-height:var(--admin-store-card-h)!important}.shop-icon,.product-generic-v127,.emoji-store-icon{font-size:var(--admin-store-icon)!important}.product-actions-v127 .price,.price,.tokens,.admin-demo-price-v137{color:var(--admin-store-price)!important}.game-grid{grid-template-columns:repeat(auto-fill,minmax(var(--admin-game-card-w),1fr))!important;gap:var(--admin-card-gap)!important}.game-card{min-height:var(--admin-game-card-h)!important}.game-icon,.game-icon-pro-v130{font-size:var(--admin-game-icon)!important}
    .game-table.premium-table,.game-table{min-height:var(--admin-table-height)!important;border-radius:@if($tableShape==='stadium')999px @elseif($tableShape==='square-soft')var(--admin-table-radius) @else var(--admin-table-radius) @endif!important;border-width:var(--admin-table-border)!important;border-color:var(--admin-table-border-color)!important;background:radial-gradient(circle at center,var(--admin-table-bg1),var(--admin-table-bg2) 72%)!important}.center-board{scale:calc(var(--admin-table-scale) / 100)!important}.hand-row .card,.card{width:var(--admin-play-card-w)!important;height:var(--admin-play-card-h)!important}.seat-profile img,.player-ring,.player-ring img{width:var(--admin-player-avatar)!important;height:var(--admin-player-avatar)!important}.chat-dock{width:var(--admin-chat-w)!important;height:var(--admin-chat-h)!important;border-radius:var(--admin-chat-radius)!important;font-size:var(--admin-chat-font)!important;background:linear-gradient(145deg,var(--admin-chat-bg),color-mix(in srgb,var(--admin-chat-bg),#000 28%))!important}.chat-head{background:linear-gradient(135deg,var(--admin-chat-head),color-mix(in srgb,var(--admin-chat-head),#000 34%))!important}.chat-tabs{gap:var(--admin-chat-gap)!important;padding:var(--admin-chat-gap)!important}.chat-tabs button,.chat-head button,.chat-send button{min-width:var(--admin-chat-btn-w)!important;min-height:var(--admin-chat-btn-h)!important;border-radius:var(--admin-chat-btn-radius)!important;background:var(--admin-chat-btn-bg)!important;color:var(--admin-chat-btn-text)!important}.chat-send input,.chat-search{min-height:var(--admin-chat-input-h)!important;background:var(--admin-chat-input-bg)!important}.chat-body .msg,.game-chat-msg{background:var(--admin-chat-message-bg)!important}.emoji-palette button,.quick-reactions-box-v132 button{font-size:var(--admin-chat-emoji)!important;min-width:calc(var(--admin-chat-emoji) + 18px)!important;min-height:calc(var(--admin-chat-emoji) + 18px)!important}.notification-drawer,.notification-drawer-v136{width:min(var(--admin-notif-w),calc(100vw - 24px))!important}.profile-modal,.profile-modal-card{width:min(var(--admin-profile-w),calc(100vw - 22px))!important;font-size:var(--admin-profile-font)!important}@if($animationLevel==='none')*,*:before,*:after{animation:none!important;transition:none!important}@elseif($animationLevel==='premium').btn:hover,button:hover,.game-card:hover,.store-card:hover{transform:translateY(-4px) scale(1.015)!important;filter:brightness(1.08)!important}@endif
    </style>
    <div class="topbar">
        <a class="brand" href="{{ auth()->check() ? route('games') : route('home') }}">{{ $studioBrand !== '' ? $studioBrand : $t('ورقنا زون','Warqnaa Zone') }}</a>
        @auth
            <button type="button" class="nav-drop-btn games-top-only-v128" onclick="toggleTopPanel('gamesCurtain')" data-i18n="all_games" aria-haspopup="dialog">🎮 {{ $t('الألعاب','Games') }} ▾</button>
            <a href="{{ route('game.rules') }}" data-i18n="rules">{{ $t('قوانين الألعاب','Game rules') }}</a>
            <a href="{{ route('store') }}" @if($studioStore === '') data-i18n="store" @endif>{{ $studioStore !== '' ? $studioStore : $t('المتجر','Store') }}</a><a href="{{ route('rewards') }}">{{ $t('المكافآت','Rewards') }}</a>
            <a href="{{ route('social-world') }}">✦ {{ $t('العالم الاجتماعي','Social World') }}</a>
            <a href="{{ route('competitive') }}">♛ {{ $t('الساحة التنافسية','Competitive') }}</a>
            <a href="{{ route('clubs') }}" data-i18n="groups">{{ $t('المجموعات','Clubs') }}</a>
            <a href="{{ route('tournaments') }}" data-i18n="competitions">{{ $t('المنافسات','Competitions') }}</a>
            <a class="nav-drop-btn" href="{{ route('notifications') }}">{{ $t('الإشعارات','Notifications') }}</a>
            <button type="button" class="nav-drop-btn" onclick="openProfile({{ auth()->id() }})"><span data-i18n="my_profile">{{ $t('بروفايلي','My profile') }}</span></button>
            <a href="{{ route('settings') }}" data-i18n="settings">{{ $t('الإعدادات','Settings') }}</a>
            <a href="{{ route('about') }}"><span data-i18n="about">{{ $t('حول','About') }}</span></a>
            <a href="{{ route('contact') }}" data-i18n="contact">{{ $t('اتصل بنا','Contact us') }}</a>
            @if($currentUser?->is_admin)<a href="{{ route('admin') }}"><span data-i18n="admin">{{ $t('الإدارة','Admin') }}</span></a>@endif
        @endauth
    </div>
    @auth
        
        
        <div id="gamesCurtain" class="wz-games-menu-v130 hidden" role="dialog" aria-label="{{ $t('قائمة الألعاب','Games menu') }}">
            <div class="wz-games-menu-card-v130">
                <div class="wz-games-menu-head-v130">
                    <div>
                        <b>🎮 {{ $t('الألعاب','Games') }}</b>
                        <small>{{ $t('اختر لعبة بسرعة. تختفي القائمة مباشرة بعد اختيار اللعبة أو الضغط خارجها.','Choose a game quickly. The menu closes after a selection or an outside click.') }}</small>
                    </div>
                    <div class="wz-games-menu-tools-v130">
                        <input id="navGameSearchV130" type="search" placeholder="{{ $t('ابحث عن لعبة...','Search games...') }}" aria-label="{{ $t('البحث في الألعاب','Search games') }}">
                        <a href="{{ route('games') }}">{{ $t('صفحة الألعاب','Games page') }}</a>
                        <button type="button" class="wz-games-close-v130" data-games-close-v130>×</button>
                    </div>
                </div>
                @php
                    $navFamilies=['all'=>$t('الكل','All')];
                @endphp
                <div class="wz-games-tabs-v130">
                    @foreach($navFamilies as $fk=>$fl)
                        <button type="button" data-game-family-v130="{{$fk}}" class="{{$fk==='all'?'active':''}}">{{$fl}}</button>
                    @endforeach
                </div>
                <div class="wz-games-grid-v130">
                    @foreach($navGames as $g)
                        @php $family=$g->rules['family'] ?? 'training'; $engine=$g->rules['engine'] ?? ''; @endphp
                        <a class="wz-game-pop-v130 {{ $g->key }}"
                           data-game-link-v130
                           data-family="{{$family}}"
                           data-name="{{ strtolower($g->key.' '.($g->name['ar'] ?? '').' '.($g->name['en'] ?? '').' '.$engine) }}"
                           href="{{ route('rooms.index',$g->key) }}">
                            <span class="game-icon-pro-v130">{{ $g->rules['icon'] ?? game_icon($g->key) }}</span>
                            <b>{{ $g->name[$english ? 'en' : 'ar'] ?? $g->name['ar'] ?? $g->key }}</b>
                            <small>{{ $g->min_players }}-{{ $g->max_players }} • {{ $g->partnership ? $t('شراكة','Partnership') : $t('فردي','Solo') }}</small>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <div id="themePanel" class="top-panel theme-picker-panel hidden">
            <b>🎨 {{ $t('الثيمات','Themes') }}</b>
            <p class="muted">{{ $t('اختر ثيم الموقع، ويتم تفعيله مباشرة على حسابك.','Choose a site theme; it is applied to your account immediately.') }}</p>
            <div class="theme-grid-v108">
                <button type="button" data-theme-pick="dark" onclick="setSiteTheme('dark');toggleTopPanel('themePanel')">🌑 {{ app()->getLocale()==='ar'?'ليلي':'Midnight' }}</button>
                <button type="button" data-theme-pick="light" onclick="setSiteTheme('light');toggleTopPanel('themePanel')">☀️ {{ app()->getLocale()==='ar'?'عاجي':'Ivory' }}</button>
                <button type="button" data-theme-pick="classic" onclick="setSiteTheme('classic');toggleTopPanel('themePanel')">🪵 {{ app()->getLocale()==='ar'?'مجلس كلاسيكي':'Classic Majlis' }}</button>
                <button type="button" data-theme-pick="green" onclick="setSiteTheme('green');toggleTopPanel('themePanel')">🟢 {{ app()->getLocale()==='ar'?'زمردي':'Emerald' }}</button>
                <button type="button" data-theme-pick="gold" onclick="setSiteTheme('gold');toggleTopPanel('themePanel')">🟡 {{ app()->getLocale()==='ar'?'ذهبي ملكي':'Royal Gold' }}</button>
                <button type="button" data-theme-pick="purple" onclick="setSiteTheme('purple');toggleTopPanel('themePanel')">🟣 {{ app()->getLocale()==='ar'?'مخملي':'Velvet' }}</button>
            </div>
        </div>

        <div class="userbar">
            <button type="button" class="user-chip player-glow {{ $nameFrame }}" onclick="openProfile({{ auth()->id() }})" style="--player-color:{{ $nameColor }}">
                {!! flag_img($currentProfile?->country_code ?? 'PS','flag-img flag-small') !!}
                <img loading="lazy" decoding="async" class="avatar-xs" src="{{ $currentProfile?->avatar ?: '/assets/avatars/default.svg' }}" alt="{{ $t('الصورة الشخصية','Profile picture') }}">
                <span>{{ $currentUser->username }}</span>
            </button>
            <span class="pasha pasha-days-chip-v136"><img loading="lazy" decoding="async" class="pasha-mini-icon-v136" src="/assets/store/basha1.png?v=36-luxury" alt="{{ $t('باشا','Pasha') }}"><span data-i18n="pasha">{{ $t('باشا','Pasha') }}</span>: {{ $currentProfile?->pasha_days ?? 0 }} <span data-i18n="days">{{ $t('يوم','days') }}</span></span>
            <a class="tokens tokens-ledger-link-v136" href="{{ route('tokens') }}" title="{{ $t('سجل التوكنز','Token ledger') }}">🪙 {{ token_display($currentUser) }}</a>
            <span id="siteClock" class="site-clock">--:--</span>
            <button type="button" class="theme-switch-btn" onclick="toggleTopPanel('themePanel')" title="{{ $t('الثيمات','Themes') }}" aria-label="{{ $t('فتح قائمة الثيمات','Open theme menu') }}">🎨</button>
            <button type="button" class="language-switch-btn" aria-controls="languagePanel" onclick="document.getElementById('languagePanel').showModal()" title="{{ $t('اللغات','Languages') }}" aria-label="{{ $t('فتح قائمة اللغات','Open language menu') }}">🌐</button>
            <label class="sound-range-wrap" title="{{ $t('تحكم بالصوت من 0 إلى 100','Volume from 0 to 100') }}"><span>🔊</span><input id="soundVolumeRange" type="range" min="0" max="100" step="1" value="80" aria-label="{{ $t('مستوى الصوت','Volume') }}"></label>
            <div id="clubPanel" class="top-panel hidden"><b>{{ $t('إشعارات المجموعات','Club notifications') }}</b><p>{{ $t('طلبات الانضمام وتحديثات المجموعة تظهر هنا داخل نفس الصفحة.','Join requests and club updates appear here without leaving the page.') }}</p><a href="{{route('clubs')}}">{{ $t('فتح المجموعات','Open clubs') }}</a></div>
            <div id="invitePanel" class="top-panel hidden"><b>{{ $t('دعوات الألعاب','Game invitations') }}</b><p>{{ $t('أي دعوة غرفة من لاعب آخر تظهر هنا بدون مغادرة الصفحة.','Room invitations from other players appear here without leaving the page.') }}</p><a href="{{route('notifications')}}">{{ $t('كل الدعوات','All invitations') }}</a></div>
            <div id="tourPanel" class="top-panel hidden"><b>{{ $t('المنافسات','Competitions') }}</b><p>{{ $t('متابعة المنافسات المفتوحة والمكتملة.','Follow open and completed competitions.') }}</p><a href="{{route('tournaments')}}">{{ $t('فتح المنافسات','Open competitions') }}</a></div>
            <div id="msgPanel" class="top-panel hidden chat-center-panel"><b>{{ $t('مركز الدردشة','Chat center') }}</b><div class="mini-chat-tabs"><button type="button" onclick="setChatMode('room');document.getElementById('chatDock')?.classList.remove('hidden')">{{ $t('دردشة اللعبة','Game chat') }}</button><button type="button" onclick="setChatMode('friends');document.getElementById('chatDock')?.classList.remove('hidden')">{{ $t('الأصدقاء','Friends') }}</button><button type="button" onclick="setChatMode('search');document.getElementById('chatDock')?.classList.remove('hidden')">{{ $t('بحث','Search') }}</button></div><input placeholder="{{ $t('ابحث عن لاعب أو صديق','Search for a player or friend') }}" aria-label="{{ $t('البحث في الدردشة','Search chat') }}" oninput="filterChatList(this.value)"><p>{{ $t('تبويبة دردشة اللعبة مدمجة مع مركز الدردشة على اليسار وتعمل داخل الغرفة نفسها.','Game chat is integrated with the chat center and remains available inside the room.') }}</p><a href="{{route('friends')}}">{{ $t('الأصدقاء','Friends') }}</a></div>
            <div id="notifPanel" class="top-panel hidden notification-drawer notification-drawer-v136">
                <div class="notif-drawer-head-v136"><b>🔔 {{ $t('مركز الإشعارات','Notification center') }}</b><form method="post" action="{{ route('notifications.readAll') }}" data-ajax-soft>@csrf<button type="submit">{{ $t('قراءة الكل','Mark all read') }}</button></form></div>
                <div class="notif-type-list-v136">
                    @php $notifGroups=['room_invite'=>$t('دعوات الألعاب','Game invitations'),'game_invite'=>$t('دعوات الألعاب','Game invitations'),'tournament'=>$t('المسابقات','Competitions'),'club'=>$t('النادي','Club'),'private_message'=>$t('الرسائل','Messages'),'friend_request'=>$t('الأصدقاء','Friends')]; @endphp
                    @forelse($recentNotifs as $n)
                        @php
                            $label=$t('عام','General');
                            foreach($notifGroups as $needle=>$txt){ if(str_contains((string)$n->type,$needle)){ $label=$txt; break; } }
                            $notifTitle=data_get($n->title,$localeCode) ?: data_get($n->title,$fallbackLocale) ?: $n->type;
                            $notifBody=data_get($n->body,$localeCode) ?: data_get($n->body,$fallbackLocale) ?: '';
                        @endphp
                        <article class="drawer-row notif-row-v136 {{ $n->read ? 'is-read' : 'is-unread' }}">
                            <span class="notif-kind-v136">{{ $label }}</span>
                            <b>{{ $notifTitle }}</b>
                            @if($notifBody!=='')<p>{{ $notifBody }}</p>@endif
                            <div class="notif-actions-v136">
                                @if($n->url)<a href="{{ $n->url }}">{{ $t('فتح','Open') }}</a>@endif
                                <form method="post" action="{{ route('notifications.read',$n) }}" data-ajax-soft>@csrf<button type="submit">{{ $t('قراءة','Read') }}</button></form>
                                <form method="post" action="{{ route('notifications.delete',$n) }}" data-ajax-soft data-confirm="{{ $t('حذف هذا الإشعار؟','Delete this notification?') }}">@csrf<button type="submit" class="danger">{{ $t('حذف','Delete') }}</button></form>
                            </div>
                        </article>
                    @empty<p class="muted">{{ $t('لا توجد إشعارات جديدة.','No new notifications.') }}</p>@endforelse
                </div>
            </div>

            <div class="top-icons" aria-label="{{ $t('مركز الإشعارات','Notification center') }}">
                <button type="button" class="notif-live-btn notif-page-go" data-notif-type="club" onclick="toggleTopPanel('notifPanel')" title="{{ $t('إشعارات المجموعات','Club notifications') }}" aria-label="{{ $t('إشعارات المجموعات','Club notifications') }}">🏛️<b class="{{ $clubNotif ? '' : 'hidden' }}">{{ $clubNotif }}</b></button>
                <button type="button" class="notif-live-btn notif-page-go" data-notif-type="game" onclick="toggleTopPanel('notifPanel')" title="{{ $t('دعوات الألعاب','Game invitations') }}" aria-label="{{ $t('دعوات الألعاب','Game invitations') }}">🎮<b class="{{ $gameNotif ? '' : 'hidden' }}">{{ $gameNotif }}</b></button>
                <button type="button" class="notif-live-btn notif-page-go" data-notif-type="competition" onclick="toggleTopPanel('notifPanel')" title="{{ $t('المنافسات','Competitions') }}" aria-label="{{ $t('المنافسات','Competitions') }}">🏆<b class="{{ $tourNotif ? '' : 'hidden' }}">{{ $tourNotif }}</b></button>
                <button type="button" class="notif-live-btn notif-page-go" data-notif-type="message" onclick="setChatMode('friends');reopenChat();" title="{{ $t('الرسائل والأصدقاء','Messages and friends') }}" aria-label="{{ $t('الرسائل والأصدقاء','Messages and friends') }}">💬<b class="{{ $msgNotif ? '' : 'hidden' }}">{{ $msgNotif }}</b></button>
            </div>
            <button type="button" onclick="changeFont(1);window.WarqnaSound?.ui()">A+</button>
            <button type="button" onclick="changeFont(-1);window.WarqnaSound?.ui()">A-</button>
            <button type="button" id="soundToggle" title="{{ $t('تشغيل/إيقاف الصوت','Toggle sound') }}" aria-label="{{ $t('تشغيل/إيقاف الصوت','Toggle sound') }}" onclick="window.WarqnaSound?.toggleMute?.()">🔊</button>
            @if($activeRoom)
                <a class="active-room-chip active-room-right" href="{{ route('rooms.show',$activeRoom->code) }}">🎮 {{ $t('داخل لعبة','In game') }} {{ $activeRoom->code }}</a>
                <form method="post" class="global-leave-game active-room-right" action="{{ route('rooms.leave',$activeRoom->code) }}" data-confirm="{{ $t('هل تريد الخروج من اللعبة؟ تنبيه: إذا خرجت 3 مرات من نفس اللعبة لن تستطيع العودة لها مرة أخرى.','Leave this game? Warning: after leaving the same game 3 times, you cannot return to it.') }}">@csrf<button type="submit">🚪 {{ $t('خروج من اللعبة','Leave game') }}</button></form>
            @endif
            <form method="post" action="{{ route('logout') }}" data-confirm="{{ $t('هل تريد تسجيل الخروج؟','Log out?') }}">@csrf<button type="submit"><span data-i18n="logout">{{ $t('خروج','Log out') }}</span></button></form>
        </div>
    @endauth
    <main class="page">
        @if(session('ok'))<script>window.addEventListener('DOMContentLoaded',()=>showNotice(@json(session('ok'))));</script>@endif
        @if($errors->any())<script>window.addEventListener('DOMContentLoaded',()=>showNotice(@json($errors->first())));</script>@endif
        @yield('content')
<button id="installAppBtn" class="install-app-btn hidden" type="button">📲 {{ $t('تثبيت التطبيق','Install app') }}</button>
<div id="mobileSafeToast" class="mobile-safe-toast hidden"></div>
    </main>
    @auth
        <aside id="chatDock" class="chat-dock chat-expanded">
            <div class="chat-head"><span data-i18n="chat_center">{{ $t('مركز الدردشة','Chat center') }}</span> <span><button type="button" onclick="toggleChat()" aria-label="{{ $t('طي الدردشة','Collapse chat') }}">—</button><button type="button" onclick="minimizeChat()" aria-label="{{ $t('تصغير الدردشة','Minimize chat') }}">▾</button><button type="button" onclick="maximizeChat()" aria-label="{{ $t('تكبير الدردشة','Maximize chat') }}">□</button><button type="button" onclick="closeChat()" aria-label="{{ $t('إغلاق الدردشة','Close chat') }}">×</button></span></div>
            <div class="chat-tabs">
                <button type="button" data-chat-tab="room" onclick="setChatMode('room')"><span data-i18n="game_chat">{{ $t('دردشة اللعبة','Game chat') }}</span></button>
                <button type="button" data-chat-tab="friends" onclick="setChatMode('friends')"><span data-i18n="friends">{{ $t('الأصدقاء','Friends') }}</span></button>
                <button type="button" data-chat-tab="search" onclick="setChatMode('search')"><span data-i18n="search">{{ $t('بحث','Search') }}</span></button>
            </div>
            <input id="chatSearch" class="chat-search" placeholder="{{ $t('ابحث باسم لاعب أو صديق','Search by player or friend name') }}" aria-label="{{ $t('البحث في الدردشة','Search chat') }}" oninput="chatSearchChanged(this.value)">
            <div class="emoji-palette" id="emojiPalette"></div>
            @include('partials.chat-expressions')
            <div class="chat-body" id="chatBody"><p class="muted">{{ $t('اختر دردشة اللعبة أو صديقًا للبدء.','Choose game chat or a friend to begin.') }}</p></div>
            <form class="chat-send" onsubmit="sendChat(event)"><input id="chatInput" placeholder="{{ $t('اكتب رسالة واضغط Enter','Type a message and press Enter') }}" aria-label="{{ $t('نص الرسالة','Message text') }}"><button type="submit"><span data-i18n="send">{{ $t('إرسال','Send') }}</span></button></form>
        </aside>
        <script>window.WARQNA_EMOJIS=@json($emojiList); window.CHAT_HAS_ROOM=@json(request()->routeIs('room.show')); window.CHAT_ROOM_LABEL=@json($activeRoom?->code ?? null);</script>
        <button id="chatReopen" class="chat-reopen hidden" type="button" onclick="reopenChat()">💬</button>
        <div id="profileModal" class="profile-modal hidden"></div>
    @endauth
<script>
if('serviceWorker' in navigator){window.addEventListener('load',()=>navigator.serviceWorker.register('/sw.js').catch(()=>{}));}
</script>
@auth
<style>
#languagePanel[open]{display:grid;gap:1rem;text-align:start;border:1px solid #597fa8;border-radius:18px;padding:1.3rem;width:min(23rem,88vw);background:#102e50;color:#fff;box-sizing:border-box}
#languagePanel::backdrop{background:rgba(0,12,36,.7)}
#languagePanel button{border:1px solid #74a1cd;padding:.7rem 1rem;background:#164478;color:#fff;cursor:pointer;border-radius:10px}
#languagePanel button[aria-pressed=true]{background:#efd596;color:#102e50}
</style>
<dialog id="languagePanel" aria-labelledby="siteLanguageTitle">
    <strong id="siteLanguageTitle">{{ $t('اختر لغة الموقع','Choose a language') }}</strong>
    <button type="button" lang="ar" data-lang-pick="ar" aria-pressed="{{ app()->isLocale('ar') ? 'true' : 'false' }}" onclick="chooseSiteLanguage('ar')">العربية</button>
    <button type="button" lang="en" data-lang-pick="en" aria-pressed="{{ app()->isLocale('en') ? 'true' : 'false' }}" onclick="chooseSiteLanguage('en')">English</button>
    <form method="dialog"><button>{{ $t('إغلاق','Close') }}</button></form>
</dialog>
@endauth
<script>
async function chooseSiteLanguage(lang) {
    document.getElementById('languagePanel').close();
    @if(request()->routeIs('admin.content','admin.commerce.offers','store','games','games.library.pro','game.rules','tournaments','clubs'))
    const response = await fetch(window.PREF_URL, {
        method: 'POST',
        headers: {'Content-Type':'application/json', 'Accept':'application/json', 'X-CSRF-TOKEN':window.CSRF},
        body: JSON.stringify({lang})
    }).catch(() => null);
    if (response?.ok) {
        window.location.reload();
        return;
    }
    @endif
    window.setWarqnaLang(lang);
}
</script>
</body>
</html>
