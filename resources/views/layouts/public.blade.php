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
                    @else
                        <a href="{{ route('dashboard') }}#log-run" class="inline-flex min-h-11 items-center rounded-full bg-(--club-soft) px-4 text-sm font-bold hover:underline">
                            Log a run
                        </a>
                    @endguest
                    <flux:button
                        variant="subtle"
                        class="min-h-11 min-w-11 hover:bg-(--club-soft)"
                        x-data
                        x-on:click="$flux.appearance = $flux.dark ? 'light' : 'dark'"
                        aria-label="Dark mode"
                        x-bind:aria-pressed="$flux.dark ? 'true' : 'false'"
                    >
                        <flux:icon.sun x-show="!$flux.dark" class="size-5" />
                        <flux:icon.moon x-show="$flux.dark" class="size-5" />
                    </flux:button>

                    <flux:dropdown position="bottom" align="end">
                        <flux:button id="public-menu" variant="subtle" aria-label="{{ __('Main menu') }}" class="min-h-11 min-w-11 hover:bg-(--club-soft)">
                            <flux:icon.bars-3 class="size-5" />
                        </flux:button>

                        <flux:menu class="club-menu">
                            <flux:menu.item :href="route('home')" :aria-current="request()->routeIs('home') ? 'page' : null" wire:navigate>
                                Standings
                            </flux:menu.item>
                            @auth
                                <flux:menu.item :href="route('dashboard')" :aria-current="request()->routeIs('dashboard') && request('view') !== 'runs' ? 'page' : null" wire:navigate>
                                    My dashboard
                                </flux:menu.item>
                                <flux:menu.item href="{{ route('dashboard', ['view' => 'runs']) }}" :aria-current="request()->routeIs('dashboard') && request('view') === 'runs' ? 'page' : null">My runs</flux:menu.item>
                                <flux:menu.item :href="route('history')" :aria-current="request()->routeIs('history') ? 'page' : null">
                                    Yearly history
                                </flux:menu.item>
                            @endauth
                            <flux:menu.item :href="route('about')" :aria-current="request()->routeIs('about') ? 'page' : null" wire:navigate>
                                {{ auth()->check() ? 'How to play' : 'About' }}
                            </flux:menu.item>
                            @if (request()->routeIs('home', 'about'))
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
                            @endif
                            <flux:menu.separator />
                            @auth
                                @if (auth()->user()->is_admin)
                                    <flux:menu.item :href="url('/admin')">Admin CMS</flux:menu.item>
                                @endif
                                <flux:menu.item :href="route('profile.edit')" icon="cog"
                                    :aria-current="request()->is('settings/*') ? 'page' : null" wire:navigate>
                                    Settings
                                </flux:menu.item>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle" data-test="logout-button">
                                        Log out
                                    </flux:menu.item>
                                </form>
                            @else
                                <flux:menu.item :href="route('login')" wire:navigate>Log in</flux:menu.item>
                            @endauth
                        </flux:menu>
                    </flux:dropdown>
                </div>
            @endif
        </header>

        <main class="mx-auto w-full max-w-5xl px-4 pb-12 sm:px-6">
            {{ $slot }}
        </main>

        @if (request()->routeIs('home', 'about'))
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
        @endif

        @fluxScripts
    </body>
</html>

