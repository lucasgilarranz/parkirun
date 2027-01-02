<?php

use App\Models\Goal;
use App\Models\Run;
use App\Services\SeasonStatsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use App\Support\RunnerColors;
use Livewire\Component;
use Livewire\WithPagination;

new #[\Livewire\Attributes\Layout('layouts.app')] class extends Component
{
    use WithPagination;

    #[\Livewire\Attributes\Locked]
    public int $submission = 0;
    #[\Livewire\Attributes\Locked]
    public bool $runsView = false;

    #[\Livewire\Attributes\Locked]
    public ?array $pendingRemoval = null;

    public string $runOrder = 'date';
    public bool $showPast = false;
    public string $seasonLabel = '';
    public string $seasonRange = '';
    public int $daysLeft = 0;

    public array $players = [];
    public array $currentPlayer = [];
    public array $barChart = [];

    public string $runDate = '';
    public string $runDistance = '';

    public ?int $editingRunId = null;
    public string $editingDate = '';
    public string $editingDistance = '';

    public string $openSeasonTarget = '';
    public string $closedSeasonTarget = '';

    public array $runs = [];

    public function mount(SeasonStatsService $statsService): void
    {
        $this->runsView = request()->query('view') === 'runs';
        $this->refreshData($statsService);
    }

    public function createRun(SeasonStatsService $statsService): void
    {
        $validated = $this->validate([
            'runDate' => ['required', 'date'],
            'runDistance' => ['required', 'numeric', 'min:0.1'],
        ]);

        Gate::authorize('create', Run::class);

        // Replayed requests share the same signed component ID and submission number.
        // A new submission can still record another run of the same distance on that day.
        $key = 'add-run:'.Auth::id().':'.$this->getId().':'.$this->submission;
        if (! Cache::add($key, true, now()->addMinutes(10))) {
            $this->addError('runDistance', 'Already submitted. Refresh to see your runs.');

            return;
        }

        try {
            Auth::user()->runs()->create([
                'date' => $validated['runDate'],
                'distance_km' => $validated['runDistance'],
            ]);
        } catch (Throwable $error) {
            Cache::forget($key);

            throw $error;
        }

        $this->submission++;
        $this->reset(['runDate', 'runDistance']);
        $this->refreshData($statsService);
    }

    public function startEditing(int $runId, SeasonStatsService $statsService): void
    {
        $run = $this->editableRun($runId, $statsService);

        $this->cancelRemoval();
        $this->resetValidation(['editingDate', 'editingDistance']);
        $this->editingRunId = $run->id;
        $this->editingDate = $run->date?->format('Y-m-d') ?? '';
        $this->editingDistance = (string) $run->distance_km;
    }

    public function updateRun(SeasonStatsService $statsService): void
    {
        if ($this->editingRunId === null) {
            return;
        }

        $range = $this->currentRange($statsService);
        $validated = $this->validate([
            'editingDate' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:'.$range['start']->toDateString(),
                'before_or_equal:'.$range['end']->toDateString(),
            ],
            'editingDistance' => ['required', 'numeric', 'min:0.1'],
        ]);

        DB::transaction(function () use ($statsService, $validated) {
            $run = $this->editableRun($this->editingRunId, $statsService);
            $run->update([
                'date' => $validated['editingDate'],
                'distance_km' => $validated['editingDistance'],
            ]);
        });

        $this->cancelEditing();
        $this->refreshData($statsService);
    }

    public function cancelEditing(): void
    {
        $this->reset(['editingRunId', 'editingDate', 'editingDistance']);
    }

    private function currentRange(SeasonStatsService $statsService): array
    {
        $today = today()->toImmutable();

        return $statsService->seasonRange($statsService->currentSeason($today), $today->year);
    }

    private function editableRun(int $id, SeasonStatsService $statsService, string $ability = 'update'): Run
    {
        $range = $this->currentRange($statsService);
        $run = Auth::user()->runs()->whereKey($id)
            ->whereBetween('date', [$range['start']->toDateString(), $range['end']])
            ->lockForUpdate()->first();

        abort_unless($run, 403);
        Gate::authorize($ability, $run);

        return $run;
    }

    public function requestRemoval(int $id, SeasonStatsService $statsService): void
    {
        abort_unless($this->runsView, 403);
        $run = $this->editableRun($id, $statsService, 'delete');
        $this->pendingRemoval = $this->removalDetails($run);
    }

    private function removalDetails(Run $run): array
    {
        return ['id' => $run->id, 'date' => $run->date->toDateString(), 'km' => $run->distance_km];
    }

    public function cancelRemoval(): void
    {
        $this->pendingRemoval = null;
    }

    public function confirmRemoval(int $id, SeasonStatsService $statsService): void
    {
        abort_unless($this->runsView && $id === ($this->pendingRemoval['id'] ?? null), 403);

        DB::transaction(function () use ($id, $statsService) {
            $run = $this->editableRun($id, $statsService, 'delete');
            abort_unless($this->removalDetails($run) === $this->pendingRemoval, 409);
            $run->delete();
        });

        $this->cancelRemoval();
        $this->refreshData($statsService);
    }

    public function updateGoals(SeasonStatsService $statsService): void
    {
        $validated = $this->validate([
            'openSeasonTarget' => ['required', 'numeric', 'min:0'],
            'closedSeasonTarget' => ['required', 'numeric', 'min:0'],
        ]);

        $goal = Auth::user()->goal;

        if ($goal instanceof Goal) {
            Gate::authorize('update', $goal);
            $goal->update([
                'open_season_target_km' => $validated['openSeasonTarget'],
                'closed_season_target_km' => $validated['closedSeasonTarget'],
            ]);
        } else {
            Gate::authorize('create', Goal::class);
            Auth::user()->goal()->create([
                'open_season_target_km' => $validated['openSeasonTarget'],
                'closed_season_target_km' => $validated['closedSeasonTarget'],
            ]);
            Auth::user()->unsetRelation('goal');
        }

        $this->refreshData($statsService);
    }

    private function refreshData(SeasonStatsService $statsService): void
    {
        $today = today()->toImmutable();
        $stats = $statsService->seasonStats($statsService->currentSeason($today), $today->year);

        $this->seasonLabel = $stats['season']->label();
        $this->seasonRange = $stats['range']['start']->format('M j').' - '.$stats['range']['end']->format('M j');

        $this->daysLeft = max(0, (int) today()->diffInDays($stats['range']['end']->startOfDay()));
        $this->players = $stats['players'];
        $this->currentPlayer = collect($stats['players'])
            ->firstWhere('id', Auth::id()) ?? [];

        $this->barChart = [
            'labels' => collect($stats['players'])->pluck('name')->values()->all(),
            'datasets' => [
                [
                    'label' => 'Completion %',
                    'data' => collect($stats['players'])->pluck('completion_percentage')->values()->all(),
                    'backgroundColor' => RunnerColors::forStandings($this->players),
                    'borderRadius' => 999,
                    'barThickness' => 14,
                ],
            ],
            'targetLine' => [
                'value' => $stats['season_progress'],
                'color' => '#986409',
                'width' => 2,
            ],
        ];

        $this->runs = $this->loadRuns($stats['range']['start'], $stats['range']['end']);
        $this->loadGoals();
    }

    public function updatedRunOrder(): void
    {
        $range = $this->currentRange(app(SeasonStatsService::class));
        $this->runs = $this->loadRuns($range['start'], $range['end']);
        $this->resetPage();
    }

    private function loadRuns($start, $end): array
    {
        return Run::query()
            ->where('user_id', Auth::id())
            ->whereBetween('date', [$start->toDateString(), $end])
            ->when($this->runOrder === 'distance', fn ($query) => $query->orderByDesc('distance_km'))
            ->orderByDesc('date')->orderByDesc('id')
            ->get()
            ->map(fn (Run $run) => [
                'id' => $run->id,
                'date' => $run->date?->format('Y-m-d') ?? '',
                'distance_km' => (float) $run->distance_km,
            ])
            ->all();
    }

    private function loadGoals(): void
    {
        $goal = Auth::user()->goal;

        $this->openSeasonTarget = (string) ($goal?->open_season_target_km ?? '0');
        $this->closedSeasonTarget = (string) ($goal?->closed_season_target_km ?? '0');
    }

    #[\Livewire\Attributes\Computed]
    public function pastRuns()
    {
        $start = $this->currentRange(app(SeasonStatsService::class))['start'];

        return Auth::user()->runs()
            ->where('date', '<', $start->toDateString())
            ->when($this->runOrder === 'distance', fn ($query) => $query->orderByDesc('distance_km'))
            ->orderByDesc('date')->orderByDesc('id')
            ->simplePaginate(15, ['date', 'distance_km']);
    }
};
?>

