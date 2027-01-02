<?php

namespace Tests\Feature;

use App\Models\Run;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RunOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_sorting_is_private_and_preserves_the_season_split(): void
    {
        $this->travelTo(now()->setDate(2026, 8, 1));
        $player = User::factory()->create();
        foreach (['2026-07-01' => 12, '2026-07-02' => 3, '2026-06-30' => 4, '2025-04-30' => 15] as $date => $km) {
            Run::factory()->for($player)->create(['date' => $date, 'distance_km' => $km]);
        }
        Run::factory()->create(['date' => '2026-07-27', 'distance_km' => 55]);

        Livewire::actingAs($player)->withQueryParams(['view' => 'runs'])->test('pages::dashboard')
            ->set('showPast', true)
            ->assertSeeInOrder(['2026-07-02', '2026-07-01', '2026-06-30', '2025-04-30'])
            ->set('runOrder', 'distance')
            ->assertSeeInOrder(['2026-07-01', '2026-07-02', '2025-04-30', '2026-06-30'])
            ->assertDontSee('2026-07-27')
            ->set('runOrder', 'date')->assertSet('runs.0.date', '2026-07-02');
    }
}
