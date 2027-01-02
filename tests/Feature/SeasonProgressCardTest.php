<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Run;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SeasonProgressCardTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_and_zero_goals_do_not_announce_a_finish(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach ([false, true] as $hasGoal) {
            if ($hasGoal) {
                Goal::factory()->for($user)->create(['open_season_target_km' => 0, 'closed_season_target_km' => 0]);
            }

            $this->get('/dashboard')->assertOk()->assertSeeText('Set a distance')
                ->assertDontSeeText('km to go')->assertDontSeeText('Goal reached!');
        }
    }

    public function test_distance_updates_on_logging_and_never_goes_negative(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 29)->setTime(12, 0));
        $user = User::factory()->create();
        Goal::factory()->for($user)->create(['open_season_target_km' => 10, 'closed_season_target_km' => 20]);
        Run::factory()->for($user)->create(['date' => '2026-06-28', 'distance_km' => 6.25]);

        Livewire::actingAs($user)->test('pages::dashboard')
            ->assertSee('3.75 km to go')->assertSee('62.5% complete')->assertSee('1 day left')
            ->set('runDate', '2026-06-29')->set('runDistance', '3.75')->call('createRun')
            ->assertSee('0 km to go')->assertSee('Goal reached!')->assertSee('100% complete')
            ->set('runDate', '2026-06-29')->set('runDistance', '2')->call('createRun')
            ->assertSee('0 km to go')->assertSee('120% complete')->assertDontSee('-2 km to go');

        $this->travelTo(now()->addDay());
        $this->get('/dashboard')->assertSeeText('Ends today');

        $this->travelTo(now()->addDay());
        $this->get('/dashboard')->assertSeeText('20 km to go')->assertDontSeeText('Goal reached!');
    }
}
