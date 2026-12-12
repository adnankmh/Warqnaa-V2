<?php

namespace App\Services\Games;

use App\Models\Game;

class EnsureGameCatalog
{
    public static function initialize(): void
    {
        $known = Game::whereIn('key', array_keys(GameCatalog::all()))->pluck('key')->flip();
        foreach (GameCatalog::all() as $key => $g) {
            if ($known->has($key)) {
                continue;
            }
            Game::firstOrCreate(['key' => $key], [
                'name' => ['ar' => $g['ar'] ?? $key, 'en' => $g['en'] ?? $key],
                'min_players' => $g['min'] ?? 2,
                'max_players' => $g['max'] ?? 4,
                'partnership' => (bool) ($g['partners'] ?? false),
                'active' => true,
                'rules' => [
                    'engine' => $g['engine'] ?? 'generic', 'family' => $g['family'] ?? 'training',
                    'icon' => $g['icon'] ?? '🃏', 'targets' => $g['targets'] ?? [],
                    'summary' => $g['summary'] ?? 'لعبة ورق احترافية',
                ],
            ]);
        }
    }
}
