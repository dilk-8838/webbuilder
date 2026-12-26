@extends('pages._shell')

@section('title', 'Security — TenMin')
@section('description', 'Actual security controls implemented in TenMin, workspace isolation guarantees, and responsible disclosure guidelines.')

@section('page_body')
<div class="space-y-8">
    <div class="space-y-3">
        <p class="text-xs font-semibold uppercase tracking-widest text-sky-300">Security</p>
        <h1 class="text-4xl font-bold tracking-tight text-white">Defense-in-depth built into both platform and output.</h1>
        <p class="max-w-2xl text-sm text-slate-300">No SOC2 or third-party certification is claimed. Below are the exact controls enforced in the codebase today.</p>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        @foreach ([
            ['Authentication & Sessions', 'Session-based login with bcrypt password hashing, 5/min RateLimiter lockout on login, session regeneration on auth, and cascading account deletion.'],
            ['Ownership & IDOR Prevention', 'Every site and SDLC project route enforces server-side user ownership checks (403 on cross-user access).'],
            ['HTTP Security Headers', 'CSP frame-ancestors, X-Frame-Options (DENY, SAMEORIGIN for /preview/*), nosniff, Referrer-Policy, Permissions-Policy, COOP, HSTS on HTTPS, and X-Robots-Tag: noindex on private routes.'],
            ['Secret Protection', 'Payment keys are stored encrypted via Laravel encrypted casts and hidden from JSON serialization. ZIP exports strictly exclude .env files and run static secret scans.'],
            ['Workspace Isolation', 'SDLC project files are resolved through WorkspaceManager::safeResolve() with realpath confinement preventing path traversal outside each project directory.'],
            ['Safe Code Verification', 'Tier 1 checks run secret/XSS regex scans, JSON validation, SVG checks, and php -l syntax checks with stripped environment variables. Generated code is never executed automatically.'],
        ] as [$title, $desc])
            <article class="glass-panel rounded-2xl p-5 space-y-1.5">
                <h2 class="text-sm font-semibold text-white">{{ $title }}</h2>
                <p class="text-xs text-slate-300 leading-relaxed">{{ $desc }}</p>
            </article>
        @endforeach
    </div>

    <div class="glass-panel rounded-2xl p-5 text-xs text-slate-300">
        To report a vulnerability, see <code>SECURITY.md</code> in the repository or email the maintainer placeholder at <code>security@example.com</code> (replace with a real address before public launch).
    </div>
</div>
@endsection
