<?php

use App\Services\SeasonStatsService;
use App\Support\RunnerColors;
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
        $this->seasonRange = $stats['range']['start']->format('M j').' - '.$stats['range']['end']->format('M j, Y');
        $this->players = $stats['players'];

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

        $this->radarChart = [
            'labels' => $stats['radar']['labels'],
            'datasets' => collect($stats['radar']['datasets'])->map(function (array $dataset, int $index) {
                // SeasonStatsService emits radar datasets in leaderboard order.
                $color = $this->barChart['datasets'][0]['backgroundColor'][$index];

                return [
                    'label' => $dataset['label'],
                    'data' => $dataset['data'],
                    'borderColor' => $color,
                    'backgroundColor' => $color.'33',
                    'pointBackgroundColor' => $color,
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
        <h1 class="club-title my-2 flex items-center gap-1 sm:gap-2">
            <x-app-logo-icon class="-ml-2 size-11 sm:-ml-3 sm:size-16" />
            <span class="font-black italic tracking-tighter">Parki <span class="text-[#ffac89]">Run</span></span>
            <span class="sr-only">season standings</span>
        </h1>
        <p class="text-sm text-emerald-100">{{ $seasonRange }}</p>
    </section>

    <ol class="grid gap-4 sm:grid-cols-2" aria-label="Season leaderboard">
        @forelse ($players as $player)
            <li class="min-w-0">
                <flux:card class="h-full space-y-4">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-full border-4 text-lg font-bold"
                            style="border-color: {{ $barChart['datasets'][0]['backgroundColor'][$loop->index] }}"><span class="sr-only">Rank </span>{{ $player['rank'] }}</span>
                        <h2 class="club-heading">{{ $player['name'] }}</h2>
                    </div>
                    <p class="text-4xl font-bold tracking-tight">
                        {{ $player['completion_percentage'] }}% <span class="text-sm font-medium tracking-normal text-(--club-muted)">complete</span>
                    </p>
                    <div aria-hidden="true" class="h-2 overflow-hidden rounded-full bg-(--club-soft)">
                        <div class="h-full rounded-full" style="background-color: {{ $barChart['datasets'][0]['backgroundColor'][$loop->index] }}; width: {{ min(100, max(0, $player['completion_percentage'])) }}%"></div>
                    </div>
                    <div class="flex flex-wrap justify-between gap-2 text-sm">
                        <strong>{{ $player['total_km'] }} km run</strong>
                        <span class="text-(--club-muted)">Goal {{ $player['target_km'] }} km</span>
                    </div>
                    <p class="font-semibold">
                        @if ($player['target_km'] > 0)
                            {{ max(0, round($player['target_km'] - $player['total_km'], 2)) }} km left
                        @else
                            No goal set
                        @endif
                    </p>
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
                        <flux:heading size="sm" class="flex items-center gap-2">
                            <span aria-hidden="true" class="size-3 shrink-0 rounded-full" style="background-color: {{ $barChart['datasets'][0]['backgroundColor'][$loop->index] }}"></span>
                            {{ $player['name'] }}
                        </flux:heading>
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

    <x-club-history />
</div>
