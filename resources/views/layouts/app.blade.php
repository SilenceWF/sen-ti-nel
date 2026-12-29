<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen">
    @php
        $me = auth()->user();
        $tabs = [];
        if ($me->worksAtGate()) {
            $tabs[] = ['gate', __('gate.nav.gate'), 'gate*', 'truck'];
        }
        $tabs[] = ['onsite', __('gate.nav.onsite'), 'onsite', 'map-pin'];
        $tabs[] = ['log', __('gate.nav.log'), 'log*', 'scroll-text'];
        if ($me->hasRole('admin', 'auditor')) {
            $tabs[] = ['admin.index', __('ui.nav.admin'), 'admin.*', 'settings'];
        }
        // The loading list is wide.
        $width = request()->routeIs('gate', 'log') ? 'max-w-[1600px]' : 'max-w-[1100px]';
    @endphp
    <header class="bg-header text-white">
        <div class="mx-auto flex {{ $width }} flex-wrap items-center gap-x-4 gap-y-2 px-4 pt-3.5 sm:px-6">
            <a href="{{ route('home') }}" class="me-2 flex items-center">@include('partials.logo', ['size' => 'h-9'])</a>

            <div class="ms-auto flex items-center gap-2">
                @include('partials.theme-toggle')
                @include('partials.locale')
                <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape="open = false">
                    <button type="button" @click="open = !open" class="flex items-center gap-2 rounded-xl px-1.5 py-1 hover:bg-white/10" :aria-expanded="open">
                        <span class="avatar !bg-white/90 !text-[#3a1838]">{{ $me->initials() }}</span>
                        <span class="hidden max-w-40 truncate text-sm font-bold lg:inline">{{ $me->name }}</span>
                    </button>
                    <div x-show="open" x-cloak x-transition.opacity class="absolute end-0 z-30 mt-2 w-60 rounded-2xl border border-line bg-surface p-2 text-ink shadow-xl">
                        <div class="px-3 py-2">
                            <div class="truncate font-bold">{{ $me->name }}</div>
                            <div class="truncate text-sm text-muted">{{ $me->email }}</div>
                            <div class="mt-1 text-xs font-bold text-muted">{{ __('ui.roles.'.$me->role) }}</div>
                        </div>
                        <a href="{{ route('profile') }}" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 font-semibold hover:bg-soft">{!! icon_svg('user-round', 'size-4') !!}{{ __('ui.nav.profile') }}</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-start font-semibold hover:bg-soft">{!! icon_svg('log-out', 'size-4') !!}{{ __('ui.nav.logout') }}</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <nav class="mx-auto mt-3 flex {{ $width }} gap-1 overflow-x-auto px-4 sm:px-6" aria-label="{{ __('ui.nav.main') }}">
            @foreach ($tabs as [$route, $label, $pattern, $icon])
                @php($on = request()->routeIs($pattern))
                <a href="{{ route($route) }}" @class(['flex flex-none items-center gap-2 rounded-t-xl px-4 py-3 text-[15px] font-bold', 'bg-canvas text-ink' => $on, 'text-white/80 hover:text-white' => ! $on]) @if ($on) aria-current="page" @endif>
                    {!! icon_svg($icon, 'size-4') !!}{{ $label }}
                </a>
            @endforeach
        </nav>
    </header>

    <main class="mx-auto {{ $width }} px-4 py-6 sm:px-6 sm:py-8">
        @include('partials.flash')
        @yield('content')
    </main>

    <footer class="mx-auto {{ $width }} px-4 pb-10 text-sm text-muted sm:px-6">
        {{ setting('company.legal_name', setting('company.name')) }}@if (setting('company.frameworks')) · {{ loc(setting('company.frameworks')) }}@endif
        · <a class="underline" href="{{ route('privacy') }}">{{ __('ui.privacy.title') }}</a>
    </footer>
    @stack('scripts')
</body>
</html>
