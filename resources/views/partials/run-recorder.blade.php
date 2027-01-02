<details wire:ignore x-data="runRecorder" x-cloak
    x-on:toggle="if (!$el.open) pause()"
    x-on:visibilitychange.document="if (document.hidden) pause('Screen hidden. Resume to start a new segment.')"
    x-on:livewire:navigating.document="pause('Navigation interrupted recording.')"
    class="space-y-3 rounded-2xl border border-(--club-line) bg-(--club-card) p-4">
    <summary class="club-heading min-h-11 cursor-pointer leading-[44px]">Measure with GPS</summary>
    <p class="text-sm text-(--club-muted)">
        Start uses your location on this device to estimate distance. No route is saved or sent.
        Keep this page visible and the screen unlocked. Leaving or reloading can lose this recording.
    </p>
    <div x-show="state !== 'idle'" class="flex flex-wrap justify-between gap-2 text-xl font-bold">
        <span x-text="(metres / 1000).toFixed(2) + ' km'"></span>
        <span><span class="sr-only">Elapsed time </span><span x-text="duration"></span></span>
    </div>
    <p role="status" class="text-sm" x-text="signal"></p>
    <p x-show="interrupted" class="text-sm font-semibold">Tracking was interrupted. Missing distance is excluded.</p>
    <div class="flex flex-wrap gap-2">
        <button type="button" data-club-action="primary" x-show="state === 'idle'" x-on:click="start()">Start GPS</button>
        <button type="button" data-club-action="secondary" x-show="state === 'running'" x-on:click="pause()">Pause</button>
        <button type="button" data-club-action="primary" x-show="state === 'paused'" x-on:click="start()">Resume</button>
        <button type="button" data-club-action="primary" x-show="['running','paused'].includes(state)" x-on:click="finish()">Finish</button>
        <button type="button" data-club-action="secondary" x-show="state !== 'idle'" x-on:click="discard()">Discard</button>
    </div>
    <div x-show="state === 'finished'" class="space-y-2">
        <p class="text-sm">Use the form above to save. Only the date and distance are logged. Saving requires a connection.</p>
        <button type="button" data-club-action="secondary" x-show="metres >= 100"
            x-on:click="$wire.$set('runDate', date, false); $wire.$set('runDistance', (metres / 1000).toFixed(1), false); document.getElementById('log-run').focus()">
            Fill form with <span class="ml-1" x-text="(metres / 1000).toFixed(1) + ' km'"></span>
        </button>
    </div>
</details>
