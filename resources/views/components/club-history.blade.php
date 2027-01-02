<flux:card class="space-y-4">
    <h2 class="club-heading">Club history</h2>
    <p class="text-sm text-(--club-muted)">Combined distance for completed seasons with at least two runners. Year totals include only the seasons shown.</p>
    @forelse ($years as $year => $seasons)
        <section class="rounded-2xl bg-(--club-soft) p-4">
            <h3 class="flex flex-wrap justify-between gap-2 font-bold">
                <span>{{ $year }}</span>
                <span>{{ round($seasons->sum('km'), 2) }} km</span>
            </h3>
            <dl class="mt-2 space-y-1 text-sm">
                @foreach ($seasons as $season)
                    <div class="flex flex-wrap justify-between gap-2">
                        <dt>{{ $season->half_year == 1 ? 'Jan–Jun' : 'Jul–Dec' }}</dt>
                        <dd>{{ round($season->km, 2) }} km</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @empty
        <p>No completed group seasons yet.</p>
    @endforelse
</flux:card>
