<?php

namespace App\Http\Controllers;

use App\Enums\Season;
use App\Models\Run;
use App\Services\SeasonStatsService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class HistoryController extends Controller
{
    public function __invoke(Request $request, SeasonStatsService $stats): Response
    {
        $years = $request->user()->runs()
            ->where('date', '<', today()->startOfYear()->toDateString())
            ->orderByDesc('date')
            ->get(['date', 'distance_km'])
            ->groupBy(fn (Run $run) => $run->date->year)
            ->map(function (Collection $runs, int $year) use ($stats): array {
                $bySeason = $runs->groupBy(fn (Run $run) => $stats->currentSeason($run->date->toImmutable())->name);
                $seasons = [];

                foreach (Season::cases() as $season) {
                    $range = $stats->seasonRange($season, $year);
                    $seasons[] = [
                        'label' => $season->label(),
                        'months' => $range['start']->format('M').'–'.$range['end']->format('M'),
                        ...$this->summary($bySeason->get($season->name, collect())),
                    ];
                }

                return [...$this->summary($runs), 'seasons' => $seasons];
            });

        return response()->view('history', ['years' => $years])
            ->header('Cache-Control', 'private, no-store');
    }

    /** @return array{distance: float, count: int, longest: float, average: float} */
    private function summary(Collection $runs): array
    {
        return [
            'distance' => round($runs->sum('distance_km'), 2),
            'count' => $runs->count(),
            'longest' => (float) $runs->max('distance_km'),
            'average' => round($runs->avg('distance_km') ?? 0, 2),
        ];
    }
}
