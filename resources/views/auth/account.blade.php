@extends('layouts.app')

@section('title', 'Account Security — TenMin 3D Studio')

@section('content')
<div class="relative min-h-screen overflow-x-hidden bg-[#060b16] text-slate-100" style="background-color: var(--wb-void, #060b16);">
    <canvas id="wb-scene-3d" data-scene-mode="dashboard" class="pointer-events-none fixed inset-0 z-0 h-full w-full opacity-75" aria-hidden="true"></canvas>
    <div class="pointer-events-none fixed inset-0 z-[1]" style="background: radial-gradient(circle at 50% 25%, rgba(6,11,22,0.22), rgba(4,8,18,0.9) 82%);"></div>

    <header class="sticky top-0 z-30 border-b border-white/10 bg-[#060b16]/55 backdrop-blur-xl">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-6 py-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-semibold text-white">
                <span class="h-2.5 w-2.5 rounded-full" style="background: var(--wb-accent-a); box-shadow: 0 0 14px var(--wb-accent-a);"></span>
                TenMin
            </a>
            <div class="flex items-center gap-3 text-sm">
                <a href="{{ route('dashboard') }}" class="rounded-full border border-white/15 px-3.5 py-1.5 text-slate-200 hover:border-white/35">My Sites</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-full border border-white/15 px-3.5 py-1.5 text-slate-300 hover:border-rose-400/50 hover:text-rose-200">Log out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="relative z-10 mx-auto max-w-5xl space-y-6 px-6 py-12">
        <div>
            <h1 class="gradient-title text-4xl font-semibold tracking-tight">Account &amp; security</h1>
            <p class="mt-2 text-sm text-slate-300">Signed in as {{ $user->email }} · {{ $siteCount }} {{ Str::plural('website', $siteCount) }} protected by ownership checks.</p>
        </div>

        @if (session('status'))
            <div class="glass-panel rounded-xl border-emerald-400/40 px-4 py-3 text-sm font-medium text-emerald-200">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="glass-panel rounded-xl border-rose-400/40 px-4 py-3 text-sm font-medium text-rose-200">{{ $errors->first() }}</div>
        @endif

        <div class="spatial-stage grid gap-6 md:grid-cols-2">
            {{-- Profile --}}
            <form method="POST" action="{{ route('account.profile') }}" data-tilt-card data-tilt-strength="5" class="tilt-card glass-panel space-y-4 rounded-2xl p-6">
                @csrf
                @method('PATCH')
                <h2 class="text-lg font-semibold text-white">Profile details</h2>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-300">Full name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-xl border border-white/15 bg-black/40 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400/70" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-300">Email</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-xl border border-white/15 bg-black/40 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400/70" />
                </div>
                <button type="submit" class="rounded-xl px-4 py-2 text-sm font-semibold text-slate-950 hover:brightness-110" style="background: linear-gradient(110deg, var(--wb-accent-a), var(--wb-accent-b));">Save profile</button>
            </form>

            {{-- Change Password --}}
            <form method="POST" action="{{ route('account.password') }}" data-tilt-card data-tilt-strength="5" class="tilt-card glass-panel space-y-4 rounded-2xl p-6">
                @csrf
                @method('PATCH')
                <h2 class="text-lg font-semibold text-white">Change password</h2>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-300">Current password</label>
                    <input type="password" name="current_password" required class="w-full rounded-xl border border-white/15 bg-black/40 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400/70" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-300">New password</label>
                    <input type="password" name="password" required class="w-full rounded-xl border border-white/15 bg-black/40 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400/70" />
                </div>
                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-300">Confirm new password</label>
                    <input type="password" name="password_confirmation" required class="w-full rounded-xl border border-white/15 bg-black/40 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400/70" />
                </div>
                <button type="submit" class="rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-semibold text-white hover:border-white/40">Update password</button>
            </form>
        </div>

        {{-- Active protections summary --}}
        <section class="glass-panel rounded-2xl p-6">
            <h2 class="text-base font-semibold text-white">Security protections active</h2>
            <ul class="mt-3 grid gap-2 text-xs text-slate-300 sm:grid-cols-2">
                <li>✓ Bcrypt password hashing &amp; session ID regeneration</li>
                <li>✓ Brute-force login rate limiting (5 attempts/min)</li>
                <li>✓ Strict per-user ownership checks (blocks IDOR)</li>
                <li>✓ Encrypted payment API keys (never sent to browser)</li>
                <li>✓ CSRF tokens on every form &amp; state mutation</li>
                <li>✓ Global CSP, HSTS, X-Frame-Options, nosniff headers</li>
            </ul>
        </section>

        {{-- Danger zone --}}
        <form method="POST" action="{{ route('account.destroy') }}" onsubmit="return confirm('Permanently delete your account and all websites?');" class="glass-panel space-y-3 rounded-2xl border-rose-400/30 p-6">
            @csrf
            @method('DELETE')
            <h2 class="text-base font-semibold text-rose-200">Delete account</h2>
            <p class="text-xs text-slate-300">Permanently removes your account, websites, uploaded files, revisions, and payment integrations.</p>
            <div class="flex flex-wrap gap-3">
                <input type="password" name="password" required placeholder="Enter password to confirm" class="min-w-[220px] flex-1 rounded-xl border border-rose-400/30 bg-black/40 px-3.5 py-2 text-sm text-white outline-none" />
                <button type="submit" class="rounded-xl bg-rose-500/85 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-500">Delete account</button>
            </div>
        </form>
    </main>
</div>
@endsection
