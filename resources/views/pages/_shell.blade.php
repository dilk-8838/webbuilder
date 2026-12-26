@extends('layouts.app')

@section('content')
<div class="relative min-h-screen overflow-x-hidden bg-[#060b16] text-slate-100">
    <canvas id="wb-scene-3d" data-scene-mode="dashboard" class="pointer-events-none fixed inset-0 z-0 h-full w-full opacity-45" aria-hidden="true"></canvas>
    <div class="pointer-events-none fixed inset-0 z-[1]" style="background: radial-gradient(circle at 50% 20%, rgba(56,189,248,0.08), rgba(6,11,22,0.88) 72%);"></div>

    <header class="relative z-20 border-b border-white/10 bg-[#060b16]/75 backdrop-blur-xl">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-5">
            @include('partials.brand-logo', ['logoClass' => 'h-10 w-auto'])
            <nav aria-label="Primary" class="hidden items-center gap-5 text-xs text-slate-300 md:flex">
                <a href="{{ route('pages.features') }}" class="transition hover:text-white {{ request()->routeIs('pages.features') ? 'text-sky-300 font-semibold' : '' }}">Features</a>
                <a href="{{ route('pages.how') }}" class="transition hover:text-white {{ request()->routeIs('pages.how') ? 'text-sky-300 font-semibold' : '' }}">How It Works</a>
                <a href="{{ route('pages.docs') }}" class="transition hover:text-white {{ request()->routeIs('pages.docs') ? 'text-sky-300 font-semibold' : '' }}">Docs</a>
                <a href="{{ route('pages.security') }}" class="transition hover:text-white {{ request()->routeIs('pages.security') ? 'text-sky-300 font-semibold' : '' }}">Security</a>
                <a href="{{ route('pages.changelog') }}" class="transition hover:text-white {{ request()->routeIs('pages.changelog') ? 'text-sky-300 font-semibold' : '' }}">Changelog</a>
            </nav>
            <div class="flex items-center gap-2 text-xs">
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-lg border border-white/15 bg-white/5 px-3 py-1.5 text-slate-200 hover:border-white/35">My Sites</a>
                    <a href="{{ route('sdlc.index') }}" class="rounded-lg px-3 py-1.5 font-semibold text-slate-950" style="background: linear-gradient(110deg, var(--wb-accent-a, #38bdf8), var(--wb-accent-b, #818cf8));">SDLC Studio</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg border border-white/15 bg-white/5 px-3 py-1.5 text-slate-200 hover:border-white/35">Sign in</a>
                    <a href="{{ route('register') }}" class="rounded-lg px-3 py-1.5 font-semibold text-slate-950" style="background: linear-gradient(110deg, var(--wb-accent-a, #38bdf8), var(--wb-accent-b, #818cf8));">Get started</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="relative z-10 mx-auto max-w-5xl px-5 py-14">
        @yield('page_body')
    </main>

    <footer class="relative z-10 border-t border-white/10 bg-[#060b16]/80 backdrop-blur-xl">
        <div class="mx-auto flex max-w-6xl flex-col gap-4 px-5 py-8 text-xs text-slate-400 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <img src="{{ asset('branding/logo-icon.svg') }}" alt="" class="h-6 w-6" />
                <span>TenMin — Seven phases. Real files. Zero black boxes.</span>
            </div>
            <div class="flex flex-wrap gap-4">
                <a href="{{ route('pages.privacy') }}" class="hover:text-white">Privacy</a>
                <a href="{{ route('pages.terms') }}" class="hover:text-white">Terms</a>
                <a href="{{ route('pages.security') }}" class="hover:text-white">Security</a>
                <a href="{{ route('pages.contact') }}" class="hover:text-white">Contact</a>
                <a href="{{ route('sitemap') }}" class="hover:text-white">Sitemap</a>
            </div>
        </div>
    </footer>
</div>
@endsection
