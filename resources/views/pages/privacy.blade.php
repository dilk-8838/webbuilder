@extends('pages._shell')

@section('title', 'Privacy Policy (Draft) — TenMin')
@section('description', 'Draft privacy overview describing how TenMin handles accounts, SQLite storage, uploads, and AI provider calls.')

@section('page_body')
<div class="space-y-6">
    <div class="rounded-xl border border-amber-400/35 bg-amber-400/10 px-4 py-3 text-xs text-amber-100">
        <strong>Draft Notice:</strong> This policy reflects actual application behavior and must be reviewed by qualified legal counsel before commercial publication.
    </div>
    <h1 class="text-3xl font-bold tracking-tight text-white">Privacy Policy</h1>
    <div class="glass-panel space-y-4 rounded-2xl p-6 text-sm text-slate-300 leading-relaxed">
        <p><strong class="text-white">Data Stored Locally:</strong> Account name, email, hashed password, created sites, SDLC projects, artifacts, and uploaded files are stored in the configured SQLite database and application storage directory.</p>
        <p><strong class="text-white">Uploaded Documents &amp; Images:</strong> Resumes and photos you upload are extracted on the server to populate your own site brief and bound as site assets. Only the site owner can manage them through authenticated routes.</p>
        <p><strong class="text-white">Third-Party AI Providers:</strong> When an <code>AI_API_KEY</code> is configured, prompts and relevant text excerpts are transmitted to the selected provider (e.g., NVIDIA NIM, OpenAI, or Gemini) to generate content or code edits. Disable <code>AI_API_KEY</code> to stay fully local.</p>
        <p><strong class="text-white">Payment Credentials:</strong> Optional gateway keys saved for generated sites are encrypted at rest via Laravel's application key (<code>APP_KEY</code>).</p>
        <p><strong class="text-white">Account Deletion:</strong> You can delete your account and associated records anytime from <code>/account</code>.</p>
    </div>
</div>
@endsection
