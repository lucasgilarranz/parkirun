<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RunRecorderTest extends TestCase
{
    use RefreshDatabase;

    public function test_recording_is_optional_and_only_on_the_private_runs_view(): void
    {
        $this->get('/')->assertDontSeeText('Start GPS');
        $this->get('/dashboard?view=runs')->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $this->get('/dashboard')->assertDontSeeText('Start GPS');
        $this->get('/dashboard?view=runs')->assertOk()
            ->assertSeeTextInOrder(['Add run', 'Measure with GPS', 'Start GPS', 'Finish', 'Discard'])
            ->assertSee('wire:submit="createRun"', false);
        $this->assertDatabaseCount('runs', 0);
    }
}
