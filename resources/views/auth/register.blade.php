@extends('layouts.app')

@section('title', 'Create account — TenMin 3D Studio')

@section('content')
<div class="relative flex min-h-screen flex-col overflow-hidden bg-[#060b16] text-slate-100" style="background-color: var(--wb-void, #060b16);">
    <canvas id="wb-scene-3d" data-scene-mode="dashboard" class="pointer-events-none fixed inset-0 z-0 h-full w-full opacity-75" aria-hidden="true"></canvas>
    <div class="pointer-events-none fixed inset-0 z-[1]" style="background: radial-gradient(circle at 50% 40%, rgba(6,11,22,0.22), rgba(4,8,18,0.88) 80%);"></div>

    <header class="relative z-20 mx-auto flex w-full max-w-6xl items-center justify-between px-6 py-5">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-semibold text-white">
            <span class="h-2.5 w-2.5 rounded-full" style="background: var(--wb-accent-a); box-shadow: 0 0 14px var(--wb-accent-a);"></span>
            TenMin
        </a>
        <a href="{{ route('login') }}" class="rounded-full border border-white/20 bg-white/10 px-4 py-1.5 text-sm font-medium text-white hover:border-white/40">Sign in</a>
    </header>

    <main class="spatial-stage relative z-10 flex flex-1 items-center justify-center px-6 py-12">
        <div data-tilt-card data-tilt-strength="5" class="tilt-card glass-panel glow-ring w-full max-w-md rounded-3xl p-8">
            <div class="tilt-depth-1">
                <h1 class="gradient-title text-3xl font-semibold tracking-tight">Create account</h1>
                <p class="mt-2 text-sm text-slate-300">Your websites and payment keys stay private to your account.</p>

                <form method="POST" action="{{ route('register.store') }}" class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="name" class="mb-1.5 block text-xs font-medium text-slate-300">Full name</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name" class="w-full rounded-xl border border-white/15 bg-black/40 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400/70" />
                    </div>
                    <div>
                        <label for="email" class="mb-1.5 block text-xs font-medium text-slate-300">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="w-full rounded-xl border border-white/15 bg-black/40 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400/70" />
                    </div>
                    <div>
                        <label for="password" class="mb-1.5 block text-xs font-medium text-slate-300">Password</label>
                        <input id="password" name="password" type="password" required autocomplete="new-password" class="w-full rounded-xl border border-white/15 bg-black/40 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400/70" />
                        <p class="mt-1 text-[11px] text-slate-400">At least 8 characters with uppercase, lowercase, and a number.</p>
                    </div>
                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-xs font-medium text-slate-300">Confirm password</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="w-full rounded-xl border border-white/15 bg-black/40 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400/70" />
                    </div>

                    @if ($errors->any())
                        <p class="rounded-lg border border-rose-400/35 bg-rose-400/10 px-3 py-2 text-xs font-medium text-rose-200">{{ $errors->first() }}</p>
                    @endif

                    <button type="submit" class="w-full rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-950 transition hover:brightness-110" style="background: linear-gradient(110deg, var(--wb-accent-a), var(--wb-accent-b));">
                        Create account
                    </button>
                </form>

                <p class="mt-6 text-center text-xs text-slate-400">
                    Already have an account? <a href="{{ route('login') }}" class="font-medium text-sky-300 hover:underline">Sign in</a>
                </p>
            </div>
        </div>
    </main>
</div>
@endsection
