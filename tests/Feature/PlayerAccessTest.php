<?php

namespace Tests\Feature;

use App\Models\Goal;
use App\Models\Run;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PlayerAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_ordinary_accounts_cannot_assign_themselves_administration(): void
    {
        $player = User::factory()->create()->refresh();
        $this->assertFalse($player->is_admin);
        $player->update(['is_admin' => true]);
        $this->assertFalse($player->refresh()->is_admin);
        $this->assertFalse($player->can('update', $player));

        Livewire::actingAs($player)->test('pages::settings.profile')
            ->set('name', 'New name')
            ->call('updateProfileInformation', ['is_admin' => true])
            ->assertHasNoErrors();
        $this->assertFalse($player->refresh()->is_admin);
        $this->assertSame('New name', $player->name);
    }

    public function test_players_can_only_change_their_own_data(): void
    {
        $player = User::factory()->create();
        $other = User::factory()->create();
        $goal = Goal::factory()->for($other)->create(['open_season_target_km' => 300]);
        $run = Run::factory()->for($other)->create(['distance_km' => 10]);
        foreach ([$goal, $run, $other] as $record) {
            foreach (['view', 'update', 'delete'] as $action) {
                $this->assertFalse($player->can($action, $record));
            }
            $this->assertFalse($player->can('deleteAny', $record::class));
        }

        $this->actingAs($player);
        Livewire::test('pages::dashboard')->call('startEditing', $run->id)->assertForbidden();
        Livewire::test('pages::dashboard')->call('deleteRun', $run->id)->assertForbidden();
        Livewire::test('pages::dashboard')->set('editingRunId', $run->id)
            ->set('editingDate', today()->toDateString())->set('editingDistance', '21')
            ->call('updateRun')->assertForbidden();
        $this->assertEquals(10, $run->refresh()->distance_km);

        $dashboard = Livewire::test('pages::dashboard')
            ->set('currentPlayer.id', $other->id)
            ->set('openSeasonTarget', '100')->set('closedSeasonTarget', '200')
            ->call('updateGoals')->assertHasNoErrors()
            ->set('openSeasonTarget', '150')->call('updateGoals')->assertHasNoErrors()
            ->set('runDate', today()->toDateString())->set('runDistance', '5')
            ->call('createRun')->assertHasNoErrors();
        $this->assertEquals(150, $player->goal()->sole()->open_season_target_km);
        $this->assertEquals(300, $goal->refresh()->open_season_target_km);
        $own = $player->runs()->sole();
        $dashboard->call('startEditing', $own->id)->set('editingDistance', '6')->call('updateRun');
        $this->assertEquals(6, $own->refresh()->distance_km);
        $dashboard->call('deleteRun', $own->id);
        $this->assertModelMissing($own);
    }
}
