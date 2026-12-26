@extends('pages._shell')

@section('title', 'Features — TenMin')
@section('description', 'What TenMin actually ships today versus planned roadmap capabilities, with transparent status labels.')

@section('page_body')
<div class="space-y-10">
    <div class="space-y-3">
        <p class="text-xs font-semibold uppercase tracking-widest text-sky-300">Capabilities</p>
        <h1 class="text-4xl font-bold tracking-tight text-white">Built transparently: shipped today vs. planned next.</h1>
        <p class="max-w-2xl text-sm text-slate-300">Every item below reflects the actual codebase status. Features awaiting external infrastructure are labeled clearly as Planned.</p>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        @php
            $items = [
                ['title' => '3D Brief & Visual Builder', 'status' => 'Available', 'tone' => 'emerald', 'body' => 'Describe your site or drop a resume/photo (PDF, DOCX, TXT, MD, images) to generate a live preview and edit sections in a 3D WebGL studio.'],
                ['title' => 'Pluggable AI Adapter', 'status' => 'Available', 'tone' => 'emerald', 'body' => 'Modular AiClient supporting NVIDIA NIM (default nemotron-3.5-lightning-30b-a3b), OpenAI, and Gemini via environment config with deterministic fallback.'],
                ['title' => '7-Phase SDLC Orchestration Engine', 'status' => 'Available', 'tone' => 'emerald', 'body' => 'Creates isolated project workspaces, SRS traceability matrices, HLD/LLD docs, real source files, QA reports, checkpoints, and secret-stripped ZIP exports.'],
                ['title' => 'Automatic Branding & README', 'status' => 'Available', 'tone' => 'emerald', 'body' => 'Generates coherent SVG logos, favicons, palettes, typography, guidelines, and project-accurate README.md files with single-element regeneration.'],
                ['title' => 'Account Auth & Security Scanner', 'status' => 'Available', 'tone' => 'emerald', 'body' => 'Session login, 5/min lockout, bcrypt hashing, IDOR ownership checks, CSP/HSTS headers, and a 0–100 site security scanner with 1-click auto-fix.'],
                ['title' => 'Non-Blocking Payments Setup', 'status' => 'Available', 'tone' => 'emerald', 'body' => 'Add Razorpay, Stripe, or PayPal in pending_keys mode so builds never stall. Live order API is wired for Razorpay; encrypted key storage is active.'],
                ['title' => 'Tier 2 Docker Build & Playwright Runner', 'status' => 'Planned', 'tone' => 'amber', 'body' => 'Isolated container execution for full npm/composer builds and automated browser visual diffs. Currently reported honestly as skipped_with_reason in QA.'],
                ['title' => 'Stripe/PayPal Checkout & DNS Automation', 'status' => 'Planned', 'tone' => 'amber', 'body' => 'Stripe/PayPal checkout endpoints, automated uptime monitoring, and custom domain DNS setup are planned for upcoming milestones.'],
            ];
        @endphp
        @foreach ($items as $item)
            <article class="glass-panel rounded-2xl p-6 space-y-2.5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-semibold text-white">{{ $item['title'] }}</h2>
                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $item['tone'] === 'emerald' ? 'bg-emerald-400/15 text-emerald-200 border border-emerald-400/30' : 'bg-amber-400/15 text-amber-200 border border-amber-400/30' }}">{{ $item['status'] }}</span>
                </div>
                <p class="text-sm text-slate-300 leading-relaxed">{{ $item['body'] }}</p>
            </article>
        @endforeach
    </div>
</div>
@endsection
