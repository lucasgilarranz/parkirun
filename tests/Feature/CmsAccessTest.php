<?php

namespace Tests\Feature;

use App\Filament\Resources\Goals\GoalResource;
use App\Filament\Resources\Runs\Pages\CreateRun;
use App\Filament\Resources\Runs\Pages\EditRun;
use App\Filament\Resources\Runs\Pages\ListRuns;
use App\Filament\Resources\Runs\RunResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Goal;
use App\Models\Run;
use App\Models\User;
use Filament\Actions\DeleteBulkAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CmsAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_cms_pages_require_a_designated_administrator(): void
    {
        $player = User::factory()->create();
        $admin = User::factory()->create(['is_admin' => true]);
        $run = Run::factory()->for($player)->create();
        $goal = Goal::factory()->for($player)->create();
        $paths = ['/admin'];

        foreach (['users' => $player, 'runs' => $run, 'goals' => $goal] as $slug => $record) {
            $paths[] = "/admin/$slug";
            $paths[] = "/admin/$slug/create";
            $paths[] = "/admin/$slug/{$record->id}/edit";
        }

        $this->get('/admin/login')->assertOk();
        foreach ($paths as $path) {
            $this->get($path)->assertRedirect('/admin/login');
        }

        $this->actingAs($player)->get('/dashboard')->assertOk()->assertDontSee('Admin CMS');
        foreach ($paths as $path) {
            $this->get($path)->assertForbidden();
        }

        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Admin CMS');
        foreach ($paths as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_resource_actions_require_admin_even_for_owned_records(): void
    {
        Filament::setCurrentPanel('admin');
        $player = User::factory()->create(['is_admin' => false]);
        $admin = User::factory()->create(['is_admin' => true]);
        $records = [
            UserResource::class => $player,
            GoalResource::class => Goal::factory()->for($player)->create(),
            RunResource::class => Run::factory()->for($player)->create(),
        ];

        foreach ([$player, $admin] as $actor) {
            $this->actingAs($actor);
            foreach ($records as $resource => $record) {
                foreach (['viewAny', 'create', 'deleteAny'] as $action) {
                    $this->assertSame($actor->is_admin, $resource::can($action));
                }
                foreach (['view', 'update', 'delete'] as $action) {
                    $this->assertSame($actor->is_admin, $resource::can($action, $record));
                }
            }
        }
    }

    public function test_livewire_cms_pages_and_bulk_actions_recheck_access(): void
    {
        Filament::setCurrentPanel('admin');
        $player = User::factory()->create();
        $run = Run::factory()->for($player)->create();
        $this->actingAs($player);
        Livewire::test(CreateRun::class)->assertForbidden();
        Livewire::test(EditRun::class, ['record' => $run->id])->assertForbidden();
        Livewire::test(ListRuns::class)->assertForbidden();

        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);
        $page = $this->get('/admin/runs')->assertOk();
        preg_match_all('/wire:snapshot="([^"]+)"/', $page->getContent(), $matches);
        $snapshot = collect($matches[1])->map(fn (string $value) => html_entity_decode($value, ENT_QUOTES))
            ->first(fn (string $value) => str_contains($value, 'tableSearch'));
        $this->assertNotNull($snapshot);
        $admin->is_admin = false;
        $admin->save();
        $this->postJson(Livewire::getUpdateUri(), [
            'components' => [[
                'snapshot' => $snapshot,
                'updates' => [],
                'calls' => [['method' => '$refresh', 'params' => []]],
            ]],
        ], ['X-Livewire' => 'true'])->assertForbidden();
        $this->assertModelExists($run);

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Livewire::test(ListRuns::class)->callTableBulkAction(DeleteBulkAction::class, [$run]);
        $this->assertModelMissing($run);
    }

    public function test_cli_requires_confirmation_and_can_revoke_access(): void
    {
        $user = User::factory()->create();
        $this->artisan("parki:admin {$user->id} grant")
            ->expectsConfirmation("Confirm grant for verified user #{$user->id} in testing?", 'no')
            ->assertFailed();
        $this->assertFalse($user->refresh()->is_admin);
        foreach (['grant', 'revoke'] as $action) {
            $this->artisan("parki:admin {$user->id} $action")
                ->expectsConfirmation("Confirm $action for verified user #{$user->id} in testing?", 'yes')
                ->assertSuccessful();
            $this->assertSame($action === 'grant', $user->refresh()->is_admin);
        }
    }

    public function test_remote_changes_require_exact_existing_id_and_environment(): void
    {
        $other = User::factory()->create(['email' => 'other@example.test']);
        $selected = User::factory()->create(['email' => 'operator@example.test']);
        $id = $selected->id;
        $command = "parki:admin $id grant --no-interaction";
        foreach ([
            '',
            "--confirm-id=$id",
            '--confirm-environment=testing',
            "--confirm-id={$other->id} --confirm-environment=testing",
            "--confirm-id=0$id --confirm-environment=testing",
            "--confirm-id=$id --confirm-environment=staging",
            "--confirm-id=$id --confirm-environment=testing --env=testing",
        ] as $options) {
            $this->artisan("$command $options")->assertFailed();
        }

        $confirm = '--no-interaction --confirm-environment=testing';
        $this->artisan("parki:admin 99999 grant $confirm --confirm-id=99999")->assertFailed();
        $this->artisan("parki:admin 0$id grant $confirm --confirm-id=0$id")->assertFailed();
        $this->assertDatabaseCount(User::class, 2);
        $this->assertSame(0, User::where('is_admin', true)->count());

        foreach (['grant', 'grant', 'revoke'] as $action) {
            $this->artisan("parki:admin $id $action $confirm --confirm-id=$id")->assertSuccessful();
            $this->assertSame($action === 'grant', $selected->refresh()->is_admin);
            $this->assertFalse($other->refresh()->is_admin);
            $this->assertDatabaseCount(User::class, 2);
        }
    }
}
