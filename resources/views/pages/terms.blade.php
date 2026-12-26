@extends('pages._shell')

@section('title', 'Terms of Service (Draft) — TenMin')
@section('description', 'Draft terms of service for TenMin.')

@section('page_body')
<div class="space-y-6">
    <div class="rounded-xl border border-amber-400/35 bg-amber-400/10 px-4 py-3 text-xs text-amber-100">
        <strong>Draft Notice:</strong> Review with legal counsel before operating TenMin as a public or commercial service.
    </div>
    <h1 class="text-3xl font-bold tracking-tight text-white">Terms of Service</h1>
    <div class="glass-panel space-y-4 rounded-2xl p-6 text-sm text-slate-300 leading-relaxed">
        <p><strong class="text-white">Ownership &amp; Exports:</strong> You are responsible for reviewing, testing, and licensing any code, branding, and content you generate or export from TenMin before publishing it publicly.</p>
        <p><strong class="text-white">Acceptable Use:</strong> Do not use TenMin to generate phishing pages, malware, unauthorized credential collectors, or unlawful content.</p>
        <p><strong class="text-white">External Services:</strong> Integrations such as AI model APIs and payment gateways are governed by those providers' own terms and availability.</p>
        <p><strong class="text-white">No Warranty:</strong> TenMin is provided as-is without guarantees of uptime, fitness for a particular purpose, or legal compliance of generated output.</p>
    </div>
</div>
@endsection
