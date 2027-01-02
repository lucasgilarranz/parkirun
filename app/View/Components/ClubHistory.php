<?php

namespace App\View\Components;

use App\Models\Run;
use App\Services\SeasonStatsService;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

class ClubHistory extends Component
{
    public function __construct(private SeasonStatsService $stats) {}

    public function render(): View
    {
        $today = today()->toImmutable();
        $start = $this->stats->seasonRange($this->stats->currentSeason($today), $today->year)['start'];

        $runs = Run::query();
        // PostgreSQL and MySQL store a DATE, while SQLite uses ISO date strings.
        $sqlite = $runs->getConnection()->getDriverName() === 'sqlite';
        $year = $sqlite ? "strftime('%Y', date)" : 'extract(year from date)';
        $month = $sqlite ? "cast(strftime('%m', date) as integer)" : 'extract(month from date)';

        // Do not publish a single runner's total or include it in a yearly subtotal.
        $years = $runs
            ->where('date', '<', $start->toDateString())
            ->selectRaw("$year as run_year, case when $month <= 6 then 1 else 2 end as half_year, sum(distance_km) as km")
            ->groupBy('run_year', 'half_year')
            ->havingRaw('count(distinct user_id) >= 2')
            ->orderByDesc('run_year')->orderBy('half_year')
            ->get()->groupBy('run_year');

        return view('components.club-history', compact('years'));
    }
}
