<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Run;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_access_history(): void
    {
        $this->get(route('history'))->assertRedirect(route('login'));
        $this->get(route('home'))->assertDontSee(route('history'));
    }

    public function test_only_the_signed_in_players_completed_years_are_included(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 31)->endOfDay());
        $player = User::factory()->create();
        $other = User::factory()->create(['name' => 'Other Runner']);
        Run::factory()->for($other)->create(['date' => '2024-05-06', 'distance_km' => 987.65]);
        Run::factory()->for($player)->create(['date' => '2026-01-01', 'distance_km' => 8]);
        Run::factory()->for($player)->create(['date' => '2027-01-01', 'distance_km' => 20]);

        $this->actingAs($player)->get(route('dashboard'))->assertSee(route('history'));
        $this->get(route('history', ['user_id' => $other->id]))
            ->assertOk()->assertSeeText('No past runs yet')
            ->assertViewHas('years', fn ($years) => $years->isEmpty())
            ->assertDontSee('987.65')->assertDontSee('Other Runner');

        $this->travelTo(now()->addDay()->startOfDay());
        $this->get(route('history'))->assertOk()
            ->assertViewHas('years', fn ($years) => $years->keys()->all() === [2026])
            ->assertSeeText('8 km · 1 run')->assertSeeText('No runs logged this season.');
    }

    public function test_summaries_use_run_dates_and_never_reconstruct_goals_or_ranks(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 1)->startOfDay());
        $player = User::factory()->create();
        Goal::factory()->for($player)->create(['open_season_target_km' => 345.67, 'closed_season_target_km' => 456.78]);
        foreach ([
            ['2024-02-29', 4],
            ['2026-01-01', 3.12],
            ['2026-06-30', 5],
            ['2026-06-30', 1],
            ['2026-07-01', 10],
            ['2026-12-31', 7],
        ] as [$date, $distance]) {
            Run::factory()->for($player)->create(['date' => $date, 'distance_km' => $distance]);
        }
        Run::factory()->for(User::factory())->create(['date' => '2026-06-30', 'distance_km' => 987.65]);

        $response = $this->actingAs($player)->get(route('history'));
        $response->assertOk()
            ->assertSeeTextInOrder(['2026', '26.12 km · 5 runs', 'Open Season', 'Jan–Jun', '9.12 km', 'Closed Season', 'Jul–Dec', '17 km', '2024'])
            ->assertDontSee('987.65')->assertDontSee('345.67')->assertDontSee('456.78')
            ->assertDontSee('2026-06-30')->assertSeeText('rankings are unavailable');
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));

        $years = $response->viewData('years');
        $this->assertSame([2026, 2024], $years->keys()->all());
        $this->assertSame(10.0, $years[2026]['longest']);
        $this->assertSame(5.22, $years[2026]['average']);
        [$open, $closed] = $years[2026]['seasons'];
        $this->assertSame([3, 5.0, 3.04], [$open['count'], $open['longest'], $open['average']]);
        $this->assertSame([2, 10.0, 8.5], [$closed['count'], $closed['longest'], $closed['average']]);
        $this->assertSame(0, $years[2024]['seasons'][1]['count']);
    }
}
