<?php

use Livewire\Component;

new #[\Livewire\Attributes\Layout('layouts.public')] class extends Component
{
};
?>

<div class="flex flex-col gap-6">
    <flux:card class="space-y-3">
        <flux:heading size="lg">About ParkiRun</flux:heading>
        <flux:text>
            ParkiRun is a season-long running challenge built around personal goals. It currently runs head-to-head, with room to grow.
        </flux:text>
    </flux:card>

    <flux:card class="space-y-3">
        <flux:heading size="lg">How it works</flux:heading>
        <div class="space-y-2 text-sm text-zinc-600 dark:text-zinc-300">
            <p>Choose your personal distance goal for the season and log your runs manually.</p>
            <p>Each run belongs to the season when it took place. Only runs from the current season count toward the current standings.</p>
            <p>The leaderboard ranks runners by the percentage of their goal completed, not raw distance. Progress resets at the start of each season.</p>
        </div>
    </flux:card>

    <flux:card class="space-y-3">
        <flux:heading size="lg">Stats breakdown</flux:heading>
        <div class="space-y-2 text-sm text-zinc-600 dark:text-zinc-300">
            <p><strong>Consistency</strong> shows how regularly each runner logs runs.</p>
            <p><strong>Total Distance</strong> reflects overall progress against the season goal.</p>
            <p><strong>Average Distance</strong> highlights typical effort per run.</p>
            <p><strong>Longest Run</strong> captures each runner’s peak distance.</p>
            <p><strong>Streak (2dg)</strong> tracks consistent training with a short 2-day gap (2dg) allowed.</p>
            <p><strong>Training Density</strong> compares your average distance per week across the full season with the weekly distance needed to reach your season goal.</p>
        </div>
    </flux:card>
</div>
