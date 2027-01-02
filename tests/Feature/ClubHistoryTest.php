<?php

namespace Tests\Feature;

use App\Models\Run;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClubHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_completed_group_totals_are_public_for_every_viewer(): void
    {
        $this->travelTo(now()->setDate(2026, 7, 1));
        $player = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        Run::factory()->for($player)->create(['date' => '2024-02-01', 'distance_km' => 987.65]);
        $this->get('/')->assertOk()->assertSeeText('No completed group seasons yet.')->assertDontSee('987.65');

        foreach (['2025-01-01', '2025-12-31', '2026-06-30', '2026-07-01'] as $date) {
            Run::factory()->for($player)->create(['date' => $date, 'distance_km' => 13.14]);
            Run::factory()->for($admin)->create(['date' => $date, 'distance_km' => 7.11]);
        }

        foreach ([null, $player, $admin] as $viewer) {
            if ($viewer) {
                $this->actingAs($viewer);
            }

            $page = $this->get('/')->assertOk()->assertSeeText('Club history');
            $history = str($page->getContent())->afterLast('Club history')->before('</main>')->toString();
            foreach (['13.14', '7.11', '987.65', '2025-01-01', $player->name, $admin->email, 'user_id'] as $private) {
                $this->assertStringNotContainsString($private, $history);
            }
            $this->assertSame(1, substr_count($history, '40.5 km'));
            $this->assertSame(4, substr_count($history, '20.25 km'));
        }
    }
}
