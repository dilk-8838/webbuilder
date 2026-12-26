@extends('pages._shell')

@section('title', '403 Access Denied — TenMin')

@section('page_body')
<div class="glass-panel mx-auto max-w-lg rounded-3xl p-10 text-center space-y-4">
    <p class="text-5xl font-bold tracking-tight text-amber-300">403</p>
    <h1 class="text-xl font-semibold text-white">Access denied</h1>
    <p class="text-sm text-slate-300">You do not have permission to view this resource or workspace.</p>
    <div class="pt-2">
        <a href="{{ route('home') }}" class="inline-flex rounded-xl px-5 py-2.5 text-xs font-semibold text-slate-950" style="background: linear-gradient(110deg, var(--wb-accent-a, #38bdf8), var(--wb-accent-b, #818cf8));">Back to Studio</a>
    </div>
</div>
@endsection
