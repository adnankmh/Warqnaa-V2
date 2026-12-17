<?php

namespace App\Http\Controllers;

use App\Models\{AdminDesignerEntity,ChallengeDefinition,Club,CompetitionTicket,DailyRewardClaim,Game,InventoryItem,Profile,RewardedAdClaim,Room,StoreItem,Tournament,User,Wallet};
use App\Services\Wallet\WalletService;
use App\Services\Platform\ProductionConfigService;
use App\Services\Account\AccountCancellationService;
use App\Services\Admin\PrimaryAdminStateService;
use App\Services\WarqnaPro\StoreCatalogService;
use App\Services\Commerce\StoreOfferPricingService;
use App\Services\Games\GameCatalog;
use App\Services\WarqnaPro\AssetDeliveryService;
use App\Support\AuthenticatedActor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Hash};

class MobileApiController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|min:3|max:30|alpha_dash|unique:users,username',
            'email' => 'required|email|max:190|unique:users,email',
            'password' => 'required|string|min:8|max:120|confirmed',
            'country_code' => 'nullable|string|size:2|not_in:IL,il',
        ]);

        $user = User::create([
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'last_seen_at' => now(),
        ]);
        Profile::create([
            'user_id' => $user->id,
            'display_name' => $user->username,
            'country_code' => safe_country_code($data['country_code'] ?? 'PS'),
            'country_name' => country_name($data['country_code'] ?? 'PS'),
        ]);
        Wallet::create(['user_id' => $user->id, 'tokens' => 50, 'gems' => 0]);
        $token = $user->createToken('mobile', ['*'], now()->addDays(30))->plainTextToken;

        return response()->json([
            'ok' => true,
            'message' => 'تم إنشاء الحساب بنجاح',
            'token' => $token,
            'user' => $this->selfProfile($user->fresh('profile')),
            'wallet' => $this->walletPayload($user),
        ], 201);
    }

    public function login(Request $request, AccountCancellationService $cancellation)
    {
        $data = $request->validate(['login' => 'required|string|max:190', 'password' => 'required|string|max:120']);
        $field = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        if (!Auth::attempt([$field => $data['login'], 'password' => $data['password']])) {
            return response()->json(['ok' => false, 'message' => 'بيانات الدخول غير صحيحة'], 422);
        }
        $user = $this->ensurePrimaryAdmin($request->user());
        if ($user->is_banned) return response()->json(['ok' => false, 'message' => 'الحساب موقوف'], 403);
        $reactivated = $cancellation->reactivate($user);
        $user->tokens()->where('name', 'mobile')->delete();
        $user->update([
            'last_seen_at' => now(),
            'last_login_ip' => $request->ip(),
            'last_login_user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ]);
        $streakReward = $this->applyLoginStreak($user);
        return response()->json([
            'ok' => true,
            'token' => $user->createToken('mobile', ['*'], now()->addDays(30))->plainTextToken,
            'user' => $this->selfProfile($user->load('profile')),
            'wallet' => $this->walletPayload($user),
            'streak_reward' => $streakReward,
            'account_reactivated' => $reactivated,
            'reactivation_message' => $reactivated ? 'تمت استعادة الحساب لأنك سجلت الدخول خلال مهلة 30 يوماً.' : null,
        ]);
    }

    public function bootstrap(Request $request, ProductionConfigService $productionConfig, StoreCatalogService $catalog, AssetDeliveryService $assetDelivery, StoreOfferPricingService $pricing)
    {
        $catalog->sync();
        $user = $this->ensurePrimaryAdmin(AuthenticatedActor::resolve($request));
        $user->update(['last_seen_at'=>now()]);
        $user->load('profile', 'wallet');
        $storeItems = StoreItem::where('active', true)->orderBy('category')->orderBy('price')->get();
        $quotes = $pricing->quotesFor($storeItems);
        // The customer bootstrap surfaces the same discounted amount that
        // the server purchase endpoint will charge after confirmation.
        $storeItems->each(function (StoreItem $item) use ($quotes): void {
            $quote = $quotes[$item->id] ?? null;
            if ($quote === null) return;
            $item->setAttribute('original_price', $quote['original_price']);
            $item->setAttribute('price', $quote['price']);
            $item->setAttribute('discount_percent', $quote['discount_percent']);
            $item->setAttribute('savings', $quote['savings']);
            $item->setAttribute('offer_title', $quote['offer_title']);
            $item->setAttribute('offer_key', $quote['offer_key']);
            $item->setAttribute('offer_ends_at', $quote['offer_ends_at']);
            $item->setAttribute('offer_cadence', $quote['offer_cadence']);
        });
        return response()->json([
            'ok' => true,
            'user' => $this->selfProfile($user),
            'wallet' => $this->walletPayload($user),
            'games' => Game::where('active', true)->whereIn('key', GameCatalog::customerKeys())->orderBy('id')->get(),
            'store' => $storeItems,
            // Bootstrap is a lobby summary, never a game-state transport. The
            // session endpoint supplies the server-filtered hand for each seat.
            'rooms' => Room::query()->with('game')
                ->where(function ($query) use ($user) {
                    $query->where('visibility', 'public')
                        ->orWhere('owner_id', $user->id)
                        ->orWhereHas('players', fn ($players) => $players->where('user_id', $user->id));
                })
                ->latest()->limit(30)->get([
                    'id', 'code', 'game_id', 'owner_id', 'visibility', 'status',
                    'min_level', 'max_players', 'target_score', 'created_at', 'updated_at',
                ]),
            'tournaments' => Tournament::query()->with('game')->latest()->limit(20)->get(),
            'clubs' => Club::query()->latest()->limit(20)->get(),
            'competition_tickets' => CompetitionTicket::where('user_id', $user->id)->pluck('quantity', 'denomination')->map(fn($value)=>(int)$value)->all(),
            'daily_pack' => $this->dailyPackPayload($user->id),
            'inventory' => $user->inventoryItems()->with('storeItem')->latest()->get(),
            'challenges' => ChallengeDefinition::where('active', true)->orderBy('sort_order')->get(),
            'designer_config' => AdminDesignerEntity::where('active', true)->orderBy('entity_type')->orderBy('sort_order')->get()->groupBy('entity_type'),
            'champion_rank_points' => (int)($user->profile?->champion_rank_points ?? 0),
            'online_only' => false,
            'features' => [
                'themes' => true,
                'languages' => ['ar', 'en'],
                'future_languages' => ['de', 'tr', 'fr', 'es'],
                'chat' => true,
                'quick_reactions' => true,
                'rewards' => true,
                'vip' => true,
                'friends' => true,
                'token_transfer_fee_percent' => 10,
                'gameplay_token_cost' => 0,
                'online_only' => false,
                'offline_login' => true,
                'offline_gameplay' => true,
                'server_sync_when_online' => true,
                'rewarded_ads' => false, // Disabled until signed network SSV is implemented.
                'competition_tickets' => true,
                'daily_packs' => true,
                'universal_designer' => true,
            ],
            'asset_delivery' => $assetDelivery->summary(),
            'production' => $productionConfig->publicConfig(strtolower((string) $request->header('X-Warqna-Platform', 'web'))),
        ]);
    }

    public function profile(Request $request)
    {
        $user = $this->ensurePrimaryAdmin($request->user());
        $user->load('profile', 'wallet');
        return response()->json(['ok' => true, 'user' => $this->selfProfile($user), 'wallet' => $this->walletPayload($user)]);
    }

    public function updateProfile(Request $request)
    {
        $data = $request->validate([
            'display_name' => 'nullable|string|min:2|max:80',
            'country_code' => 'nullable|string|size:2|not_in:IL,il',
            'locale' => 'nullable|in:ar,en',
            'theme' => 'nullable|string|max:40',
            'sound_enabled' => 'nullable|boolean',
            'avatar' => 'nullable|string|max:32',
            'avatar_data' => 'nullable|string|max:1500000',
            'active_cover' => 'nullable|string|max:120',
            'bot_difficulty' => 'nullable|in:easy,normal,pro,master',
            'ui_preferences' => 'nullable|array',
            'pasha_style' => 'nullable|in:yellow,red,blue,green,purple,bronze,gold,orange,pink,silver,platinum,navy,black,white',
        ]);
        $profile = $request->user()->profile()->firstOrCreate([
            'user_id' => $request->user()->id,
        ], [
            'display_name' => $request->user()->username,
            'country_code' => 'PS',
            'country_name' => 'Palestine',
        ]);
        if (isset($data['display_name'])) $profile->display_name = $data['display_name'];
        if (isset($data['country_code'])) {
            $profile->country_code = safe_country_code($data['country_code']);
            $profile->country_name = country_name($data['country_code']);
        }
        if (isset($data['locale'])) $profile->locale = $data['locale'];
        if (isset($data['theme'])) $profile->active_site_theme = $data['theme'];
        if (isset($data['sound_enabled'])) $profile->sound_enabled = $data['sound_enabled'];
        if (array_key_exists('avatar',$data)) $profile->avatar = $data['avatar'];
        if (array_key_exists('avatar_data',$data)) $profile->avatar_data = $data['avatar_data'];
        if (isset($data['active_cover'])) $profile->active_profile_cover = $data['active_cover'];
        if (isset($data['bot_difficulty'])) $profile->bot_difficulty = $data['bot_difficulty'];
        if (array_key_exists('ui_preferences',$data)) $profile->ui_preferences = $data['ui_preferences'];
        if (isset($data['pasha_style'])) $profile->pasha_style = $data['pasha_style'];
        $profile->save();

        return response()->json(['ok' => true, 'message' => 'تم تحديث الملف الشخصي', 'user' => $this->selfProfile($request->user()->fresh('profile'))]);
    }

    public function wallet(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'ok' => true,
            'wallet' => $this->walletPayload($user),
            'transactions' => $user->walletTransactions()->latest()->limit(100)->get()->map(fn ($tx) => [
                'id' => $tx->id,
                'type' => $tx->type,
                'amount' => (string) $tx->amount,
                'fee' => (string) $tx->fee,
                'meta' => $tx->meta,
                'created_at' => $tx->created_at?->toIso8601String(),
            ]),
            'inventory' => $user->inventoryItems()->with('storeItem')->latest()->get(),
        ]);
    }

    public function purchase(Request $request, WalletService $wallet, StoreCatalogService $catalog, StoreOfferPricingService $pricing)
    {
        $data = $request->validate(['key' => 'required|string|max:120', 'confirmed' => 'required|accepted', 'expected_price'=>'sometimes|integer|min:0']);
        $user = $request->user();
        $catalog->sync();
        $item = StoreItem::where('key', $data['key'])->where('active', true)->first();
        if (!$item) return response()->json(['ok'=>false,'message'=>'هذا العنصر غير متاح حالياً أو لم تتم مزامنته مع المتجر.'], 404);
        $quote = $pricing->quote($item);
        if (isset($data['expected_price']) && (int)$data['expected_price'] !== (int)$quote['price'])
            return response()->json(['ok'=>false,'message'=>'تغير سعر المنتج. حدّث المتجر ثم أكّد السعر من جديد.','pricing'=>$quote], 409);
        if ($item->category === 'competition_ticket') {
            $denomination = (int) data_get($item->payload, 'denomination', 0);
            abort_if($denomination <= 0, 422, 'فئة التذكرة غير صحيحة.');
            try {
                DB::transaction(function () use ($user, $item, $wallet, $denomination, $quote, $pricing) {
                    // Consistent lock order: player, product, wallet, ticket.
                    User::query()->lockForUpdate()->findOrFail($user->id);
                    $lockedItem = StoreItem::query()->lockForUpdate()->findOrFail($item->id);
                    $liveQuote = $pricing->quote($lockedItem);
                    if (!$lockedItem->active || $liveQuote !== $quote
                        || $lockedItem->category !== 'competition_ticket'
                        || (int) data_get($lockedItem->payload, 'denomination', 0) !== $denomination)
                        throw new \DomainException('price_changed');
                    $wallet->debit($user, (int)$quote['price'], 'competition_ticket_purchase', [
                        'store_item_id'=>$item->id,'key'=>$item->key,'denomination'=>$denomination,
                        'original_price'=>$quote['original_price'],'discount_percent'=>$quote['discount_percent'],'offer_key'=>$quote['offer_key'],
                    ]);
                    $ticket = CompetitionTicket::firstOrCreate(
                        ['user_id'=>$user->id,'denomination'=>$denomination],
                        ['quantity'=>0,'total_used'=>0]
                    );
                    $ticket->increment('quantity');
                    $wallet->creditPrimaryAdminRevenue($user, (int)$quote['price'], 'store_revenue', ['store_item_id'=>$item->id,'key'=>$item->key]);
                });
            } catch (\DomainException $e) {
                return response()->json(['ok'=>false,'message'=>'تغير سعر المنتج أو توقف عرضه. حدّث المتجر وأكّد السعر مجدداً.'],409);
            } catch (\RuntimeException) {
                return response()->json(['ok'=>false,'message'=>'رصيد التوكنز غير كافٍ'], 422);
            }
            return response()->json([
                'ok'=>true,'message'=>'تم شراء تذكرة المنافسة','wallet'=>$this->walletPayload($user->fresh()),
                'tickets'=>CompetitionTicket::where('user_id',$user->id)->pluck('quantity','denomination')->map(fn($value)=>(int)$value)->all(),
                'pricing'=>$quote,
            ]);
        }
        $renewable = (bool) $item->duration_days || in_array($item->category, ['pasha','xp_booster'], true);
        try {
            $inventory = DB::transaction(function () use ($user, $item, $wallet, $renewable, $quote, $pricing) {
                // Serialize purchases for this player before checking permanent ownership.
                User::query()->lockForUpdate()->findOrFail($user->id);
                $lockedItem = StoreItem::query()->lockForUpdate()->findOrFail($item->id);
                $existingInventory = $user->inventoryItems()
                    ->where('store_item_id', $lockedItem->id)
                    ->lockForUpdate()->latest('id')->first();
                // Source-of-truth product terms must remain identical from quote to charge.
                // Price-only checks miss changes to category, duration, or entitlements.
                if ($lockedItem->category !== $item->category
                    || $lockedItem->key !== $item->key
                    || (int) $lockedItem->duration_days !== (int) $item->duration_days
                    || $lockedItem->payload !== $item->payload) {
                    throw new \DomainException('price_changed');
                }
                if ($existingInventory && !$renewable) throw new \DomainException('already_owned');
                $liveQuote = $pricing->quote($lockedItem);
                if (!$lockedItem->active || $liveQuote !== $quote)
                    throw new \DomainException('price_changed');
                $wallet->debit($user, (int) $quote['price'], 'store_purchase', [
                    'store_item_id' => $item->id,
                    'key' => $item->key,
                    'category' => $item->category,
                    'original_price'=>$quote['original_price'],
                    'discount_percent'=>$quote['discount_percent'],
                    'offer_key'=>$quote['offer_key'],
                ]);

                $wallet->creditPrimaryAdminRevenue($user, (int)$quote['price'], 'store_revenue', [
                    'store_item_id' => $item->id,
                    'key' => $item->key,
                ]);

                // Only one cosmetic from the same category remains active.
                if (in_array($item->category, ['name_color','text_color','profile_color','badge','table','pasha_style','card_back','name_frame','profile_frame','effect','emoji_pack','profile_cover'], true)) {
                    $user->inventoryItems()
                        ->whereHas('storeItem', fn ($query) => $query->where('category', $item->category))
                        ->update(['active' => false]);
                }

                $isBooster = $item->category === 'xp_booster';
                // Each purchased booster has its own independent redemption window.
                $baseExpiry = !$isBooster && $existingInventory?->expires_at && $existingInventory->expires_at->isFuture()
                    ? $existingInventory->expires_at->copy()
                    : now();
                $expiresAt = $item->duration_days ? $baseExpiry->addDays((int) $item->duration_days) : null;
                // Every paid XP booster purchase creates a separate unspent entitlement.
                // Reusing the last row would silently erase a previously purchased activation.
                // Never overwrite an expired entitlement: keep its original ledger trail.
                // Only a still-valid paid term can be extended in place.
                $canExtend = $existingInventory && $existingInventory->expires_at
                    && $existingInventory->expires_at->isFuture();
                if ($renewable && !$isBooster && $canExtend) {
                    $existingInventory->update([
                        'active'=>!$isBooster,
                        'activated_at'=>$isBooster ? null : now(),
                        'expires_at'=>$expiresAt,
                    ]);
                    $inventory = $existingInventory->fresh();
                } else {
                    $inventory = $user->inventoryItems()->create([
                        'store_item_id' => $item->id,
                        'active' => !$isBooster,
                        'activated_at' => $isBooster ? null : now(),
                        'expires_at' => $expiresAt,
                    ]);
                }

                // V183 boosters remain in inventory until the player explicitly activates them.
                if (!$isBooster) $this->activateStoreItem($user, $item, $expiresAt);
                return $inventory;
            });
        } catch (\DomainException $e) {
            $message = $e->getMessage() === 'already_owned'
                ? 'العنصر مملوك مسبقاً ويمكن تفعيله من المقتنيات.'
                : 'تغير سعر المنتج أو توقف عرضه. حدّث المتجر وأكّد السعر مجدداً.';
            return response()->json(['ok'=>false,'message'=>$message],409);
        } catch (\RuntimeException) {
            return response()->json(['ok' => false, 'message' => 'رصيد التوكنز غير كافٍ'], 422);
        }

        return response()->json([
            'ok' => true,
            'message' => $item->category === 'xp_booster' ? 'تمت إضافة المسرّع إلى المخزون. فعّله خلال مدة الصلاحية.' : 'تم الشراء والتفعيل بنجاح',
            'wallet' => $this->walletPayload($user->fresh()),
            'profile' => $user->profile?->fresh(),
            'inventory_item' => $inventory->load('storeItem'),
            'pricing'=>$quote,
        ]);
    }

    public function notifications(Request $request)
    {
        return response()->json(['ok' => true, 'notifications' => $request->user()->notifications()->latest()->limit(100)->get()]);
    }

    public function markNotification(Request $request, int $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->update(['read' => true]);
        return response()->json(['ok' => true, 'notification' => $notification]);
    }

    public function deleteNotification(Request $request, int $id)
    {
        $request->user()->notifications()->findOrFail($id)->delete();
        return response()->json(['ok' => true]);
    }

    public function claimDaily(Request $request, WalletService $wallet)
    {
        $user = $request->user();
        // R36: unique(user_id, claim_date) plus an authoritative user-row lock
        // ensures even simultaneous API calls can never mint the daily reward twice.
        $result = DB::transaction(function () use ($user, $wallet) {
            $player = User::query()->lockForUpdate()->findOrFail($user->id);
            $today = now()->toDateString();
            if (DailyRewardClaim::where('user_id', $player->id)
                ->whereDate('claim_date', $today)->exists()) return null;

            $coins = 100;
            $xp = 20;
            // Claim row precedes the reward; an outer rollback undoes every grant.
            DailyRewardClaim::create([
                'user_id' => $player->id,
                'claim_date' => $today,
                'streak' => 1,
                'coins' => $coins,
                'payload' => ['xp' => $xp, 'source' => 'verified_daily_claim'],
            ]);
            $wallet->credit($player, $coins, 'daily_reward', [
                'claim_date' => $today,
                'idempotency_key' => 'daily:'.$today.':player:'.$player->id,
            ]);
            $profile = $player->profile()->lockForUpdate()->first();
            if ($profile) {
                $profile->increment('xp', $xp);
                $profile->update(['last_daily_reward_at' => now()]);
            }
            return ['coins' => $coins, 'xp' => $xp];
        });

        if ($result === null) {
            return response()->json(['ok' => false, 'message' => 'تم استلام مكافأة اليوم مسبقاً'], 409);
        }
        return response()->json([
            'ok' => true,
            'message' => 'تم استلام المكافأة اليومية',
            'coins' => $result['coins'],
            'xp' => $result['xp'],
            'wallet' => $this->walletPayload($user->fresh()),
            'profile' => $user->profile?->fresh(),
        ]);
    }

    /**
     * Rewarded-ad grants are intentionally unavailable until we integrate and
     * verify the ad network's signed server-to-server callback. A client-supplied
     * verification_id or network name is NOT evidence of a completed ad.
     *
     * Enabling a feature flag cannot override this integrity requirement.
     * Do not credit the wallet, XP, tickets, or inventory from this endpoint.
     */
    public function claimRewardedAd(Request $request, WalletService $wallet, ProductionConfigService $productionConfig)
    {
        return response()->json([
            'ok' => false,
            'message' => 'Rewarded ads are unavailable until provider verification is configured.',
        ], 503);
    }

    public function deleteAccount(Request $request, AccountCancellationService $cancellation)
    {
        $user = $request->user();
        abort_if($user->is_admin, 403, 'لا يمكن إلغاء حساب المدير الرئيسي.');

        $data = $request->validate([
            'password' => 'required|string|max:120',
            'confirmation' => 'sometimes|accepted',
            'reason' => 'nullable|string|max:500',
        ]);
        abort_unless(Hash::check($data['password'], $user->password), 422, 'كلمة المرور غير صحيحة.');
        $deletion = $cancellation->request($user, $data['reason'] ?? null);

        return response()->json([
            'ok' => true,
            'account_cancelled' => true,
            'grace_days' => $cancellation->graceDays(),
            'scheduled_for' => $deletion->scheduled_for?->toIso8601String(),
            'message' => 'تم إلغاء الحساب. سيُحذف نهائياً فقط إذا لم تسجل الدخول خلال 30 يوماً.',
        ]);
    }

    private function applyLoginStreak(User $user): array
    {
        $profile = $user->profile()->firstOrCreate(['user_id'=>$user->id],[
            'display_name'=>$user->username,'country_code'=>'PS','country_name'=>'Palestine'
        ]);
        $today = now()->startOfDay();
        $last = $profile->last_login_reward_at ? $profile->last_login_reward_at->copy()->startOfDay() : null;
        if ($last && $last->equalTo($today)) return ['streak'=>(int)$profile->login_streak,'pasha_awarded'=>0];
        $streak = $last && $last->equalTo($today->copy()->subDay()) ? ((int)$profile->login_streak + 1) : 1;
        $award = $streak % 3 === 0 ? 1 : 0;
        $profile->login_streak = $streak;
        $profile->last_login_reward_at = now();
        if ($award) $profile->pasha_days = (int)$profile->pasha_days + 1;
        $profile->save();
        return ['streak'=>$streak,'pasha_awarded'=>$award];
    }

    public function logout(Request $request)
    {
        $request->user()?->currentAccessToken()?->delete();
        return response()->json(['ok' => true]);
    }

    public function activateStoreInventoryV183(Request $request, WalletService $wallet)
    {
        $data = $request->validate(['key' => 'required|string|max:120']);
        $user = $request->user();

        $result = DB::transaction(function () use ($user, $data, $wallet) {
            // The user row serializes same-account mobile and web entitlement changes.
            User::query()->lockForUpdate()->findOrFail($user->id);
            $owned = $user->inventoryItems()
                ->whereHas('storeItem', fn ($query) => $query
                    ->where('key', $data['key'])->where('category', 'xp_booster'));

            // A purchased entitlement remains usable after its catalog SKU is delisted.
            // The primary admin's 100+ evergreen units can be activated repeatedly;
            // normal players still consume each paid XP booster exactly once.
            $primary = $user->isPrimaryAdmin();
            $available = clone $owned;
            if ($primary) $available->where('quantity', '>', 0);
            else $available->whereNull('activated_at');
            $inventory = $available
                ->where(function ($query) {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })->with('storeItem')->lockForUpdate()->latest('id')->first();
            if (!$inventory) {
                $unused = (clone $owned)->whereNull('activated_at')->exists();
                return ['status' => $unused ? 410 : ((clone $owned)->exists() ? 409 : 404)];
            }

            $payload = $inventory->storeItem->payload ?: [];
            $hours = max(1, min(168, (int) ($payload['activate_hours'] ?? 24)));
            $expiry = now()->addHours($hours);

            $user->inventoryItems()->where('id', '!=', $inventory->id)
                ->whereHas('storeItem', fn ($query) => $query->where('category', 'xp_booster'))
                ->update(['active' => false]);
            $inventory->update([
                'active' => true,
                'activated_at' => now(),
                // Primary-admin stock is permanently owned even while its
                // configured XP multiplier still runs for the chosen hours.
                'expires_at' => $primary ? null : $expiry,
            ]);
            $profile = $user->profile()->lockForUpdate()->firstOrCreate(
                ['user_id' => $user->id],
                ['display_name' => $user->username, 'country_code' => 'PS', 'country_name' => 'Palestine']
            );
            $profile->xp_boost_multiplier = max(1.0, (float) ($payload['multiplier'] ?? 1.25));
            $profile->xp_boost_expires_at = $expiry;
            $profile->save();

            // Ownership and usage are separate facts. Keep the evergreen admin
            // row untouched while recording every activation as an immutable
            // zero-value ledger event. Ordinary paid boosts use the same trail.
            $wallet->debit($user, 0, 'xp_booster_activation', [
                'inventory_item_id' => $inventory->id,
                'store_item_id' => $inventory->store_item_id,
                'key' => $inventory->storeItem->key,
                'channel' => 'mobile',
                'effect_expires_at' => $expiry->toIso8601String(),
            ]);

            return ['status' => 200, 'hours' => $hours, 'inventory_id' => $inventory->id];
        });

        if ($result['status'] !== 200) {
            $message = match ($result['status']) {
                409 => 'تم استخدام هذا المسرّع مسبقاً. اشترِ مسرّعاً جديداً لإعادة التفعيل.',
                410 => 'انتهت صلاحية المسرّع قبل التفعيل.',
                default => 'المسرّع غير موجود في مخزونك.',
            };
            return response()->json(['ok' => false, 'message' => $message], $result['status']);
        }

        return response()->json([
            'ok' => true, 'message' => 'تم تفعيل المسرّع لمدة '.$result['hours'].' ساعة.',
            'profile' => $user->profile?->fresh(),
            'inventory_item' => $user->inventoryItems()
                ->with('storeItem')->findOrFail($result['inventory_id']),
        ]);
    }

    private function activateStoreItem(User $user, StoreItem $item, ?\DateTimeInterface $paidExpiry = null): void
    {
        $profile = $user->profile()->firstOrCreate(
            ['user_id' => $user->id],
            ['display_name' => $user->username, 'country_code' => 'PS', 'country_name' => 'Palestine']
        );
        $payload = $item->payload ?: [];
        if ($user->isPrimaryAdmin() && in_array($item->category, [
            'name_color', 'name_frame', 'text_color', 'profile_color',
        ], true)) {
            // Catalog ownership has no expiry. A selected color is guaranteed
            // an independent one-year appearance term.
            $paidExpiry = now()->addDays(\App\Services\Admin\PrimaryAdminStateService::COLOR_VALIDITY_DAYS);
        }

        switch ($item->category) {
            case 'pasha':
                $profile->increment('pasha_days', (int) ($item->duration_days ?: ($payload['days'] ?? 30)));
                return;
            case 'pasha_style':
                // Server-authored store payloads and the profile API now agree on
                // the selected fez style. Legacy items without a style stay red.
                $profile->pasha_style = (string) ($payload['style'] ?? 'red');
                break;
            case 'name_color':
                if (isset($payload['color'])) $profile->name_color = (string) $payload['color'];
                $profile->name_color_expires_at = $paidExpiry ?? ($item->duration_days ? now()->addDays((int)$item->duration_days) : null);
                $profile->active_name_frame = $payload['frame'] ?? $payload['glow'] ?? $profile->active_name_frame;
                break;
            case 'text_color':
                if (isset($payload['color'])) {
                    $profile->text_color = (string) $payload['color'];
                    $profile->chat_color = (string) $payload['color'];
                }
                $profile->chat_color_expires_at = $paidExpiry;
                break;
            case 'profile_color':
                $gradient = (array) ($payload['gradient'] ?? []);
                $profile->active_profile_color = count($gradient) >= 2 ? implode('|', array_slice($gradient, 0, 2)) : (string) ($payload['color'] ?? $item->key);
                // NULL means a permanent cosmetic, never invent a 30-day timeout.
                $profile->profile_color_expires_at = $paidExpiry;
                break;
            case 'badge':
                $profile->badge = $payload['badge'] ?? $item->key;
                break;
            case 'table':
                $profile->active_table_skin = $payload['table'] ?? $item->key;
                break;
            case 'card_back':
                $profile->active_card_back = $payload['card_back'] ?? $item->key;
                break;
            case 'name_frame':
                $profile->active_name_frame = $payload['frame'] ?? $item->key;
                if (isset($payload['color'])) $profile->name_color = (string) $payload['color'];
                $profile->name_color_expires_at = $paidExpiry ?? ($item->duration_days ? now()->addDays((int)$item->duration_days) : null);
                break;
            case 'xp_booster':
                $profile->xp_boost_multiplier = (float) ($payload['multiplier'] ?? 1.25);
                $profile->xp_boost_expires_at = now()->addHours((int)($payload['activate_hours'] ?? 24));
                break;
            case 'effect':
                if (isset($payload['theme'])) $profile->active_site_theme = (string) $payload['theme'];
                else $profile->active_effect = $payload['effect'] ?? $item->key;
                break;
            case 'profile_cover':
                $profile->active_profile_cover = $payload['cover'] ?? $item->key;
                break;
        }
        $profile->save();
    }

    /** @return array<string,mixed> */
    private function dailyPackPayload(int $userId): array
    {
        $status = app(\App\Services\WarqnaPro\DailyPackService::class)->status($userId);
        // The bootstrap contract uses a calendar date for existing mobile clients.
        $status['last_opened'] = $status['last_opened_date'];
        return $status;
    }

    /** @return array<string,mixed> */
    private function walletPayload(User $user): array
    {
        $wallet = $user->wallet()->firstOrCreate(['user_id' => $user->id], ['tokens' => 50, 'gems' => 0]);
        $displayTokens = $user->displayTokenBalance();
        return [
            'id' => $wallet->id,
            'tokens' => $displayTokens,
            'tokens_formatted' => format_token_balance($displayTokens),
            'gems' => (string) $wallet->gems,
        ];
    }

    /** Email is returned only on authenticated self endpoints, never in public profiles. */
    private function selfProfile(User $user): array
    {
        $boostExpiry=$user->profile?->xp_boost_expires_at;
        $boostActive=!$boostExpiry || $boostExpiry->gte(now());
        return $user->publicProfile() + [
            'email' => (string)$user->email,
            'xp_boost_multiplier'=>$boostActive ? max(1.0,(float)($user->profile?->xp_boost_multiplier ?? 1)) : 1.0,
            'xp_boost_expires_at'=>$boostExpiry?->toIso8601String(),
            'admin_permissions' => $user->isPrimaryAdmin()
                ? PrimaryAdminStateService::FULL_PERMISSIONS
                : (array)($user->admin_permissions ?? []),
        ];
    }

    /** Keep the durable primary-admin role authoritative on every self endpoint. */
    private function ensurePrimaryAdmin(User $user): User
    {
        return app(PrimaryAdminStateService::class)->enforce($user);
    }

}
