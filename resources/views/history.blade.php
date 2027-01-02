<x-layouts::app :title="__('Yearly history')">
    <div class="club">
        <header class="club-track">
            <h1 class="club-title">Yearly history</h1>
            <p class="mt-3 max-w-3/4 text-emerald-100 sm:max-w-1/2">Your runs from completed calendar years, grouped by season.</p>
        </header>

        <a class="inline-flex min-h-11 items-center justify-self-start font-semibold underline" href="{{ route('dashboard', ['view' => 'runs']) }}">
            View my runs by date
        </a>

        @forelse ($years as $year => $summary)
            <flux:card class="space-y-5">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-3xl font-bold tracking-tight">{{ $year }}</h2>
                    <p class="text-lg font-semibold">{{ $summary['distance'] }} km · {{ $summary['count'] }} {{ Str::plural('run', $summary['count']) }}</p>
                </div>
                <p class="flex flex-wrap gap-x-6 gap-y-1 text-sm text-(--club-muted)">
                    <span>Longest run {{ $summary['longest'] }} km</span>
                    <span>Average run {{ $summary['average'] }} km</span>
                </p>

                <div class="grid gap-4 md:grid-cols-2">
                    @foreach ($summary['seasons'] as $season)
                        <section class="rounded-2xl bg-(--club-soft) p-4 sm:p-5">
                            <h3 class="flex flex-wrap items-center justify-between gap-2 font-bold">
                                {{ $season['label'] }}
                                <span class="club-kicker">{{ $season['months'] }}</span>
                            </h3>
                            @if ($season['count'])
                                <p class="mt-3 text-3xl font-bold tracking-tight">{{ $season['distance'] }} km</p>
                                <dl class="mt-4 space-y-2 text-sm">
                                    @foreach (['Runs' => $season['count'], 'Longest run' => $season['longest'].' km', 'Average run' => $season['average'].' km'] as $label => $value)
                                        <div class="flex flex-wrap justify-between gap-2">
                                            <dt class="text-(--club-muted)">{{ $label }}</dt>
                                            <dd class="font-semibold">{{ $value }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @else
                                <p class="mt-3 text-(--club-muted)">No runs logged this season.</p>
                            @endif
                        </section>
                    @endforeach
                </div>
            </flux:card>
        @empty
            <flux:card class="space-y-2">
                <h2 class="club-heading">No past runs yet</h2>
                <p>Years with logged runs appear here once the calendar year ends.</p>
            </flux:card>
        @endforelse

        <p class="text-sm leading-relaxed text-(--club-muted)">
            Past goals, completion percentages and rankings are unavailable because goals were not saved by year.
        </p>
    </div>
</x-layouts::app>
