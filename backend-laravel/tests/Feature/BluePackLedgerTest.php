<?php

namespace Tests\Feature;

use App\Models\{DailyPackClaim, User};
use App\Services\WarqnaPro\DailyPackService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BluePackLedgerTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_claim_at_night_waits_past_midnight_and_is_allowed_exactly_at_the_boundary(): void
    {
        Carbon::setTestNow('2026-12-04 23:15:00');
        $player = User::factory()->create();
        $packs = app(DailyPackService::class);
        $tokens = collect($packs::catalog())->firstWhere('type', 'tokens');
        $reward = $packs->open($player, $tokens);
        $balance = $player->fresh()->wallet->tokens;
        $this->assertSame(now()->addHours(12)->toIso8601String(), $reward['next_available_at']);
        Carbon::setTestNow('2026-12-05 00:01:00');
        $this->withToken($player->createToken('ledger')->plainTextToken)
            ->postJson('/api/mobile/v1/packs/daily/open')->assertStatus(409)
            ->assertJsonPath('daily_pack.available',false)
            ->assertJsonPath('daily_pack.next_available_at',$reward['next_available_at']);
        $this->assertEquals($balance, $player->fresh()->wallet->tokens);
        Carbon::setTestNow('2026-12-05 11:15:00');
        $this->assertTrue($packs->status($player->id)['available']);
        $packs->open($player, $tokens);
        $this->assertCount(2,$packs->status($player->id,true)['history']);
    }

    public function test_an_early_claim_unlocks_next_day_and_emerald_prize_is_granted_to_inventory(): void
    {
        Carbon::setTestNow('2026-12-04 06:00:00');
        $player = User::factory()->create();
        $packs = app(DailyPackService::class);
        $emerald = collect($packs::catalog())->firstWhere('value','#10b981');
        $reward = $packs->open($player,$emerald);
        $this->assertSame('name_color',$reward['type']);
        $this->assertSame('#10b981',$player->fresh()->profile->name_color);
        $this->assertSame($emerald['store_item_key'],$reward['inventory_item']['store_item']['key']);
        $this->assertSame(now()->addHours(48)->toIso8601String(),$reward['expires_at']);
        Carbon::setTestNow('2026-12-04 22:00:00');
        $state = $packs->status($player->id,true);
        $this->assertFalse($state['available']);
        $this->assertSame(now()->addDay()->startOfDay()->toIso8601String(),$state['next_available_at']);
        $this->assertSame($reward['claim_id'],$state['history'][0]['id']);
    }

    public function test_claim_from_web_appears_in_mobile_history_once_and_is_private(): void
    {
        Carbon::setTestNow('2026-12-04 12:10:00');
        $player = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($player)->post(route('rewards.pack.open'))->assertSessionHas('pack_received');
        $this->post(route('rewards.pack.open'))->assertSessionHasErrors('pack');
        $this->get(route('rewards'))->assertOk()->assertSee('blue-pack__history',false);
        $this->getJson('/api/mobile/v1/engagement/center')->assertOk()
            ->assertJsonPath('daily_pack.available',false)->assertJsonCount(1,'daily_pack.history');
        $this->assertSame(1,DailyPackClaim::where('user_id',$player->id)->count());
        $this->actingAs($other)->getJson('/api/mobile/v1/engagement/center')
            ->assertOk()->assertJsonCount(0,'daily_pack.history')->assertJsonPath('daily_pack.available',true);
    }
}
