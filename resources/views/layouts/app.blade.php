<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#188b4a">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <title>@yield('title', 'Kofiboss POS')</title>
    <script>window.KofibossServiceWorkerUrl = @json(asset('service-worker.js'));</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen">
    <div x-data="{ menuOpen: false, desktopNavCollapsed: false }" class="min-h-screen">
        <header class="kofi-topbar sticky top-0 z-50 flex h-14 items-center gap-3 px-3 shadow-sm sm:px-5">
            <button type="button" class="kofi-icon-button inline-flex text-2xl xl:hidden"
                :aria-label="menuOpen ? 'Close navigation' : 'Open navigation'" :aria-expanded="menuOpen"
                aria-controls="mobile-navigation" @click.stop="menuOpen = !menuOpen">
                <span class="kofi-menu-icon" :class="menuOpen ? 'is-open' : ''"
                    aria-hidden="true"><span></span><span></span><span></span></span>
            </button>
            <button type="button" class="kofi-icon-button hidden text-2xl xl:inline-flex"
                :aria-label="desktopNavCollapsed ? 'Expand navigation' : 'Collapse navigation'"
                :aria-expanded="!desktopNavCollapsed" aria-controls="desktop-navigation"
                @click.stop="desktopNavCollapsed = !desktopNavCollapsed">
                <span class="kofi-menu-icon" aria-hidden="true"><span></span><span></span><span></span></span>
            </button>
            <a href="{{ route('pos') }}" class="text-lg font-semibold tracking-wide sm:text-xl">Kofi Boss</a>
            <span class="hidden text-white/75 sm:inline">·</span>
            <span class="hidden truncate text-white/90 sm:inline">@yield('page-heading', 'Point of Sale')</span>
            <div class="ml-auto flex items-center gap-2">
                <button id="install-app" type="button" hidden
                    class="rounded-lg bg-white/15 px-3 py-2 text-xs font-semibold text-white hover:bg-white/25">
                    Install desktop app
                </button>
                @if(request()->routeIs('pos'))
                    <label class="hidden items-center gap-2 rounded-lg bg-white/15 px-3 sm:flex">
                        <span aria-hidden="true">⌕</span>
                        <input name="q" @input="$dispatch('pos-search', $event.target.value)" placeholder="Search items"
                            class="w-40 bg-transparent py-2 text-sm text-white placeholder:text-white/70 outline-none">
                    </label>
                @endif
                <span class="hidden text-sm sm:inline">{{ auth()->user()->name }}</span>
                <span class="rounded-full bg-white/20 px-2.5 py-1 text-xs uppercase">{{ auth()->user()->is_manager ? 'Manager' : auth()->user()->role }}</span>
            </div>
        </header>
        <div class="flex min-h-[calc(100vh-3.5rem)]">
            <aside id="desktop-navigation" class="hidden shrink-0 flex-col border-r border-kofi-line bg-white transition-[width] duration-200 ease-in-out xl:flex"
                :class="desktopNavCollapsed ? 'xl:w-20' : 'xl:w-60'">
                <div class="kofi-topbar px-5 py-5">
                    <div x-show="!desktopNavCollapsed">
                        <div class="text-lg font-semibold">{{ ucfirst(auth()->user()->role) }}</div>
                        <div class="mt-1 text-sm text-white/90">{{ auth()->user()->name }}</div>
                        <div class="text-sm text-white/85">Kofi Boss · Single Branch</div>
                    </div>
                    <div x-show="desktopNavCollapsed" x-cloak class="text-center text-lg font-bold" aria-label="Kofi Boss">KB</div>
                </div>
                @include('layouts.partials.navigation-links')
                <div class="border-t border-kofi-line p-4 text-xs text-kofi-muted" :class="desktopNavCollapsed ? 'xl:hidden' : ''">Kofiboss POS · v1.0</div>
                <form method="POST" action="{{ route('logout') }}" class="border-t border-kofi-line p-3">
                    @csrf
                    <button class="kofi-nav-item w-full text-left text-rose-700"
                        :class="desktopNavCollapsed ? 'xl:justify-center xl:gap-0 xl:px-2' : ''"
                        aria-label="Log out" title="Log out">⇥ <span :class="desktopNavCollapsed ? 'xl:hidden' : ''">Log out</span></button>
                </form>
            </aside>

            <div id="mobile-navigation" x-show="menuOpen" x-cloak
                x-transition:enter="transition-opacity ease-out duration-200" x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100" x-transition:leave="transition-opacity ease-in duration-150"
                x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                class="fixed inset-x-0 bottom-0 top-14 z-40 bg-slate-950/45 xl:hidden" @click="menuOpen = false"
                @keydown.escape.window="menuOpen = false">
                <aside @click.stop
                    class="flex h-full w-[min(84vw,320px)] flex-col bg-white shadow-2xl transition-transform duration-200 ease-out"
                    :class="menuOpen ? 'translate-x-0' : '-translate-x-full'">
                        <div class="kofi-topbar flex items-start justify-between gap-3 px-5 py-5">
                            <div>
                                <div class="text-lg font-semibold">{{ ucfirst(auth()->user()->role) }}</div>
                                <div class="mt-1 text-sm text-white/90">{{ auth()->user()->name }}</div>
                                <div class="text-sm text-white/85">Kofi Boss · Single Branch</div>
                            </div>
                            <button type="button" class="kofi-icon-button inline-flex shrink-0 text-2xl xl:hidden"
                                aria-label="Close navigation" @click.stop="menuOpen = false">×</button>
                    </div>
                    @include('layouts.partials.navigation-links')
                    <div class="border-t border-kofi-line p-4 text-xs text-kofi-muted">Kofiboss POS · v1.0</div>
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-kofi-line p-3">
                        @csrf
                        <button class="kofi-nav-item w-full text-left text-rose-700">⇥ <span>Log out</span></button>
                    </form>
                </aside>
            </div>

            <main
                class="kofi-content-reveal min-w-0 flex-1 overflow-x-hidden {{ request()->routeIs('pos') ? '' : 'p-4 md:p-8' }}">
                @if(session('success'))
                    <div class="m-4 mb-0 rounded-xl bg-emerald-100 px-4 py-3 text-emerald-800 md:mx-8">
                        {{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="m-4 mb-0 rounded-xl bg-rose-100 px-4 py-3 text-rose-800 md:mx-8">
                        @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>@endforeach
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>

</html>