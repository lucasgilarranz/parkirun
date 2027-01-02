<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white text-zinc-900 antialiased dark:bg-zinc-950 dark:text-zinc-100">
        <header class="mx-auto flex w-full max-w-5xl items-center justify-between px-4 py-5 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-1 font-semibold sm:gap-2" wire:navigate>
                <x-app-logo-icon class="size-8" />
                <span class="max-sm:sr-only">Parki Run</span>
            </a>
            @if (Route::has('login'))
                <div class="flex items-center gap-1 sm:gap-2">
                    @guest
                        <a href="{{ route('login') }}" wire:navigate
                            class="inline-flex min-h-11 items-center rounded-full bg-[#123f35] px-4 text-sm font-bold text-[#fff9e9] hover:underline dark:bg-[#ffac89] dark:text-[#123f35]">
                            Log in
                        </a>
                    @endguest
                    <flux:button
                        variant="subtle"
                        class="hover:bg-zinc-100 dark:hover:bg-zinc-900"
                        x-data
                        x-on:click="$flux.appearance = $flux.dark ? 'light' : 'dark'"
                        aria-label="Dark mode"
                        x-bind:aria-pressed="$flux.dark ? 'true' : 'false'"
                    >
                        <flux:icon.sun x-show="!$flux.dark" class="size-5" />
                        <flux:icon.moon x-show="$flux.dark" class="size-5" />
                    </flux:button>

                    <flux:dropdown position="bottom" align="end">
                        <flux:button id="public-menu" variant="subtle" aria-label="{{ __('Main menu') }}" class="hover:bg-zinc-100 dark:hover:bg-zinc-900">
                            <flux:icon.bars-3 class="size-5" />
                        </flux:button>

                        <flux:menu class="club-menu">
                        <flux:menu.item :href="route('home')" wire:navigate>
                            Home
                        </flux:menu.item>
                        <flux:menu.item :href="route('about')" wire:navigate>
                            About
                        </flux:menu.item>
                        <flux:menu.item
                            data-install-parki
                            x-data="installParki"
                            x-show="!installed"
                            x-cloak
                            x-on:appinstalled.window="installed = true"
                            x-on:click="installOrHelp"
                            aria-haspopup="dialog"
                        >
                            Install Parki Run
                        </flux:menu.item>
                        <flux:menu.separator />
                        @auth
                            <flux:menu.item :href="route('dashboard')" wire:navigate>
                                Dashboard
                            </flux:menu.item>
                        @else
                            <flux:menu.item :href="route('login')" wire:navigate>
                                Log in
                            </flux:menu.item>
                        @endauth
                        </flux:menu>
                    </flux:dropdown>
                </div>
            @endif
        </header>

        <main class="mx-auto w-full max-w-5xl px-4 pb-12 sm:px-6">
            {{ $slot }}
        </main>

        <dialog
            id="install-pwa"
            aria-labelledby="install-title"
            class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl bg-white p-5 text-zinc-900 backdrop:bg-black/50 dark:bg-zinc-900 dark:text-white"
            x-data
            x-on:close="document.getElementById('public-menu').focus()"
        >
            <h2 id="install-title" class="text-lg font-semibold">Install Parki Run</h2>
            <div class="mt-4 space-y-3 text-sm text-zinc-700 dark:text-zinc-200">
                <p><strong>iPhone or iPad</strong> · Open this page in Safari, tap Share and choose Add to Home Screen. If needed, find it under Edit Actions. Turn on Open as Web App if shown, then tap Add.</p>
                <p><strong>Android</strong> · In Chrome, open the three-dot menu and choose Install app or Add to Home screen. Follow the prompts to finish.</p>
            </div>
            <form method="dialog" class="mt-6 flex justify-end">
                <flux:button type="submit" variant="primary" autofocus>Got it</flux:button>
            </form>
        </dialog>

        @fluxScripts
    </body>
</html>

