<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Run;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class RunRemovalTest extends TestCase
{
    use RefreshDatabase;

    private function manager(User $user)
    {
        return Livewire::actingAs($user)->withQueryParams(['view' => 'runs'])->test('pages::dashboard');
    }

    public function test_cancel_and_confirm_recalculate_existing_standings_only_on_confirmation(): void
    {
        $this->travelTo(now()->setDate(2026, 7, 1));
        [$user, $other] = User::factory()->count(2)->create();
        foreach ([$user, $other] as $runner) {
            Goal::factory()->for($runner)->create(['closed_season_target_km' => 20]);
        }

        Run::factory()->for($other)->create(['date' => today(), 'distance_km' => 9]);
        $run = Run::factory()->for($user)->create(['date' => today(), 'distance_km' => 10]);
        $page = $this->manager($user)->assertSet('currentPlayer.rank', 1)
            ->call('requestRemoval', $run->id)->assertSee('cannot be undone')
            ->call('cancelRemoval')->assertSet('pendingRemoval', null);
        $this->assertModelExists($run);
        $page->call('requestRemoval', $run->id)->call('confirmRemoval', $run->id)
            ->assertSet('currentPlayer.rank', 2)->assertSet('runs', []);
        $this->assertModelMissing($run);
        $this->assertSame(1, $other->runs()->count());
    }

    public function test_owner_and_season_are_rechecked_and_confirmation_cannot_switch_records(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 30));
        $this->get('/dashboard?view=runs')->assertRedirect(route('login'));
        foreach ([false, true] as $admin) {
            $user = User::factory()->create(['is_admin' => $admin]);
            $own = Run::factory()->for($user)->create(['date' => today()]);
            $this->manager($user)->call('confirmRemoval', $own->id)->assertForbidden();
            foreach ([Run::factory()->create(['date' => today()]), Run::factory()->for($user)->create(['date' => '2025-12-31'])] as $blocked) {
                $this->manager($user)->call('requestRemoval', $blocked->id)->assertForbidden();
                $this->manager($user)->call('requestRemoval', $own->id)->call('confirmRemoval', $blocked->id)->assertForbidden();
                $this->assertModelExists($blocked);
            }
            $this->assertModelExists($own);
        }

        $page = $this->manager($user)->call('requestRemoval', $own->id);
        $this->travelTo(now()->addDay());
        $page->call('confirmRemoval', $own->id)->assertForbidden();
        $this->assertModelExists($own);
    }

    public function test_confirmation_is_locked(): void
    {
        $this->expectException(CannotUpdateLockedPropertyException::class);
        $this->manager(User::factory()->create())->set('pendingRemoval', ['id' => 1]);
    }
}
