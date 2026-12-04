<?php

namespace App\Services\WarqnaPro;

use App\Models\{CompetitionTicket,DailyPackClaim,InventoryItem,StoreItem,User};
use App\Services\Wallet\WalletService;
use Illuminate\Support\Facades\DB;

class DailyPackService
{
    public const CLAIM_COOLDOWN_HOURS = 12;

    public function __construct(private readonly WalletService $wallet) {}

    public function status(int $userId, bool $includeHistory = false): array
    {
        $claims = DailyPackClaim::where('user_id', $userId)
            ->orderByDesc('claim_date')->orderByDesc('id')->limit($includeHistory ? 8 : 1)->get();
        $last = $claims->first();
        $next = $this->nextOpening($last);
        $status = [
            'available' => !$next || now()->greaterThanOrEqualTo($next),
            'last_opened' => $last?->created_at?->toIso8601String(),
            'last_opened_date' => $last?->claim_date?->toDateString(),
            'last_reward' => data_get($last?->payload, 'label_ar'),
            'last_rarity' => data_get($last?->payload, 'rarity'),
            'next_available_at' => $next?->toIso8601String(),
            'cooldown_hours' => self::CLAIM_COOLDOWN_HOURS,
        ];
        if ($includeHistory) {
            $status['history'] = $claims->map(fn (DailyPackClaim $claim) => [
                'id' => $claim->id,
                'type' => $claim->reward_type,
                'label_ar' => data_get($claim->payload, 'label_ar') ?: 'جائزة الحزمة',
                'label_en' => data_get($claim->payload, 'label_en') ?: $this->englishLabel($claim),
                'icon' => data_get($claim->payload, 'icon') ?: '🎁',
                'opened_at' => $claim->created_at?->toIso8601String(),
                'expires_at' => $claim->expires_at?->toIso8601String(),
            ])->all();
        }
        return $status;
    }

    private function englishLabel(DailyPackClaim $claim): string
    {
        return match ($claim->reward_type) {
            'tokens' => number_format((int)$claim->reward_key).' tokens',
            'ticket' => 'Tournament ticket · '.number_format((int)$claim->reward_key),
            'player_color', 'name_color' => 'Player name color',
            'chat_color' => 'Chat text color',
            'xp_booster' => 'XP ×'.$claim->reward_key,
            'table' => 'Table skin',
            default => 'Pack reward',
        };
    }

    private function nextOpening(?DailyPackClaim $claim): ?\Carbon\CarbonInterface
    {
        if (!$claim) return null;
        // One grant per server calendar day, at least twelve hours apart.
        $nextDay = $claim->claim_date->copy()->addDay()->startOfDay();
        $cooldown = $claim->created_at?->copy()->addHours(self::CLAIM_COOLDOWN_HOURS);
        return $cooldown && $cooldown->greaterThan($nextDay) ? $cooldown : $nextDay;
    }

