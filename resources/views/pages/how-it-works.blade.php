@extends('pages._shell')

@section('title', 'How It Works — 7-Phase SDLC | TenMin')
@section('description', 'Every project in TenMin SDLC Studio moves through seven structured phases with real files, approval gates, and checkpoints.')

@section('page_body')
<div class="space-y-10">
    <div class="space-y-3">
        <p class="text-xs font-semibold uppercase tracking-widest text-sky-300">Engineering Lifecycle</p>
        <h1 class="text-4xl font-bold tracking-tight text-white">Seven phases. Real files. Zero black boxes.</h1>
        <p class="max-w-2xl text-sm text-slate-300">Run in <strong>Autonomous</strong>, <strong>Guided</strong>, or <strong>Manual</strong> mode. Every phase persists structured artifacts, source files, and recoverable checkpoints in SQLite and an isolated workspace.</p>
    </div>

    <div class="space-y-3">
        @php
            $phases = [
                ['1', 'Planning, Feasibility & Foundation', 'Classifies type and complexity, selects stack (static-html, laravel-sqlite, or react-vite), estimates token cost, discovers brand intent, and physically scaffolds folders and initial README.md.'],
                ['2', 'Requirements Analysis (SRS)', 'Generates numbered FR, UI, SEC, NFR, BRAND, SEO, and DOC requirements with acceptance criteria and a traceability matrix.'],
                ['3', 'System Architecture & UI/UX Design', 'Produces HLD/LLD docs, design system tokens, unique geometric SVG logo, favicon, tagline, and brand guidelines markdown.'],
                ['4', 'Development & Implementation', 'Writes clean source files integrating brand logo, favicon, meta/OG tags, original copy, and generates a customized README.md from actual workspace files.'],
                ['5', 'Testing & Quality Assurance', 'Executes Tier 1 checks (secret scan, XSS patterns, JSON syntax, php -l, SVG validity, SEO meta & README link verification). Honestly marks Tier 2 browser/container builds as skipped_with_reason.'],
                ['6', 'Deployment & Delivery', 'Packages a secret-stripped ZIP archive (excluding .env) with a deployment guide and rollback plan. Requires explicit authorization before any external publish.'],
                ['7', 'Maintenance & Continuous Improvement', 'Persists project memory for natural-language targeted edits, single-element brand regeneration, automated checkpoints, regression checks, and README synchronization.'],
            ];
        @endphp
        @foreach ($phases as [$num, $title, $desc])
            <div class="glass-panel flex gap-4 rounded-2xl p-5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-sky-400/35 bg-sky-400/15 text-sm font-bold text-sky-200">{{ $num }}</div>
                <div class="space-y-1">
                    <h2 class="text-base font-semibold text-white">Phase {{ $num }} — {{ $title }}</h2>
                    <p class="text-sm text-slate-300 leading-relaxed">{{ $desc }}</p>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
