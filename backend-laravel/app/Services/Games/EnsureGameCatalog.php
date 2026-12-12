<?php

namespace App\Services\Games;

use App\Models\Game;
use Illuminate\Support\Facades\DB;

class EnsureGameCatalog
{
    public static function initialize(): void
    {
        $catalog = GameCatalog::all();
        $known = Game::whereIn('key', array_keys($catalog))->get()->keyBy('key');
        foreach ($catalog as $key => $game) {
            $defaults = [
                'engine' => $game['engine'], 'family' => $game['family'],
                'icon' => $game['icon'], 'targets' => $game['targets'], 'summary' => $game['summary'],
            ];
            $row = $known->get($key);
            if (!$row) {
                $row = Game::firstOrCreate(['key' => $key], [
                    'name' => ['ar' => $game['ar'], 'en' => $game['en']],
                    'min_players' => $game['min'], 'max_players' => $game['max'],
                    'partnership' => (bool) $game['partners'],
                    'active' => true, 'rules' => $defaults,
                ]);
            }
            // Older engine migrations populated only a subset of the UI metadata.
            if (array_diff_key($defaults, $row->rules ?? [])) {
                DB::transaction(function () use ($row, $defaults) {
                    $locked = Game::lockForUpdate()->findOrFail($row->id);
                    $locked->rules = ($locked->rules ?? []) + $defaults;
                    if ($locked->isDirty('rules')) {
                        $locked->save();
                    }
                });
            }
        }
    }
}
