<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Run;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RunnerColorsTest extends TestCase
{
    use RefreshDatabase;

    public function test_colors_follow_players_when_the_leader_changes(): void
    {
        $users = User::factory()->count(8)->create();
        foreach ($users as $user) {
            Goal::factory()->for($user)->create(['open_season_target_km' => 10, 'closed_season_target_km' => 10]);
        }

        $colors = function () {
            $home = Livewire::test('pages::home');
            $bars = $home->get('barChart')['datasets'][0]['backgroundColor'];
            $this->assertCount(8, array_unique($bars));
            $this->assertSame($bars, array_column($home->get('radarChart')['datasets'], 'borderColor'));

            return array_combine(array_column($home->get('players'), 'id'), $bars);
        };

        $before = $colors();
        $last = array_key_last($before);
        Run::factory()->create(['user_id' => $last, 'date' => today(), 'distance_km' => 4]);
        $after = $colors();
        $this->assertSame($last, array_key_first($after));
        $this->assertEquals($before, $after);
    }
}
