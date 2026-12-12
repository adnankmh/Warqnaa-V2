<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\Games\{EnsureGameCatalog, GameCatalog};

class GameLibraryController
{
    public function index()
    {
        EnsureGameCatalog::initialize();
        $catalog = GameCatalog::all();
        $settings = config('warqna_games_matrix');
        $matrix = ['families'=>[], 'supported'=>[]];
        $games = Game::where('active',true)->whereIn('key', GameCatalog::customerKeys())->get()->keyBy('key');
        foreach ($catalog as $key => $defaults) {
            $game = $games->get($key);
            if (!$game) {
                continue;
            }
            $family = match ($defaults['family']) {
                'meld' => 'melding',
                'trix' => 'contracts',
                'basra' => 'capture',
                default => 'trick_taking',
            };
            $matrix['families'][$family] ??= [
                'ar'=>$settings['families'][$family]['ar'] ?? 'ألعاب التقاط الورق',
                'en'=>$settings['families'][$family]['en'] ?? 'Capturing games',
                'games'=>[],
            ];
            $matrix['families'][$family]['games'][] = $key;
            $matrix['supported'][$key] = [
                'ar'=>$game->name['ar'] ?? $defaults['ar'],
                'en'=>$game->name['en'] ?? $defaults['en'],
                'players'=>$game->min_players == $game->max_players ? $game->max_players : $game->min_players.'–'.$game->max_players,
                'engine'=>$defaults['engine'],
                'difficulty'=>$settings['supported'][$key]['difficulty'] ?? 'advanced',
            ];
        }
        return view('games.library_pro',['matrix'=>$matrix]);
    }
}
