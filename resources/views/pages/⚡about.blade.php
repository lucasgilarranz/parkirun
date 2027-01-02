<?php

use Livewire\Component;

new #[\Livewire\Attributes\Layout('layouts.public')] class extends Component
{
};
?>

<div class="club">
    <header class="club-track">
        <h1 class="club-title max-w-4/5">About ParkiRun</h1>
        <p class="mt-3 max-w-3/4 text-base leading-relaxed text-emerald-100 sm:max-w-1/2">
            ParkiRun is a season-long running challenge built around personal goals. It currently runs head-to-head, with room to grow.
        </p>
    </header>

    <flux:card class="space-y-5">
        <h2 class="club-heading">How it works</h2>
        <ol class="grid gap-5 md:grid-cols-3">
            <li class="flex items-start gap-3 md:flex-col">
                <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center rounded-full bg-[#ffac89] font-bold text-[#123f35]">1</span>
                <p class="leading-relaxed">Choose your personal distance goal for the season and log your runs manually.</p>
            </li>
            <li class="flex items-start gap-3 md:flex-col">
                <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center rounded-full bg-[#ffac89] font-bold text-[#123f35]">2</span>
                <p class="leading-relaxed">Each run belongs to the season when it took place. Only runs from the current season count toward the current standings.</p>
            </li>
            <li class="flex items-start gap-3 md:flex-col">
                <span aria-hidden="true" class="grid size-8 shrink-0 place-items-center rounded-full bg-[#ffac89] font-bold text-[#123f35]">3</span>
                <p class="leading-relaxed">The leaderboard ranks runners by the percentage of their goal completed, not raw distance. Progress resets at the start of each season.</p>
            </li>
        </ol>
    </flux:card>

    <section class="space-y-4">
        <h2 class="club-heading">Stats breakdown</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <flux:card>
                <flux:icon.calendar-days aria-hidden="true" class="mb-3 size-10 rounded-xl bg-(--club-soft) p-2" />
                <p class="leading-relaxed text-(--club-muted)"><strong class="text-(--club-ink)">Consistency</strong> shows how regularly each runner logs runs.</p>
            </flux:card>
            <flux:card>
                <flux:icon.flag aria-hidden="true" class="mb-3 size-10 rounded-xl bg-(--club-soft) p-2" />
                <p class="leading-relaxed text-(--club-muted)"><strong class="text-(--club-ink)">Total Distance</strong> reflects overall progress against the season goal.</p>
            </flux:card>
            <flux:card>
                <flux:icon.chart-bar aria-hidden="true" class="mb-3 size-10 rounded-xl bg-(--club-soft) p-2" />
                <p class="leading-relaxed text-(--club-muted)"><strong class="text-(--club-ink)">Average Distance</strong> highlights typical effort per run.</p>
            </flux:card>
            <flux:card>
                <flux:icon.trophy aria-hidden="true" class="mb-3 size-10 rounded-xl bg-(--club-soft) p-2" />
                <p class="leading-relaxed text-(--club-muted)"><strong class="text-(--club-ink)">Longest Run</strong> captures each runner’s peak distance.</p>
            </flux:card>
            <flux:card>
                <flux:icon.fire aria-hidden="true" class="mb-3 size-10 rounded-xl bg-(--club-soft) p-2" />
                <p class="leading-relaxed text-(--club-muted)"><strong class="text-(--club-ink)">Streak (2dg)</strong> tracks consistent training with a short 2-day gap (2dg) allowed.</p>
            </flux:card>
            <flux:card>
                <flux:icon.bolt aria-hidden="true" class="mb-3 size-10 rounded-xl bg-(--club-soft) p-2" />
                <p class="leading-relaxed text-(--club-muted)"><strong class="text-(--club-ink)">Training Density</strong> compares your average distance per week across the full season with the weekly distance needed to reach your season goal.</p>
            </flux:card>
        </div>
    </section>
</div>
