<?php
namespace App\Http\Controllers;

use App\Models\Game;
use App\Services\Games\EnsureGameCatalog;
use App\Services\Games\GameCatalog;

class GameController
{
    public function index()
    {
        EnsureGameCatalog::initialize();
        $games=Game::where('active',true)->whereIn('key', GameCatalog::customerKeys())->orderBy('id')->get();
        $families=config('warqna_games_matrix.families',[]);
        $supported=config('warqna_games_matrix.supported',[]);
        return view('games.index',compact('games','families','supported'));
    }

    public function rules()
    {
        EnsureGameCatalog::initialize();
        return view('games.rules',['games'=>Game::where('active',true)->whereIn('key', GameCatalog::customerKeys())->orderBy('key')->get(),'ruleGuide'=>config('warqna_game_rules',[])]);
    }

}
