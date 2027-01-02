<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Run;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StandingsDistanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_remaining_distance_uses_the_current_goal_and_preserves_overachievement(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 30));
        $user = User::factory()->create();
        $this->get('/')->assertSeeText('No goal set')->assertDontSeeText('km left');
        Goal::factory()->for($user)->create(['open_season_target_km' => 10, 'closed_season_target_km' => 0]);
        Run::factory()->for($user)->create(['date' => '2026-06-30', 'distance_km' => 7.25]);
        $this->get('/')->assertSeeText('2.75 km left');
        Run::factory()->for($user)->create(['date' => '2026-06-30', 'distance_km' => 4.75]);
        $this->get('/')->assertSeeText('0 km left')->assertSeeText('120%');
        $this->travelTo(now()->addDay());
        $this->get('/')->assertSeeText('No goal set')->assertDontSeeText('km left');
    }
}
