<?php

namespace App\Services\Commerce;

use App\Models\{StoreItem,StoreOffer};
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * R36: one authoritative, auditable virtual-token quote across Web and Mobile.
 *
 * Only active, date-eligible, item-scoped offers can change a price.
 * Customer-submitted prices, percentages, and offer identifiers are ignored.
 * Multiple eligible offers never stack: the highest discount wins.
 */
class StoreOfferPricingService
{
    /** @return array{price:int,original_price:int,discount_percent:int,offer_key:?string,offer_id:?int} */
    public function quote(StoreItem $item, ?CarbonInterface $at = null, ?Collection $offers = null): array
    {
        $price = max(0, (int) $item->price);
        $now = $at ?? now();
        $winner = null;
        $percentage = 0;

        if ($item->active) {
            foreach (($offers ?? $this->activeOffers($now)) as $offer) {
                $keys = is_array($offer->item_keys) ? $offer->item_keys : [];
                if (!in_array((string) $item->key, $keys, true)) continue;
                $candidate = max(0, min(95, (int) $offer->discount_percent));
                if ($candidate > $percentage) {
                    $percentage = $candidate;
                    $winner = $offer;
                }
            }
        }

        // Avoid overflow even when the admin reserve uses 64-bit BIGINT.
        $factor = 100 - $percentage;
        $discounted = intdiv($price, 100) * $factor
            + intdiv(($price % 100) * $factor + 99, 100);

        if ($discounted === $price) {
            $winner = null;
            $percentage = 0;
        }
        $declared = $winner?->description['cadence'] ?? null;
        $hours = $winner?->starts_at && $winner?->ends_at
            ? $winner->starts_at->diffInHours($winner->ends_at, true) : null;
        return [
            'price' => $price === 0 ? 0 : max(1, $discounted),
            'original_price' => $price,
            'discount_percent' => $percentage,
            'offer_key' => $winner?->key,
            'offer_title' => $winner?->title,
            'savings' => $price - $discounted,
            'offer_id' => $winner?->id,
            'offer_ends_at' => $winner?->ends_at?->toIso8601String(),
            'offer_cadence' => match (true) {
                $winner === null => null,
                in_array($declared, ['daily','weekly','monthly','annual'], true) => $declared,
                $declared === 'custom' => 'event',
                $hours === null => 'event',
                $hours <= 24 => 'daily',
                $hours <= 168 => 'weekly',
                $hours >= 28 * 24 - 1 && $hours <= 31 * 24 + 1 => 'monthly',
                default => 'event',
            },
        ];
    }

    /** @param Collection<int,StoreItem> $items @return array<int,array<string,mixed>> */
    public function quotesFor(Collection $items): array
    {
        $now = now();
        $offers = $this->activeOffers($now);
        $quotes = [];
        foreach ($items as $item) $quotes[$item->id] = $this->quote($item, $now, $offers);
        return $quotes;
    }

    /** @return Collection<int,StoreOffer> */
    public function activeOffers(CarbonInterface $at): Collection
    {
        return StoreOffer::query()
            ->where('active', true)
            ->where(function ($query) use ($at) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', $at);
            })
            ->where(function ($query) use ($at) {
                $query->whereNull('ends_at')->orWhere('ends_at', '>', $at);
            })
            ->orderByDesc('discount_percent')->orderBy('id')->get();
    }
}
