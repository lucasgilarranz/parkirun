<?php

use App\Services\SeasonStatsService;
use Livewire\Component;

new #[\Livewire\Attributes\Layout('layouts.public')] class extends Component
{
    public string $seasonLabel = '';
    public string $seasonRange = '';
    public array $players = [];
    public array $barChart = [];
    public array $radarChart = [];

    public function mount(SeasonStatsService $statsService): void
    {
        $season = $statsService->currentSeason();
        $year = now()->year;

        $stats = $statsService->seasonStats($season, $year);

        $this->seasonLabel = $stats['season']->label();
        $this->seasonRange = $stats['range']['start']->format('M j').' - '.$stats['range']['end']->format('M j');
        $this->players = $stats['players'];

        $this->barChart = [
            'labels' => collect($stats['players'])->pluck('name')->values()->all(),
            'datasets' => [
                [
                    'label' => 'Completion %',
                    'data' => collect($stats['players'])->pluck('completion_percentage')->values()->all(),
                    'backgroundColor' => ['#18765e', '#c34b2b'],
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

        $this->radarChart = [
            'labels' => $stats['radar']['labels'],
            'datasets' => collect($stats['radar']['datasets'])->map(function (array $dataset, int $index) {
                $palette = [
                    ['#18765e', 'rgba(24, 118, 94, 0.2)'],
                    ['#c34b2b', 'rgba(195, 75, 43, 0.2)'],
                ];
                $colors = $palette[$index] ?? ['#64748b', 'rgba(100, 116, 139, 0.2)'];

                return [
                    'label' => $dataset['label'],
                    'data' => $dataset['data'],
                    'borderColor' => $colors[0],
                    'backgroundColor' => $colors[1],
                    'pointBackgroundColor' => $colors[0],
                ];
            })->values()->all(),
        ];
    }
};
?>

<div class="club">
    <section class="club-track">
        <p class="flex items-center gap-2 text-sm font-semibold">
            <span class="size-2.5 rounded-full bg-[#ff926e]" aria-hidden="true"></span>
            {{ $seasonLabel }}
        </p>
        <h1 class="club-title my-2 max-w-4/5">Club standings</h1>
        <p class="text-sm text-emerald-100">{{ $seasonRange }}</p>
    </section>

    <ol class="grid gap-4 sm:grid-cols-2" aria-label="Season leaderboard">
        @forelse ($players as $player)
            <li class="min-w-0">
                <flux:card class="h-full space-y-4">
                    <div class="flex items-center gap-3">
                        <span @class([
                            'grid size-10 shrink-0 place-items-center rounded-full text-lg font-bold',
                            'bg-[#ffac89] text-[#123f35]' => $loop->first,
                            'bg-(--club-soft)' => ! $loop->first,
                        ])><span class="sr-only">Rank </span>{{ $player['rank'] }}</span>
                        <h2 class="club-heading">{{ $player['name'] }}</h2>
                    </div>
                    <p class="text-4xl font-bold tracking-tight">
                        {{ $player['completion_percentage'] }}% <span class="text-sm font-medium tracking-normal text-(--club-muted)">complete</span>
                    </p>
                    <div aria-hidden="true" class="h-2 overflow-hidden rounded-full bg-(--club-soft)">
                        <div class="h-full rounded-full bg-[#18765e] dark:bg-emerald-300" style="width: {{ min(100, max(0, $player['completion_percentage'])) }}%"></div>
                    </div>
                    <div class="flex flex-wrap justify-between gap-2 text-sm">
                        <strong>{{ $player['total_km'] }} km run</strong>
                        <span class="text-(--club-muted)">Goal {{ $player['target_km'] }} km</span>
                    </div>
                </flux:card>
            </li>
        @empty
            <li>No runners yet.</li>
        @endforelse
    </ol>

    <div class="grid gap-5 md:grid-cols-2">
        <flux:card class="space-y-3">
            <h2 class="club-heading">Season progress</h2>
            <p class="text-sm text-(--club-muted)">The line marks how much of the season has passed.</p>
            <div class="h-56">
                <div
                    wire:ignore
                    x-data="chart({ type: 'bar', data: @js($barChart), options: { indexAxis: 'y', scales: { x: { min: 0, max: 100 } } } })"
                    class="h-full"
                >
                    <canvas role="img" aria-label="Goal completion by runner, detailed in the standings above" x-ref="canvas" class="h-full w-full"></canvas>
                </div>
            </div>
        </flux:card>

        <flux:card class="space-y-3">
            <h2 class="club-heading">Performance radar</h2>
            <p class="text-sm text-(--club-muted)">Relative scores from 0 to 100</p>
            <div class="h-56">
                <div
                    wire:ignore
                    x-data="chart({ type: 'radar', data: @js($radarChart), options: { scales: { r: { min: 0, max: 100, ticks: { display: false }, grid: { color: 'rgba(148, 163, 184, 0.2)' }, angleLines: { color: 'rgba(148, 163, 184, 0.5)' } } } } })"
                    class="h-full"
                >
                    <canvas role="img" aria-label="Six relative training scores per runner" x-ref="canvas" class="h-full w-full"></canvas>
                </div>
            </div>
        </flux:card>
    </div>

    <flux:card class="space-y-4">
        <h2 class="club-heading">Season stats</h2>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($players as $player)
                <div class="rounded-2xl bg-(--club-soft) p-4 text-sm">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <flux:heading size="sm">{{ $player['name'] }}</flux:heading>
                    </div>
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center justify-between gap-x-2">
                            <span>Consistency (active days)</span>
                            <span class="font-semibold">{{ $player['active_days'] }}</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-x-2">
                            <span>Longest run</span>
                            <span class="font-semibold">{{ $player['longest_run'] }} km</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-x-2">
                            <span>Average distance</span>
                            <span class="font-semibold">{{ $player['avg_distance'] }} km</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-x-2">
                            <span>Longest streak (2dg)</span>
                            <span class="font-semibold">{{ $player['longest_streak_days'] }} {{ Str::plural('day', $player['longest_streak_days']) }}</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-x-2">
                            <span>Training density</span>
                            <span class="font-semibold">{{ $player['training_density_percent'] }}%</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </flux:card>

    <flux:card
        class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
        x-data="{
            deferredPrompt: null,
            standalone () {
                return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
            },
            init () {
                window.addEventListener('beforeinstallprompt', (e) => {
                    e.preventDefault();
                    this.deferredPrompt = e;
                });
            },
            async installOrHelp () {
                if (this.standalone()) {
                    return;
                }
                if (this.deferredPrompt) {
                    this.deferredPrompt.prompt();
                    await this.deferredPrompt.userChoice;
                    this.deferredPrompt = null;

                    return;
                }
                this.$dispatch('open-modal', 'install-pwa');
            },
        }"
        x-show="!standalone()"
        x-cloak
    >
        <div>
            <flux:heading size="sm">Add to your home screen</flux:heading>
            <flux:text class="mt-1 text-sm text-zinc-500">Open ParkiRun from your phone like a regular app.</flux:text>
        </div>
        <flux:button icon="arrow-down-tray" x-on:click="installOrHelp()">
            Add to home screen
        </flux:button>
    </flux:card>

    <flux:modal name="install-pwa" class="max-w-md">
        <flux:heading size="lg">Add to home screen</flux:heading>
        <div class="mt-4 space-y-3 text-sm text-zinc-600 dark:text-zinc-400">
            <p>
                <span class="font-semibold text-zinc-900 dark:text-zinc-100">iPhone or iPad:</span>
                tap the Share button <span class="whitespace-nowrap">(square with an arrow)</span>, then
                <span class="font-semibold text-zinc-900 dark:text-zinc-100">Add to Home Screen</span>.
            </p>
            <p>
                <span class="font-semibold text-zinc-900 dark:text-zinc-100">Android:</span>
                open the browser menu (⋮), then choose
                <span class="font-semibold text-zinc-900 dark:text-zinc-100">Install app</span>
                or
                <span class="font-semibold text-zinc-900 dark:text-zinc-100">Add to Home screen</span>.
            </p>
        </div>
        <div class="mt-6 flex justify-end">
            <flux:modal.close>
                <flux:button variant="primary">Got it</flux:button>
            </flux:modal.close>
        </div>
    </flux:modal>

</div>
