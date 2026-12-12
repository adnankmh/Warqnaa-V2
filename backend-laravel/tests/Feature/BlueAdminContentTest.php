<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminContentController;
use App\Models\{Club, Game, Tournament, User, WalletTransaction};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlueAdminContentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(array $permissions): User
    {
        return User::factory()->create(['is_admin'=>true, 'admin_permissions'=>array_fill_keys($permissions,true)]);
    }

    private function game(): Game
    {
        return Game::updateOrCreate(['key'=>'hand'], [
            'name'=>['ar'=>'هاند','en'=>'Hand','fr'=>'Main'], 'active'=>true,
            'rules'=>['engine'=>'hand','targets'=>[51]], 'min_players'=>2, 'max_players'=>4,
        ])->refresh();
    }

    public function test_rules_survive_player_visits_and_reach_mobile_in_both_languages(): void
    {
        $editor = $this->admin(['game_rules']);
        $game = $this->game();
        $this->actingAs($editor)->get('/admin/content/games')->assertOk();
        $this->assertSame('meld', $game->refresh()->rules['family']);
        $path = '/admin/content/games/'.$game->id;
        $payload = ['revision'=>AdminContentController::revision($game), 'name_ar'=>'هاند الأبطال',
            'name_en'=>'Champions Hand','text_ar'=>'دليل خاص','text_en'=>'Custom guide'];
        $this->actingAs($editor)->get('/admin/content')->assertOk()->assertSee('إدارة محتوى اللعبة')
            ->assertSee($payload['revision'])->assertDontSee('href="'.url('/admin/content/tokens').'"',false);
        $this->patch($path,$payload)->assertSessionHas('content_saved');
        $this->patch($path,$payload)->assertStatus(409);
        $this->assertDatabaseHas('admin_audit_logs',['admin_id'=>$editor->id,'action'=>'content.games.update','target_id'=>$game->id]);
        $player = User::factory()->create();
        $this->actingAs($player)->get('/games')->assertOk();
        $this->get('/game-rules')->assertOk()->assertSee('دليل خاص');
        $this->postJson('/preferences/quick',['lang'=>'en'])->assertOk();
        $this->get('/game-rules')->assertOk()->assertSee('Custom guide')->assertSee('Champions Hand')->assertDontSee('دليل خاص');
        $this->get('/game-library-pro')->assertOk()->assertSee('Champions Hand')->assertDontSee('/games/domino/rooms');
        $game->refresh();
        $this->assertSame('Main',$game->name['fr']);
        $this->assertSame([51],$game->rules['targets']);
        $this->assertSame('hand',$game->rules['engine']);
        $games = $this->getJson('/api/mobile/v1/bootstrap')->assertOk()->json('games');
        $hand = collect($games)->firstWhere('key','hand');
        $this->assertSame('هاند الأبطال',$hand['name']['ar']);
        $this->assertSame('Champions Hand',$hand['name']['en']);
        $this->assertSame('Custom guide',$hand['rules']['rules_en']);
    }

    public function test_competition_translations_and_fee_integrity(): void
    {
        $editor = $this->admin(['competitive']);
        $cup = Tournament::create(['creator_id'=>$editor->id,'game_id'=>$this->game()->id,
            'key'=>'blue-cup','entry_fee'=>300,'prize_pool'=>7800,'status'=>'open'])->refresh();
        $this->actingAs($editor)->withSession(['warqna_locale'=>'en'])->get('/admin/content/competitions')
            ->assertOk()->assertSee('Game content management');
        $this->patch('/admin/content/competitions/'.$cup->id, [
            'revision'=>AdminContentController::revision($cup),'name_ar'=>'كأس البحر','name_en'=>'Sea Cup',
            'text_ar'=>'منافسة المحترفين','text_en'=>'Expert competition','entry_fee'=>0,'prize_pool'=>0,
        ])->assertSessionHas('content_saved');
        $this->actingAs(User::factory()->create())->get('/tournaments')->assertOk()->assertSee('Sea Cup')->assertSee('Expert competition');
        $this->getJson('/api/mobile/v1/competitive/tournaments/'.$cup->id)->assertOk()
            ->assertJsonPath('tournament.name.ar','كأس البحر')->assertJsonPath('tournament.description.en','Expert competition')
            ->assertJsonPath('tournament.entry_fee',300)->assertJsonPath('tournament.prize_pool',7800);
    }

    public function test_club_access_and_treasury_are_protected(): void
    {
        $owner = User::factory()->create();
        $club = Club::create(['owner_id'=>$owner->id,'name'=>'Blue','treasury'=>500,'visibility'=>'public'])->refresh();
        $url = '/admin/content/clubs/'.$club->id;
        $payload = ['revision'=>AdminContentController::revision($club),'name'=>'Blue Waves','description'=>'Welcome','visibility'=>'request','treasury'=>0];
        $this->actingAs($owner)->get('/admin/content')->assertForbidden();
        $this->actingAs($this->admin(['game_rules']))->patch($url,$payload)->assertForbidden();
        $this->actingAs($this->admin(['clubs']))->get('/admin/content/clubs')->assertOk()->assertSee('Blue');
        $this->patch($url,$payload)->assertSessionHas('content_saved');
        $this->assertDatabaseHas('clubs',['id'=>$club->id,'name'=>'Blue Waves','visibility'=>'request','treasury'=>500]);
    }

    public function test_ledger_filters_both_parties_and_rejects_edits(): void
    {
        $first = User::factory()->create();
        $second = User::factory()->create();
        WalletTransaction::create(['type'=>'sample_transfer','user_id'=>$first->id,'counterparty_id'=>$second->id,'amount'=>-40,'fee'=>1]);
        WalletTransaction::create(['type'=>'other_credit','user_id'=>$first->id,'amount'=>10]);
        $this->actingAs($this->admin(['clubs']))->get('/admin/content/tokens')->assertForbidden();
        $this->actingAs($this->admin(['economy']))->get('/admin/content/tokens?account='.$second->id)
            ->assertOk()->assertSee('sample_transfer')->assertDontSee('other_credit');
        $this->patch('/admin/content/tokens/1',['amount'=>999])->assertNotFound();
    }

    public function test_registration_does_not_charge_a_changed_fee_and_admin_cannot_change_it_after_entry(): void
    {
        $admin = $this->admin(['tournaments']);
        $cup = Tournament::create(['game_id'=>$this->game()->id,'creator_id'=>$admin->id,
            'stages'=>1,'seats_per_match'=>2,'status'=>'open','entry_fee'=>100,'prize_pool'=>200]);
        $player = User::factory()->create();
        $this->actingAs($player)->withSession(['warqna_locale'=>'en'])
            ->post('/tournaments/'.$cup->id.'/join',['expected_entry_fee'=>75])
            ->assertSessionHasErrors(['msg'=>'The entry fee changed. Review the new fee before joining.']);
        $this->assertDatabaseMissing('wallet_transactions',['user_id'=>$player->id,'type'=>'tournament_entry']);
        $this->assertSame(0,$cup->entries()->count());
        $cup->entries()->create(['user_id'=>$player->id,'status'=>'registered']);
        $this->actingAs($admin)->post('/admin/tournaments/'.$cup->id,[
            'entry_fee'=>150,'stages'=>1,'seats_per_match'=>2,'prize_pool'=>200,'status'=>'open',
        ])->assertSessionHasErrors('entry_fee');
        $this->assertSame(100,(int)$cup->refresh()->entry_fee);
    }

    public function test_catalog_shows_only_enabled_games_and_validates_player_ranges(): void
    {
        $game = $this->game();
        $this->actingAs($this->admin(['game_rules']))->post('/admin/games/'.$game->id,[
            'name_ar'=>'هاند','min_players'=>4,'max_players'=>2,
        ])->assertSessionHasErrors('max_players');
        $game->update(['active'=>false]);
        $this->get('/game-library-pro')->assertOk()->assertDontSee('/games/hand/rooms')
            ->assertSee('/games/hand_partner/rooms')->assertSee('/games/basra/rooms');
        $this->get('/games')->assertOk();
        $this->assertFalse((bool)$game->refresh()->active);
    }
}
