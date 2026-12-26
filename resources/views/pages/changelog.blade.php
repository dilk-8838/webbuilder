@extends('pages._shell')

@section('title', 'Changelog — TenMin')
@section('description', 'Verified release and milestone history grounded in the TenMin repository.')

@section('page_body')
<div class="space-y-6">
    <div class="space-y-2">
        <p class="text-xs font-semibold uppercase tracking-widest text-sky-300">History</p>
        <h1 class="text-3xl font-bold tracking-tight text-white">Changelog</h1>
    </div>
    <div class="space-y-3">
        @foreach ([
            ['Brand Identity, SEO & Docs', 'Current (local)', 'Architectural Keystone SVG brand suite, favicon/manifest, robots.txt, X-Robots-Tag noindex headers, sitemap.xml, public supporting pages, 3D error pages, SDLC BrandGenerator & ReadmeGenerator, and full GitHub docs suite.'],
            ['7-Phase SDLC Engine (M1–M5)', '6d34c88', 'Added 9 SDLC tables, Orchestrator state machine, ComplexityClassifier, WorkspaceManager, CodeVerifier, approval gates, checkpoints, ZIP export, and 3D SDLC Studio.'],
            ['Auth & Account Security', '8def238', 'Added login/register/account pages, rate-limited login lockout, user_id ownership FK, and IDOR checks across all site routes.'],
            ['Payments & Security Hardening', 'cd6182e', 'Added non-blocking Razorpay/Stripe/PayPal integration storage, SiteSecurityScanner with auto-fix, SecurityHeaders middleware, and XSS hardening.'],
            ['Vercel Serverless Config', 'dab531b', 'Configured vercel-php@0.8.0 routing, HTTPS URL forcing, and /tmp SQLite + storage bootstrap.'],
            ['Laravel 13 + 3D Studio + NVIDIA AI', 'd5b1f94', 'Initial Laravel 13 + SQLite + Three.js 3D frontend, NVIDIA NIM integration, document/photo extraction, and visual editor.'],
        ] as [$title, $ref, $body])
            <article class="glass-panel rounded-2xl p-5 space-y-1.5">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-sm font-semibold text-white">{{ $title }}</h2>
                    <code class="rounded bg-white/10 px-2 py-0.5 text-[11px] text-sky-200">{{ $ref }}</code>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed">{{ $body }}</p>
            </article>
        @endforeach
    </div>
</div>
@endsection
