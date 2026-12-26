@extends('layouts.app')

@section('title', '7-Phase SDLC Studio — TenMin')

@section('content')
<div class="relative min-h-screen overflow-x-hidden bg-[#060b16] text-slate-100" style="background-color: var(--wb-void, #060b16);">
    <canvas id="wb-scene-3d" data-scene-mode="dashboard" class="pointer-events-none fixed inset-0 z-0 h-full w-full opacity-75" aria-hidden="true"></canvas>
    <div class="pointer-events-none fixed inset-0 z-[1]" style="background: radial-gradient(circle at 50% 25%, rgba(6,11,22,0.25), rgba(4,8,18,0.9) 82%);"></div>

    <header class="sticky top-0 z-30 border-b border-white/10 bg-[#060b16]/60 backdrop-blur-xl">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            @include('partials.brand-logo', ['logoClass' => 'h-10 w-auto'])
            <div class="flex items-center gap-3 text-sm">
                <a href="{{ route('dashboard') }}" class="rounded-full border border-white/15 px-3.5 py-1.5 text-slate-200 hover:border-white/35">Quick Sites</a>
                <a href="{{ route('account') }}" class="rounded-full border border-white/15 px-3.5 py-1.5 text-slate-300 hover:border-white/35">Account</a>
            </div>
        </div>
    </header>

    <main class="relative z-10 mx-auto max-w-6xl space-y-10 px-6 py-12">
        <section class="spatial-stage grid gap-8 lg:grid-cols-12 lg:items-start">
            <div class="lg:col-span-5">
                <h1 class="gradient-title text-4xl font-semibold leading-tight tracking-tight">7-Phase SDLC Website Engine</h1>
                <p class="mt-3 text-sm leading-relaxed text-slate-300">
                    Runs real persistent phases: Planning &amp; Scaffold, SRS Requirements, HLD/LLD &amp; Design System, Code Implementation, QA/Security Verification, Secret-Stripped ZIP Delivery, and Ongoing Maintenance.
                </p>
            </div>

            <form method="POST" action="{{ route('sdlc.store') }}" data-tilt-card data-tilt-strength="4" class="tilt-card glass-panel glow-ring space-y-4 rounded-2xl p-6 lg:col-span-7">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-300">Project name (optional)</label>
                        <input name="name" type="text" placeholder="e.g. Harbor Store" class="w-full rounded-xl border border-white/15 bg-black/40 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400/70" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-300">Target stack</label>
                        <select name="stack" class="w-full rounded-xl border border-white/15 bg-black/40 px-3 py-2.5 text-sm text-white outline-none">
                            <option value="" class="bg-slate-900">Auto-select best stack</option>
                            <option value="static-html" class="bg-slate-900">Static HTML / CSS / JS</option>
                            <option value="laravel-sqlite" class="bg-slate-900">Laravel + SQLite + Blade</option>
                            <option value="react-vite" class="bg-slate-900">React + Vite + Tailwind</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-medium text-slate-300">Describe the website you want engineered</label>
                    <textarea name="prompt" rows="3" required placeholder="Build a SaaS booking platform with login, dashboard, Razorpay checkout, and dark modern design..." class="w-full rounded-xl border border-white/15 bg-black/40 px-3.5 py-2.5 text-sm text-white outline-none focus:border-sky-400/70"></textarea>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-3 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="text-slate-400">Mode:</span>
                            <select name="mode" class="rounded-lg border border-white/15 bg-black/40 px-2.5 py-1.5 text-xs text-white">
                                <option value="guided" class="bg-slate-900">Guided (approve key phases)</option>
                                <option value="autonomous" class="bg-slate-900">Autonomous (auto-advance)</option>
                                <option value="manual" class="bg-slate-900">Manual Review (every phase)</option>
                            </select>
                        </div>
                        <div class="flex items-center gap-2">
                            <label for="page_count" class="text-slate-400">Pages:</label>
                            <input id="page_count" name="page_count" type="number" min="1" max="25" placeholder="Auto (1–25)" class="w-28 rounded-lg border border-white/15 bg-black/40 px-2.5 py-1.5 text-xs text-white placeholder-slate-500 outline-none focus:border-sky-400/70" />
                        </div>
                    </div>
                    <button type="submit" class="rounded-xl px-5 py-2.5 text-sm font-semibold text-slate-950 hover:brightness-110" style="background: linear-gradient(110deg, var(--wb-accent-a), var(--wb-accent-b));">
                        Start 7-Phase Build
                    </button>
                </div>
                @if ($errors->any())
                    <p class="text-xs font-medium text-rose-300">{{ $errors->first() }}</p>
                @endif
            </form>
        </section>

        @if (session('status'))
            <div class="glass-panel rounded-xl px-4 py-3 text-sm text-emerald-200">{{ session('status') }}</div>
        @endif

        <section>
            <h2 class="mb-4 text-xl font-semibold text-white">Your SDLC projects ({{ $projects->count() }})</h2>
            @if ($projects->isEmpty())
                <div class="glass-panel rounded-2xl p-10 text-center text-sm text-slate-300">No SDLC projects yet — describe one above to launch Phase 1.</div>
            @else
                <div class="spatial-stage grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($projects as $p)
                        <article data-tilt-card data-tilt-strength="8" class="tilt-card glass-panel flex flex-col justify-between rounded-2xl p-5">
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="rounded-full bg-white/10 px-2.5 py-0.5 text-[10px] font-medium text-sky-200">{{ $p->complexity }}</span>
                                    <span class="text-[11px] font-medium text-slate-300">{{ $p->progress_pct }}%</span>
                                </div>
                                <h3 class="mt-3 text-base font-semibold text-white">{{ $p->name }}</h3>
                                <p class="mt-1 text-xs text-slate-400">{{ $p->selected_stack }} · Phase {{ $p->current_phase }}/7 · {{ $p->mode }}</p>
                                <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-white/10">
                                    <div class="h-full rounded-full" style="width: {{ $p->progress_pct }}%; background: linear-gradient(90deg, var(--wb-accent-a), var(--wb-accent-b));"></div>
                                </div>
                            </div>
                            <div class="mt-5 flex gap-2 border-t border-white/10 pt-3">
                                <a href="{{ route('sdlc.studio', $p) }}" class="flex-1 rounded-xl px-3 py-2 text-center text-xs font-semibold text-slate-950" style="background: linear-gradient(110deg, var(--wb-accent-a), var(--wb-accent-b));">Open Studio</a>
                                <form method="POST" action="{{ route('sdlc.destroy', $p) }}" onsubmit="return confirm('Delete this project and workspace?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-xl border border-white/15 bg-white/5 px-2.5 py-2 text-xs text-slate-300 hover:border-rose-400/50 hover:text-rose-200">Delete</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </main>
</div>
@endsection