    public function open(User $user, ?array $forcedReward = null): array
    {
        return DB::transaction(function () use ($user, $forcedReward) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $latest = DailyPackClaim::where('user_id', $user->id)
                ->orderByDesc('claim_date')->orderByDesc('id')->lockForUpdate()->first();
            $next = $this->nextOpening($latest);
            $opened = now();
            if ($next && $opened->lessThan($next)) {
                $time = $next->format('Y-m-d H:i T');
                throw new DailyPackUnavailable(app()->isLocale('ar')
                    ? 'موعد الحزمة التالية '.$time
                    : 'Your next pack opens at '.$time);
            }
            $today = $opened->toDateString();
            $reward = $forcedReward ?: $this->weighted(self::catalog());
            // Existing clients already understand name_color and apply it immediately.
            if ($reward['type'] === 'player_color') $reward['type'] = 'name_color';
            $reward['opened_at'] = $opened->toIso8601String();
            $durationHours = max(0, (int)($reward['duration_hours'] ?? 0));
            $expires = $durationHours ? $opened->copy()->addHours($durationHours) : null;
            $reward['expires_at'] = $expires?->toIso8601String();
            $inventoryPayload = null;
            $profile = $user->profile()->firstOrCreate(
                ['user_id'=>$user->id],
                ['display_name'=>$user->username,'country_code'=>'PS','country_name'=>'Palestine']
            );

            $storeItem = $this->ensureRewardStoreItem($reward);
            if ($storeItem) {
                $user->inventoryItems()
                    ->whereHas('storeItem', fn ($query) => $query->where('category', $storeItem->category))
                    ->update(['active'=>false]);
                $inventory = $user->inventoryItems()->create([
                    'store_item_id'=>$storeItem->id,
                    'active'=>true,
                    'activated_at'=>now(),
                    'expires_at'=>$expires,
                ]);
                $inventoryPayload = $this->inventoryPayload($inventory->load('storeItem'));
                $reward['store_item_key'] = $storeItem->key;
            }

            switch ($reward['type']) {
                case 'name_color':
                    $profile->name_color = (string)$reward['value'];
                    $profile->name_color_expires_at = $expires;
                    $profile->save();
                    break;
                case 'chat_color':
                    $profile->chat_color = (string)$reward['value'];
                    $profile->text_color = (string)$reward['value'];
                    $profile->chat_color_expires_at = $expires;
                    $profile->save();
                    break;
                case 'xp_booster':
                    $profile->xp_boost_multiplier = (float)$reward['value'];
                    $profile->xp_boost_expires_at = $expires;
                    $profile->save();
                    break;
                case 'table':
                    $profile->active_table_skin = (string)$reward['value'];
                    $profile->save();
                    break;
                case 'tokens':
                    $this->wallet->credit($user, (int)$reward['value'], 'daily_pack', ['claim_date'=>$today]);
                    break;
                case 'ticket':
                    $ticket = CompetitionTicket::firstOrCreate(
                        ['user_id'=>$user->id,'denomination'=>(int)$reward['value']],
                        ['quantity'=>0,'total_used'=>0]
                    );
                    $ticket->increment('quantity');
                    break;
            }

            $claim = DailyPackClaim::create([
                'user_id'=>$user->id,
                'claim_date'=>$today,
                'reward_type'=>$reward['type'],
                'reward_key'=>(string)$reward['value'],
                'duration_hours'=>$durationHours,
                'expires_at'=>$expires,
                'payload'=>$reward,
            ]);
            $reward['inventory_item'] = $inventoryPayload;
            $reward['claim_id'] = $claim->id;
            $reward['next_claim_after_hours'] = self::CLAIM_COOLDOWN_HOURS;
            $reward['next_available_at'] = $this->nextOpening($claim)->toIso8601String();
            return $reward;
        }, 3);
    }

    /** @return array<int,array<string,mixed>> */
    public static function catalog(): array
    {
        return [
            ['weight'=>18,'type'=>'name_color','value'=>'#facc15','store_item_key'=>'daily_pack_name_gold_24h_v176','duration_hours'=>24,'rarity'=>'rare','icon'=>'🎨','label_ar'=>'لون اسم ذهبي ليوم واحد'],
            ['weight'=>17,'type'=>'chat_color','value'=>'#22d3ee','store_item_key'=>'daily_pack_chat_cyan_24h_v176','duration_hours'=>24,'rarity'=>'rare','icon'=>'💬','label_ar'=>'لون كتابة سماوي ليوم واحد'],
            ['weight'=>17,'type'=>'xp_booster','value'=>'1.5','store_item_key'=>'daily_pack_xp_15x_6h_v176','duration_hours'=>6,'rarity'=>'epic','icon'=>'⚡','label_ar'=>'مسرّع خبرة ×1.5 لمدة 6 ساعات'],
            ['weight'=>13,'type'=>'player_color','value'=>'#10b981','store_item_key'=>'daily_pack_name_emerald_r305','duration_hours'=>48,'rarity'=>'epic','icon'=>'🎨','label_ar'=>'لون لاعب زمردي ليومين','label_en'=>'Emerald player color for 2 days'],
            ['weight'=>9,'type'=>'xp_booster','value'=>'2.0','store_item_key'=>'daily_pack_xp_2x_r305','duration_hours'=>6,'rarity'=>'legendary','icon'=>'🚀','label_ar'=>'مسرّع خبرة ×2 لمدة 6 ساعات','label_en'=>'XP ×2 for 6 hours'],
            ['weight'=>13,'type'=>'tokens','value'=>'250','duration_hours'=>0,'rarity'=>'common','icon'=>'🪙','label_ar'=>'250 توكن مجاني'],
            ['weight'=>5,'type'=>'tokens','value'=>'2500','duration_hours'=>0,'rarity'=>'legendary','icon'=>'💰','label_ar'=>'2,500 توكن مجاني'],
            ['weight'=>6,'type'=>'ticket','value'=>'500','duration_hours'=>0,'rarity'=>'rare','icon'=>'🎟️','label_ar'=>'تذكرة منافسة بقيمة 500 توكن'],
            ['weight'=>2,'type'=>'ticket','value'=>'5000','duration_hours'=>0,'rarity'=>'legendary','icon'=>'🏆','label_ar'=>'تذكرة منافسة بقيمة 5,000 توكن'],
        ];
    }

    /** @param array<string,mixed> $reward */
    private function ensureRewardStoreItem(array $reward): ?StoreItem
    {
        $type = (string)($reward['type'] ?? '');
        if (!in_array($type, ['name_color','chat_color','xp_booster','table'], true)) return null;

        $key = (string)($reward['store_item_key'] ?? $reward['value'] ?? '');
        if ($key === '') return null;
        $existing = StoreItem::where('key', $key)->first();
        if ($existing) return $existing;

        $category = match ($type) {
            'name_color' => 'name_color',
            'chat_color' => 'text_color',
            'xp_booster' => 'xp_booster',
            default => 'table',
        };
        $payload = [
            'source'=>'daily_pack',
            'value'=>$reward['value'] ?? null,
            'duration_hours'=>(int)($reward['duration_hours'] ?? 0),
            'rarity'=>$reward['rarity'] ?? 'common',
            'icon'=>$reward['icon'] ?? '🎁',
        ];
        if ($type === 'xp_booster') $payload['multiplier'] = (float)($reward['value'] ?? 1.5);
        if ($type === 'table') $payload['asset_key'] = $reward['value'] ?? $key;

        return StoreItem::firstOrCreate(['key' => $key], [
            'name'=>['ar'=>$reward['label_ar'] ?? 'هدية الحزمة اليومية','en'=>'Daily Pack Reward'],
            'category'=>$category,
            'price'=>0,
            'duration_days'=>null,
            'payload'=>$payload,
            'active'=>true,
        ]);
    }

    /** @return array<string,mixed> */
    private function inventoryPayload(InventoryItem $inventory): array
    {
        return [
            'id'=>$inventory->id,
            'active'=>(bool)$inventory->active,
            'activated_at'=>$inventory->activated_at?->toIso8601String(),
            'expires_at'=>$inventory->expires_at?->toIso8601String(),
            'expired'=>$inventory->expires_at ? $inventory->expires_at->isPast() : false,
            'store_item'=>$inventory->storeItem ? [
                'id'=>$inventory->storeItem->id,
                'key'=>$inventory->storeItem->key,
                'name'=>$inventory->storeItem->name,
                'category'=>$inventory->storeItem->category,
                'payload'=>$inventory->storeItem->payload,
            ] : null,
        ];
    }

    /** @param array<int,array<string,mixed>> $items */
    private function weighted(array $items): array
    {
        $total = array_sum(array_column($items, 'weight'));
        $pick = random_int(1, max(1, $total));
        foreach ($items as $item) {
            $pick -= (int)$item['weight'];
            if ($pick <= 0) return $item;
        }
        return $items[0];
    }
}
