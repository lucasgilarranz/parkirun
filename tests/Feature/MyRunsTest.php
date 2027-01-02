<?php

namespace Tests\Feature;

use App\Models\Run;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Exceptions\MethodNotFoundException;
use Livewire\Livewire;
use Tests\TestCase;

class MyRunsTest extends TestCase
{
    use RefreshDatabase;

    public function test_past_runs_are_private_and_read_only_even_for_an_admin_using_the_dashboard(): void
    {
        $this->travelTo(now()->setDate(2026, 7, 1));
        $player = User::factory()->create(['is_admin' => true]);
        $other = Run::factory()->create(['date' => '2026-06-27']);
        $past = Run::factory()->for($player)->create(['date' => '2026-06-30']);
        $current = Run::factory()->for($player)->create(['date' => '2026-07-01']);
        $foreign = Run::factory()->create(['date' => '2026-07-02']);

        Livewire::actingAs($player)->withQueryParams(['view' => 'runs'])->test('pages::dashboard')
            ->assertSee('2026-07-01')->assertDontSee('2026-06-30')
            ->set('showPast', true)->assertSee('2026-06-30')->assertDontSee('2026-06-27')
            ->assertDontSee('2026-07-02')->assertDontSee('Delete run on 2026-06-30');

        foreach ([$past, $other, $foreign] as $run) {
            Livewire::test('pages::dashboard')->call('startEditing', $run->id)->assertForbidden();
            Livewire::test('pages::dashboard')->set('editingRunId', $run->id)
                ->set('editingDate', '2026-07-01')->set('editingDistance', '3')
                ->call('updateRun')->assertForbidden();
            $this->assertTrue($run->fresh()->date->equalTo($run->date));
        }

        foreach ([$current, $foreign] as $run) {
            try {
                Livewire::test('pages::dashboard')->call('deleteRun', $run->id);
                $this->fail('The dashboard must not expose a delete action.');
            } catch (MethodNotFoundException) {
                $this->assertModelExists($run);
            }
        }
    }

    public function test_both_dates_must_remain_in_the_active_season_even_across_rollover(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 30));
        $player = User::factory()->create();
        $run = Run::factory()->for($player)->create(['date' => '2026-01-01', 'distance_km' => 5.25]);
        $page = Livewire::actingAs($player)->withQueryParams(['view' => 'runs'])->test('pages::dashboard')->call('startEditing', $run->id);
        foreach (['2025-12-31', '2026-07-01', '2026-06-30 23:00:00'] as $date) {
            $page->set('editingDate', $date)->call('updateRun')->assertHasErrors('editingDate');
        }
        $page->set('editingDate', '2026-06-30')->set('editingDistance', '0.01')
            ->call('updateRun')->assertHasErrors('editingDistance')
            ->set('editingDistance', '6.25')->call('updateRun')->assertHasNoErrors()
            ->call('updateRun');
        $this->assertEquals('6.25', $run->refresh()->distance_km);
        $page->call('startEditing', $run->id);
        $this->travelTo(now()->addDay());
        $page->set('editingDate', '2026-07-01')->call('updateRun')->assertForbidden();
        $this->assertSame('2026-06-30', $run->refresh()->date->toDateString());
    }

    public function test_direct_writes_cannot_bypass_dashboard_actions(): void
    {
        $run = Run::factory()->create(['date' => today(), 'distance_km' => 7]);
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $this->patch('/dashboard', ['editingRunId' => $run->id, 'editingDistance' => 9])->assertStatus(405);
        $this->delete('/dashboard', ['id' => $run->id])->assertStatus(405);
        $this->assertEquals(7, $run->refresh()->distance_km);
    }

    public function test_my_runs_is_a_private_dashboard_view_with_logging_above_the_list(): void
    {
        $url = route('dashboard', ['view' => 'runs']);
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $this->get($url)->assertOk()->assertSeeTextInOrder(['Add run', 'This season', 'Show past runs'])
            ->assertDontSeeText('Club progress')->assertDontSeeText('Your goals');
        $this->get(route('dashboard'))->assertSeeText('Club progress')->assertSeeText('Your goals')
            ->assertDontSeeText('Show past runs');
    }

    public function test_empty_lists_and_repeated_add_submission(): void
    {
        $player = User::factory()->create();
        $page = Livewire::actingAs($player)->withQueryParams(['view' => 'runs'])->test('pages::dashboard')
            ->assertSee('No runs logged this season yet.')->set('showPast', true)->assertSee('No past runs yet.')
            ->set('runDate', today()->toDateString())->set('runDistance', '4');
        $snapshot = clone $page;
        $page->call('createRun')->assertHasNoErrors();
        $snapshot->call('createRun')->assertHasErrors('runDistance');
        $this->assertSame(1, $player->runs()->count());
    }
}
