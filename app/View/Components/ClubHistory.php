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

        // Do not publish a single runner's total or include it in a yearly subtotal.
        $years = Run::query()
            ->where('date', '<', $start->toDateString())
            ->selectRaw("substr(date, 1, 4) as run_year, case when substr(date, 6, 2) <= '06' then 1 else 2 end as half_year, sum(distance_km) as km")
            ->groupBy('run_year', 'half_year')
            ->havingRaw('count(distinct user_id) >= 2')
            ->orderByDesc('run_year')->orderBy('half_year')
            ->get()->groupBy('run_year');

        return view('components.club-history', compact('years'));
    }
}
