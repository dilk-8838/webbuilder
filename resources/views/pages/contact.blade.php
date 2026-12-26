@extends('pages._shell')

@section('title', 'Contact — TenMin')
@section('description', 'Placeholder contact details and issue reporting guidance for TenMin.')

@section('page_body')
<div class="space-y-6">
    <div class="space-y-2">
        <p class="text-xs font-semibold uppercase tracking-widest text-sky-300">Contact</p>
        <h1 class="text-3xl font-bold tracking-tight text-white">Get in touch</h1>
        <p class="max-w-xl text-sm text-slate-300">Replace the placeholder addresses below with your real project contact details before deploying publicly.</p>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        <div class="glass-panel rounded-2xl p-6 space-y-2 text-sm text-slate-300">
            <h2 class="font-semibold text-white">General Inquiries</h2>
            <p>Email: <code>contact@example.com</code></p>
            <p class="text-xs text-slate-400">Placeholder — owner to configure.</p>
        </div>
        <div class="glass-panel rounded-2xl p-6 space-y-2 text-sm text-slate-300">
            <h2 class="font-semibold text-white">Security Reports</h2>
            <p>Email: <code>security@example.com</code></p>
            <p class="text-xs text-slate-400">See <code>SECURITY.md</code> for responsible disclosure steps.</p>
        </div>
    </div>
</div>
@endsection
