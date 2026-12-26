@extends('pages._shell')

@section('title', 'Documentation — TenMin')
@section('description', 'Quick start guide, architecture overview, API groups, and configuration reference for TenMin.')

@section('page_body')
<div class="space-y-10">
    <div class="space-y-3">
        <p class="text-xs font-semibold uppercase tracking-widest text-sky-300">Documentation</p>
        <h1 class="text-4xl font-bold tracking-tight text-white">Run TenMin locally in minutes.</h1>
        <p class="max-w-2xl text-sm text-slate-300">Full Markdown guides live in the repository under <code>docs/</code>. Here is the quick-start overview.</p>
    </div>

    <section class="glass-panel rounded-2xl p-6 space-y-4">
        <h2 class="text-lg font-semibold text-white">Local Setup</h2>
        <pre class="overflow-x-auto rounded-xl border border-white/10 bg-black/45 p-4 text-xs text-slate-200">composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
npm run build
php artisan serve</pre>
        <p class="text-xs text-slate-400">Works without an AI API key using deterministic local generation. Add <code>AI_API_KEY</code> in <code>.env</code> to enable NVIDIA NIM, OpenAI, or Gemini.</p>
    </section>

    <div class="grid gap-4 md:grid-cols-2">
        <div class="glass-panel rounded-2xl p-5 space-y-2">
            <h3 class="text-sm font-semibold text-white">Repository Guides</h3>
            <ul class="space-y-1 text-xs text-slate-300">
                <li><code>docs/ARCHITECTURE.md</code> — Platform &amp; SDLC engine</li>
                <li><code>docs/INSTALLATION.md</code> — Windows PowerShell &amp; Unix</li>
                <li><code>docs/CONFIGURATION.md</code> — Environment variables</li>
                <li><code>docs/API.md</code> — Auth, Sites, Payments &amp; SDLC APIs</li>
                <li><code>docs/BRANDING.md</code> — Logo assets &amp; design tokens</li>
                <li><code>docs/SDLC.md</code> — Seven-phase workflow &amp; state machine</li>
            </ul>
        </div>
        <div class="glass-panel rounded-2xl p-5 space-y-2">
            <h3 class="text-sm font-semibold text-white">Key API Groups</h3>
            <ul class="space-y-1 text-xs text-slate-300">
                <li><code>/api/sites/*</code> — Drafts, AI edits, assets, security, payments</li>
                <li><code>/api/projects/*</code> — SDLC phases, approvals, events, files</li>
                <li><code>/api/projects/{id}/brand/regenerate</code> — Swap single brand element</li>
                <li><code>/api/projects/{id}/export</code> — Secret-stripped ZIP download</li>
                <li><code>/sitemap.xml</code> — Public search index map</li>
            </ul>
        </div>
    </div>
</div>
@endsection
