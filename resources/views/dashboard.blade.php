@extends('layouts.app')

@section('title', 'My Sites — TenMin 3D Studio')

@section('content')
<div
    class="relative min-h-screen overflow-x-hidden bg-[#060b16] text-slate-100"
    style="background-color: var(--wb-void, #060b16);"
>
    {{-- Live WebGL 3D scene backdrop --}}
    <canvas
        id="wb-scene-3d"
        data-scene-mode="dashboard"
        class="pointer-events-none fixed inset-0 z-0 h-full w-full opacity-80"
        aria-hidden="true"
    ></canvas>
    <div
        class="pointer-events-none fixed inset-0 z-[1]"
        style="background: radial-gradient(circle at 50% 25%, rgba(6, 11, 22, 0.25) 0%, rgba(4, 8, 18, 0.72) 70%, rgba(4, 8, 18, 0.92) 100%);"
    ></div>

    <header class="sticky top-0 z-30 border-b border-white/10 bg-[#060b16]/55 backdrop-blur-xl">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-semibold tracking-tight text-white">
                <span class="h-2.5 w-2.5 rounded-full" style="background: var(--wb-accent-a); box-shadow: 0 0 14px var(--wb-accent-a);"></span>
                TenMin
            </a>
            <div class="flex items-center gap-3">
                <a href="{{ route('sdlc.index') }}" class="rounded-full border border-sky-400/35 bg-sky-400/10 px-3.5 py-1.5 text-sm text-sky-200 transition hover:bg-sky-400/20">7-Phase SDLC</a>
                <a href="{{ route('home') }}" class="rounded-full border border-white/15 px-3.5 py-1.5 text-sm text-slate-300 transition hover:border-white/35 hover:text-white">3D Studio</a>
                <a href="{{ route('account') }}" class="rounded-full border border-white/15 px-3.5 py-1.5 text-sm text-slate-300 transition hover:border-white/35 hover:text-white">Account</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-full border border-white/15 px-3.5 py-1.5 text-sm text-slate-300 transition hover:border-rose-400/50 hover:text-rose-200">Log out</button>
                </form>
                <a
                    href="{{ route('home') }}"
                    class="rounded-full px-4 py-1.5 text-sm font-semibold text-slate-950 transition hover:brightness-110"
                    style="background: linear-gradient(110deg, var(--wb-accent-a), var(--wb-accent-b));"
                >
                    New website
                </a>
            </div>
        </div>
    </header>

    <main class="relative z-10 mx-auto max-w-6xl space-y-12 px-6 py-12">
        @if (session('status'))
            <div class="glass-panel rounded-xl border-sky-400/40 px-4 py-3 text-sm font-medium text-sky-200">
                {{ session('status') }}
            </div>
        @endif

        <section>
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="gradient-title text-4xl font-semibold tracking-tight">Your websites</h1>
                    <p class="mt-2 text-sm text-slate-300">{{ $sites->count() }} {{ Str::plural('site', $sites->count()) }} stored in SQLite and ready to launch.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <span class="glass-panel rounded-full px-3.5 py-1.5 text-xs text-sky-200">
                        AI: {{ $aiStatus['configured'] ? strtoupper($aiStatus['provider']).' · '.$aiStatus['model'] : 'Local Template' }}
                    </span>
                    <span class="glass-panel rounded-full px-3.5 py-1.5 text-xs text-slate-200">
                        {{ $sites->where('status', 'published')->count() }} Live
                    </span>
                    <span class="glass-panel rounded-full px-3.5 py-1.5 text-xs text-slate-300">
                        {{ $sites->where('status', 'draft')->count() }} Draft
                    </span>
                </div>
            </div>

            @if ($sites->isEmpty())
                <div class="spatial-stage">
                    <div data-tilt-card data-tilt-strength="6" class="tilt-card glass-panel glow-ring rounded-3xl p-14 text-center">
                        <div class="tilt-depth-2 mx-auto mb-6 flex h-16 w-24 items-center justify-center rounded-xl border border-white/20 bg-white/5" style="transform: rotateX(18deg) rotateY(-18deg); box-shadow: 0 20px 40px -12px var(--wb-accent-a);">
                            <span class="h-2.5 w-10 rounded-full" style="background: var(--wb-accent-a);"></span>
                        </div>
                        <p class="tilt-depth-1 text-lg font-semibold text-white">No websites yet</p>
                        <p class="tilt-depth-1 mx-auto mt-2 max-w-md text-sm text-slate-300">Launch your first 3D-ready website from a single sentence in the vibe studio.</p>
                        <a
                            href="{{ route('home') }}"
                            class="tilt-depth-1 mt-6 inline-flex items-center rounded-xl px-5 py-2.5 text-sm font-semibold text-slate-950 transition hover:brightness-110"
                            style="background: linear-gradient(110deg, var(--wb-accent-a), var(--wb-accent-b));"
                        >
                            Build a website
                        </a>
                    </div>
                </div>
            @else
                <div class="spatial-stage grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($sites as $site)
                        @php $accent = $site->draft_document['theme']['accent'] ?? '#38bdf8'; @endphp
                        <article data-tilt-card data-tilt-strength="11" class="tilt-card glass-panel flex flex-col justify-between rounded-2xl p-5">
                            <div>
                                <div class="tilt-depth-2 mb-4 flex h-24 flex-col justify-between rounded-xl border border-white/15 p-3" style="background: linear-gradient(135deg, rgba(15,23,42,0.88), rgba(30,41,59,0.5)); box-shadow: inset 0 1px 0 rgba(255,255,255,0.12);">
                                    <div class="flex items-center justify-between">
                                        <span class="flex items-center gap-2">
                                            <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $accent }}; box-shadow: 0 0 12px {{ $accent }};"></span>
                                            <span class="text-xs font-medium text-white/90">{{ $site->category }}</span>
                                        </span>
                                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-medium {{ $site->status === 'published' ? 'bg-emerald-400/20 text-emerald-200 ring-1 ring-emerald-400/40' : 'bg-white/10 text-slate-300 ring-1 ring-white/15' }}">
                                            {{ $site->status === 'published' ? 'Live' : 'Draft' }}
                                        </span>
                                    </div>
                                    <div class="space-y-1.5">
                                        <span class="block h-2 w-4/5 rounded-sm bg-white/75"></span>
                                        <span class="block h-1.5 w-3/5 rounded-sm bg-white/30"></span>
                                    </div>
                                </div>

                                <div class="tilt-depth-1">
                                    <h2 class="text-lg font-semibold text-white">{{ $site->name }}</h2>
                                    <p class="mt-1 text-xs text-slate-400">/sites/{{ $site->slug }}</p>
                                    <p class="mt-1 text-xs text-slate-300">
                                        {{ $site->revisions_count }} {{ Str::plural('rev', $site->revisions_count) }} ·
                                        {{ $site->ai_jobs_count }} AI ·
                                        {{ $site->form_submissions_count }} {{ Str::plural('msg', $site->form_submissions_count) }}
                                    </p>
                                </div>
                            </div>

                            <div class="tilt-depth-1 mt-5 flex items-center gap-2 border-t border-white/10 pt-4">
                                <a
                                    href="{{ route('sites.editor', $site) }}"
                                    class="inline-flex flex-1 items-center justify-center rounded-xl px-3 py-2 text-xs font-semibold text-slate-950 transition hover:brightness-110"
                                    style="background: linear-gradient(110deg, var(--wb-accent-a), var(--wb-accent-b));"
                                >
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('sites.duplicate', $site) }}">
                                    @csrf
                                    <button type="submit" class="rounded-xl border border-white/15 bg-white/5 px-2.5 py-2 text-xs text-slate-200 transition hover:border-white/35">Clone</button>
                                </form>
                                @if ($site->status === 'published')
                                    <a href="{{ route('live.show', $site->slug) }}" target="_blank" class="inline-flex items-center justify-center rounded-xl border border-white/20 bg-white/5 px-3 py-2 text-xs font-medium text-white transition hover:border-white/40">Live</a>
                                @endif
                                <form method="POST" action="{{ route('sites.destroy', $site) }}" onsubmit="return confirm('Delete this site?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-xl border border-white/15 bg-white/5 px-2.5 py-2 text-xs text-slate-300 transition hover:border-rose-400/60 hover:text-rose-200">Delete</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($submissions->isNotEmpty())
            <section class="spatial-stage">
                <h2 class="mb-4 text-2xl font-semibold tracking-tight text-white">Recent contact form messages</h2>
                <div data-tilt-card data-tilt-strength="3" class="tilt-card glass-panel overflow-x-auto rounded-2xl">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-white/10 bg-white/5 text-xs font-semibold text-slate-300">
                            <tr>
                                <th class="px-4 py-3">Site</th>
                                <th class="px-4 py-3">Name</th>
                                <th class="px-4 py-3">Email</th>
                                <th class="px-4 py-3">Message</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            @foreach ($submissions as $sub)
                                <tr class="hover:bg-white/5">
                                    <td class="px-4 py-3 text-xs font-medium text-sky-300">{{ $sub->site?->name ?? 'Deleted' }}</td>
                                    <td class="px-4 py-3 font-medium text-white">{{ $sub->name }}</td>
                                    <td class="px-4 py-3 text-slate-300">{{ $sub->email }}</td>
                                    <td class="max-w-md px-4 py-3 text-slate-200">{{ $sub->message }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </main>
</div>
@endsection