<div class="club">
    @if ($runsView)
        <h1 class="club-title mx-auto w-full max-w-2xl">My runs</h1>
    @else
        @php
            $target = $currentPlayer['target_km'] ?? 0;
            $distance = $currentPlayer['total_km'] ?? 0;
            $remaining = round(max(0, $target - $distance), 2);
            $percentage = $currentPlayer['completion_percentage'] ?? 0;
        @endphp

        <header class="club-track">
            <h1 class="flex flex-wrap items-center gap-x-2 text-sm font-semibold text-emerald-100">
                <span class="size-2.5 rounded-full bg-[#ff926e]" aria-hidden="true"></span>
                My season · {{ $seasonLabel }}
            </h1>
            <div class="mt-3 max-w-4/5 sm:max-w-1/2" aria-live="polite" aria-atomic="true">
                @if ($target > 0)
                    <p class="club-title text-balance max-sm:text-2xl!">{{ $remaining }} km to go</p>
                    <p class="mt-2 text-sm">
                        @if ($distance >= $target)
                            <strong>Goal reached!</strong>
                        @endif
                        {{ $distance }} of {{ $target }} km · <span class="inline-block">{{ $percentage }}% complete</span>
                    </p>
                    <div class="mt-3 h-2 overflow-hidden rounded-full bg-white/20" aria-hidden="true">
                        <div class="h-full rounded-full bg-[#ff926e]" style="width: {{ min(100, max(0, $percentage)) }}%"></div>
                    </div>
                @else
                    <p class="club-title">{{ $distance }} km run</p>
                    <p class="mt-2 text-sm">Set a distance in Your goals to see how far you have left.</p>
                @endif
            </div>
            <p class="mt-4 flex flex-wrap gap-x-3 text-sm text-emerald-100">
                <span>{{ $seasonRange }}</span>
                <span>{{ $daysLeft ? $daysLeft.' '.Str::plural('day', $daysLeft).' left' : 'Ends today' }}</span>
            </p>
        </header>
    @endif

    <div @class(['grid items-start gap-5', 'md:grid-cols-2' => ! $runsView, 'mx-auto w-full max-w-2xl' => $runsView])>
        <flux:card class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="log-run" tabindex="-1" class="club-heading scroll-mt-5">Log a run</h2>
                @if (! $runsView)
                    <a href="{{ route('dashboard', ['view' => 'runs']) }}" data-club-action="secondary">My runs</a>
                @endif
            </div>
            <form wire:submit="createRun" class="space-y-4">
                <flux:input type="date" name="runDate" label="Date" wire:model="runDate" />
                <flux:input
                    type="number"
                    step="0.1"
                    name="runDistance"
                    label="Distance (km)"
                    wire:model="runDistance"
                />
                <flux:button data-club-action="primary" variant="primary" type="submit" class="w-full">Add run</flux:button>
            </form>
        </flux:card>
        @if ($runsView)
            @include('partials.run-recorder')
            <flux:card class="space-y-4">
                <h2 class="club-heading">This season</h2>
                <p class="text-sm text-(--club-muted)">{{ $seasonRange }}</p>
                <label class="flex flex-wrap items-center gap-2 text-sm font-semibold">
                    Sort runs by
                    <select wire:model.live="runOrder" class="min-h-11 rounded-xl border border-(--club-muted) bg-(--club-card) px-3">
                        <option value="date">Newest first</option>
                        <option value="distance">Longest first</option>
                    </select>
                </label>
                <div class="space-y-3">
                    @forelse ($runs as $run)
                        <div wire:key="run-{{ $run['id'] }}" class="rounded-2xl border border-(--club-line) p-3">
                            @if (($pendingRemoval['id'] ?? null) === $run['id'])
                                <div role="group" aria-labelledby="remove-prompt" x-data x-on:keydown.escape="$wire.cancelRemoval()">
                                    <p id="remove-prompt" class="mb-3 font-semibold">
                                        Delete {{ $pendingRemoval['km'] }} km on {{ $pendingRemoval['date'] }}? This cannot be undone.
                                    </p>
                                    <div class="flex flex-wrap gap-2">
                                        <flux:button data-club-action="secondary" x-init="$nextTick(() => $el.focus())" wire:click="cancelRemoval">Cancel</flux:button>
                                        <flux:button variant="danger" wire:click="confirmRemoval({{ $run['id'] }})">Delete run</flux:button>
                                    </div>
                                </div>
                            @elseif ($editingRunId === $run['id'])
                                <form wire:submit="updateRun" class="grid gap-3 sm:grid-cols-2">
                                    <flux:input type="date" name="editingDate" label="Date" wire:model="editingDate" />
                                    <flux:input
                                        type="number"
                                        step="0.1"
                                        name="editingDistance"
                                        label="Distance (km)"
                                        wire:model="editingDistance"
                                    />
                                    <div class="flex items-end gap-2 sm:col-span-2">
                                        <flux:button data-club-action="primary" variant="primary" type="submit" class="w-full">Save</flux:button>
                                        <flux:button data-club-action="secondary" variant="subtle" type="button" wire:click="cancelEditing" class="w-full">
                                            Cancel
                                        </flux:button>
                                    </div>
                                </form>
                            @else
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <flux:heading size="sm">{{ $run['date'] }}</flux:heading>
                                        <flux:text class="text-sm text-(--club-muted)!">{{ $run['distance_km'] }} km</flux:text>
                                    </div>
                                    <div class="flex gap-2">
                                        <flux:button data-club-action="secondary" variant="subtle" aria-label="Edit run on {{ $run['date'] }}, {{ $run['distance_km'] }} km" wire:click="startEditing({{ $run['id'] }})">
                                            Edit
                                        </flux:button>
                                        <flux:button variant="subtle" class="min-h-11 text-red-800! dark:text-red-300!"
                                            aria-label="Delete run on {{ $run['date'] }}, {{ $run['distance_km'] }} km"
                                            wire:click="requestRemoval({{ $run['id'] }})">Delete</flux:button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <flux:text>No runs logged this season yet.</flux:text>
                    @endforelse
                </div>

                <div class="flex flex-wrap gap-3">
                    <flux:button data-club-action="secondary" wire:click="$toggle('showPast')" aria-expanded="{{ $showPast ? 'true' : 'false' }}">
                        {{ $showPast ? 'Hide past runs' : 'Show past runs' }}
                    </flux:button>
                    <a data-club-action="secondary" href="{{ route('history') }}">Yearly history</a>
                </div>
                @if ($showPast)
                    <h3 class="font-semibold">Past runs by date · Read only</h3>
                    <ul class="divide-y divide-(--club-line)">
                        @forelse ($this->pastRuns as $past)
                            <li class="flex flex-wrap justify-between gap-2 py-3">
                                <time>{{ $past->date->toDateString() }}</time>
                                <strong>{{ (float) $past->distance_km }} km</strong>
                            </li>
                        @empty
                            <li>No past runs yet.</li>
                        @endforelse
                    </ul>
                    {{ $this->pastRuns->links() }}
                @endif
            </flux:card>
        @else
            <flux:card class="space-y-4">
                <h2 class="club-heading">Club progress</h2>
                <p class="text-sm text-(--club-muted)">Percentage of each runner’s goal completed</p>
                <div class="h-40" wire:key="season-chart-{{ hash('sha256', json_encode($barChart, JSON_THROW_ON_ERROR)) }}">
                    <div
                        wire:ignore
                        x-data="chart({ type: 'bar', data: @js($barChart), options: { indexAxis: 'y', scales: { x: { min: 0, max: 100 } } } })"
                        class="h-full"
                    >
                        <canvas role="img" aria-label="Season goal completion by runner" x-ref="canvas" class="h-full w-full"></canvas>
                    </div>
                </div>
            </flux:card>
            <flux:card class="space-y-4">
                <h2 class="club-heading">Your goals</h2>
                <form wire:submit="updateGoals" class="space-y-4">
                    <flux:input
                        type="number"
                        step="0.1"
                        name="openSeasonTarget"
                        label="Open season target (km)"
                        wire:model="openSeasonTarget"
                    />
                    <flux:input
                        type="number"
                        step="0.1"
                        name="closedSeasonTarget"
                        label="Closed season target (km)"
                        wire:model="closedSeasonTarget"
                    />
                    <flux:button data-club-action="primary" variant="primary" type="submit" class="w-full">Save goals</flux:button>
                </form>
            </flux:card>
        @endif
    </div>
</div>
