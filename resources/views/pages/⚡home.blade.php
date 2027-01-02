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

    <flux:card class="space-y-3">
        <h2 class="club-heading">Season progress</h2>
        <p class="text-sm text-(--club-muted)">The line marks how much of the season has passed.</p>
        <div style="height: {{ max(84, count($players) * 26 + 48) }}px">
            <div
                wire:ignore
                x-data="chart({ type: 'bar', data: @js($barChart), options: { animation: !matchMedia('(prefers-reduced-motion: reduce)').matches, indexAxis: 'y', scales: { x: { min: 0, max: 100 } } } })"
                class="h-full"
            >
                <canvas role="img" aria-label="Goal completion by runner, detailed in the standings below" x-ref="canvas" class="h-full w-full"></canvas>
            </div>
        </div>
    </flux:card>

    <ol class="grid gap-3" aria-label="Season leaderboard">
        @forelse ($players as $player)
            @php($color = $barChart['datasets'][0]['backgroundColor'][$loop->index])
            <li class="min-w-0 rounded-2xl border border-(--club-line) bg-(--club-card) px-4 py-2">
                <details>
                    <summary class="flex min-h-11 cursor-pointer items-center gap-2 rounded-lg">
                        <span class="grid size-8 shrink-0 place-items-center rounded-full border-4 font-bold" style="border-color: {{ $color }}">
                            <span class="sr-only">Rank </span>{{ $player['rank'] }}
                        </span>
                        <span class="min-w-0 flex-1 font-bold">{{ $player['name'] }}</span>
                        <strong class="text-lg">{{ $player['completion_percentage'] }}%<span class="sr-only"> complete</span></strong>
                        <span class="sr-only">Season stats</span>
                        <flux:icon.chevron-down class="size-4 shrink-0 in-open:rotate-180" aria-hidden="true" />
                    </summary>
                    <div class="my-2 space-y-1 rounded-xl bg-(--club-soft) p-3 text-sm">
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
                </details>
                <div aria-hidden="true" class="my-1 h-2 overflow-hidden rounded-full bg-(--club-soft)">
                    <div class="h-full rounded-full" style="background-color: {{ $color }}; width: {{ min(100, max(0, $player['completion_percentage'])) }}%"></div>
                </div>
                <div class="flex flex-wrap justify-between gap-x-2 pb-1 text-sm">
                    <span>{{ $player['total_km'] }} km run</span>
                    @if ($player['target_km'] > 0)
                        <span>Goal {{ $player['target_km'] }} km</span>
                        <strong>{{ max(0, round($player['target_km'] - $player['total_km'], 2)) }} km left</strong>
                    @else
                        <strong>No goal set</strong>
                    @endif
                </div>
            </li>
        @empty
            <li>No runners yet.</li>
        @endforelse
    </ol>

    <flux:card class="space-y-3">
        <h2 class="club-heading">Performance radar</h2>
        <p class="text-sm text-(--club-muted)">Relative scores from 0 to 100</p>
        <div class="h-56">
            <div
                wire:ignore
                x-data="chart({ type: 'radar', data: @js($radarChart), options: { animation: !matchMedia('(prefers-reduced-motion: reduce)').matches, scales: { r: { min: 0, max: 100, ticks: { display: false }, grid: { color: 'rgba(148, 163, 184, 0.2)' }, angleLines: { color: 'rgba(148, 163, 184, 0.5)' } } } } })"
                class="h-full"
            >
                <canvas role="img" aria-label="Six relative training scores per runner" x-ref="canvas" class="h-full w-full"></canvas>
            </div>
        </div>
    </flux:card>

    <x-club-history />
</div>
