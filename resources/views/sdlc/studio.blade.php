@extends('layouts.app')

@section('title', $project->name.' — SDLC Studio')

@section('content')
<div
    x-data="sdlcStudio({
        project: @js($project),
        baseUrl: @js(url('/api/projects/'.$project->id)),
        exportUrl: @js(route('sdlc.export', $project)),
        csrf: @js(csrf_token())
    })"
    class="relative flex h-screen flex-col overflow-hidden bg-[#060b16] text-slate-100"
    style="background-color: var(--wb-void, #060b16);"
>
    <canvas id="wb-scene-3d" data-scene-mode="editor" class="pointer-events-none fixed inset-0 z-0 h-full w-full opacity-50" aria-hidden="true"></canvas>
    <div class="pointer-events-none fixed inset-0 z-[1]" style="background: radial-gradient(circle at 50% 50%, rgba(6,11,22,0.35), rgba(4,8,18,0.88) 85%);"></div>

    {{-- Top Control Bar --}}
    <header class="relative z-20 flex h-14 shrink-0 items-center justify-between gap-3 border-b border-white/10 bg-[#060b16]/75 px-4 backdrop-blur-xl">
        <div class="flex min-w-0 items-center gap-3">
            <a href="{{ route('home') }}" class="shrink-0" aria-label="TenMin Home"><img src="{{ asset('branding/logo-icon.svg') }}" alt="TenMin" class="h-7 w-7 rounded-lg" /></a>
            <a href="{{ route('sdlc.index') }}" class="rounded-lg border border-white/15 bg-white/5 px-2.5 py-1.5 text-xs text-slate-200 hover:border-white/35">← Projects</a>
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-white" x-text="project.name"></p>
                <p class="text-[10px] text-slate-400" x-text="project.selected_stack + ' · ' + project.complexity + ' · ' + project.status + ' · ' + project.progress_pct + '%'"></p>
            </div>
        </div>

        <div class="flex items-center gap-2 text-xs">
            <span class="hidden rounded-lg border border-white/10 bg-white/5 px-2.5 py-1 text-slate-300 lg:inline-flex" x-text="project.tokens_used + ' tok · ~$' + Number(project.estimated_cost_usd || 0).toFixed(4)"></span>
            <button type="button" @click="action('pause')" class="rounded-lg border border-white/15 bg-white/5 px-2.5 py-1.5 hover:border-white/35">Pause</button>
            <button type="button" @click="action('resume')" class="rounded-lg border border-sky-400/40 bg-sky-400/15 px-2.5 py-1.5 text-sky-100 hover:bg-sky-400/25">Resume</button>
            <button type="button" @click="action('cancel')" class="hidden rounded-lg border border-rose-400/30 bg-rose-400/10 px-2.5 py-1.5 text-rose-200 sm:inline-flex">Stop</button>
            <a :href="exportUrl" class="rounded-lg border border-white/15 bg-white/5 px-2.5 py-1.5 text-white hover:border-white/35">Export ZIP</a>
            <button type="button" @click="authorizeDeploy()" class="rounded-lg px-3 py-1.5 font-semibold text-slate-950" style="background: linear-gradient(110deg, var(--wb-accent-a), var(--wb-accent-b));">Deploy</button>
        </div>
    </header>

    <div class="relative z-10 flex min-h-0 flex-1">
        {{-- Left: 7 Phases & Tasks --}}
        <aside class="w-80 shrink-0 overflow-y-auto border-r border-white/10 bg-[#080f1f]/70 p-3 backdrop-blur-xl">
            <div class="mb-3 h-1.5 overflow-hidden rounded-full bg-white/10">
                <div class="h-full rounded-full transition-all duration-300" :style="'width:' + project.progress_pct + '%; background: linear-gradient(90deg, var(--wb-accent-a), var(--wb-accent-b));'"></div>
            </div>

            <div class="space-y-2.5">
                <template x-for="phase in project.phases" :key="phase.id">
                    <div class="rounded-xl border border-white/10 bg-white/5 p-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="text-[11px] font-semibold text-white" x-text="'Phase ' + phase.phase_number + ': ' + phase.name"></p>
                                <p class="mt-0.5 text-[10px] capitalize text-slate-400" x-text="phase.status.replaceAll('_', ' ')"></p>
                            </div>
                            <button
                                x-show="phase.status === 'waiting_for_user_input'"
                                type="button"
                                @click="approvePhase(phase.phase_number)"
                                class="shrink-0 rounded-lg bg-emerald-400 px-2 py-1 text-[10px] font-semibold text-slate-950 hover:brightness-110"
                            >Approve</button>
                        </div>
                        <ul class="mt-2 space-y-1">
                            <template x-for="t in phase.tasks" :key="t.id">
                                <li class="flex items-center justify-between gap-1 text-[10px] text-slate-300">
                                    <span class="truncate" x-text="(t.status === 'verified' ? '✓ ' : t.status === 'failed' ? '✗ ' : '• ') + t.title"></span>
                                    <button x-show="t.status === 'failed'" type="button" @click="retryTask(t.id)" class="text-amber-300 hover:underline">Retry</button>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>
        </aside>

        {{-- Center: Tabs (Files / Artifacts / Requirements / Defects / Events / Maintain) --}}
        <main class="flex min-w-0 flex-1 flex-col overflow-hidden">
            <div class="flex items-center gap-1 border-b border-white/10 bg-[#080f1f]/60 px-4 text-xs backdrop-blur-xl">
                <template x-for="tab in ['events','files','artifacts','requirements','defects','brand','maintain']" :key="tab">
                    <button type="button" @click="tabName = tab" :class="tabName === tab ? 'border-b-2 border-sky-400 text-white' : 'text-slate-400 hover:text-white'" class="px-3 py-2.5 capitalize" x-text="tab"></button>
                </template>
            </div>

            <div class="flex-1 overflow-y-auto p-5">
                <p x-show="notice" x-cloak class="mb-4 rounded-xl border border-sky-400/35 bg-sky-400/10 px-3 py-2 text-xs text-sky-100" x-text="notice"></p>

                {{-- Events stream --}}
                <div x-show="tabName === 'events'" class="space-y-2">
                    <template x-for="ev in events" :key="ev.id">
                        <div class="glass-panel flex items-start justify-between gap-3 rounded-xl px-3.5 py-2.5 text-xs">
                            <div>
                                <span class="font-semibold text-sky-300" x-text="'[P' + ev.phase_number + ' · ' + ev.specialist + '] '"></span>
                                <span class="text-slate-100" x-text="ev.message"></span>
                            </div>
                            <span class="shrink-0 text-[10px] text-slate-400" x-text="ev.level"></span>
                        </div>
                    </template>
                </div>

                {{-- Files explorer --}}
                <div x-show="tabName === 'files'" x-cloak class="grid gap-4 lg:grid-cols-12">
                    <div class="space-y-1 lg:col-span-4">
                        <template x-for="f in project.files" :key="f.id">
                            <button type="button" @click="openFile(f.rel_path)" :class="activeFilePath === f.rel_path ? 'border-sky-400 bg-sky-400/15 text-white' : 'border-white/10 bg-white/5 text-slate-300'" class="block w-full truncate rounded-lg border px-3 py-2 text-left text-xs" x-text="f.rel_path"></button>
                        </template>
                    </div>
                    <pre class="glass-panel max-h-[65vh] overflow-auto rounded-xl p-4 text-xs text-slate-200 lg:col-span-8" x-text="activeFileContent || 'Select a file to inspect its generated source.'"></pre>
                </div>

                {{-- Artifacts --}}
                <div x-show="tabName === 'artifacts'" x-cloak class="space-y-4">
                    <template x-for="art in project.artifacts" :key="art.id">
                        <article class="glass-panel rounded-2xl p-4">
                            <p class="mb-2 text-xs font-semibold text-sky-300" x-text="'Phase ' + art.phase_number + ' · ' + art.kind + ' (v' + art.version + ')'"></p>
                            <pre class="max-h-72 overflow-auto whitespace-pre-wrap text-xs text-slate-200" x-text="art.content"></pre>
                        </article>
                    </template>
                </div>

                {{-- Requirements traceability matrix --}}
                <div x-show="tabName === 'requirements'" x-cloak class="glass-panel overflow-x-auto rounded-2xl">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-white/10 bg-white/5 text-slate-300">
                            <tr><th class="px-3 py-2">ID</th><th class="px-3 py-2">Priority</th><th class="px-3 py-2">Description</th><th class="px-3 py-2">Code</th><th class="px-3 py-2">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            <template x-for="r in project.requirements" :key="r.id">
                                <tr>
                                    <td class="px-3 py-2 font-semibold text-sky-300" x-text="r.req_id"></td>
                                    <td class="px-3 py-2 capitalize text-slate-300" x-text="r.priority"></td>
                                    <td class="px-3 py-2 text-slate-100" x-text="r.description"></td>
                                    <td class="px-3 py-2 text-slate-400" x-text="r.file_ref || '—'"></td>
                                    <td class="px-3 py-2 capitalize text-emerald-200" x-text="r.status"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Defects register --}}
                <div x-show="tabName === 'defects'" x-cloak class="space-y-3">
                    <p x-show="!(project.defects || []).length" class="glass-panel rounded-xl p-6 text-xs text-emerald-200">Zero defects recorded in Tier 1 verification.</p>
                    <template x-for="d in project.defects" :key="d.id">
                        <div class="glass-panel rounded-xl p-4 text-xs">
                            <p class="font-semibold text-rose-200" x-text="d.defect_id + ' (' + d.severity + ') — ' + d.status"></p>
                            <p class="mt-1 text-slate-200" x-text="d.description"></p>
                        </div>
                    </template>
                </div>

                {{-- Brand Identity & Single-Element Regeneration --}}
                <div x-show="tabName === 'brand'" x-cloak class="space-y-4">
                    <div class="glass-panel rounded-2xl p-5 space-y-4">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <h3 class="text-sm font-semibold text-white">Brand Identity Controls</h3>
                                <p class="text-xs text-slate-300">Regenerate a single element without rebuilding the whole project. Updates <code>docs/branding/</code>, <code>logo.svg</code>, and <code>README.md</code>.</p>
                            </div>
                            <button type="button" @click="openFile('public/assets/branding/logo.svg'); tabName='files'" class="rounded-lg border border-white/15 bg-white/5 px-2.5 py-1 text-[11px] text-slate-200 hover:border-white/35">View SVG</button>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="el in ['name','tagline','logo','palette','typography']" :key="el">
                                <button type="button" :disabled="busy" @click="regenBrand(el)" class="rounded-xl border border-sky-400/35 bg-sky-400/10 px-3 py-1.5 text-xs font-medium capitalize text-sky-100 hover:bg-sky-400/20 disabled:opacity-50" x-text="'Regenerate ' + el"></button>
                            </template>
                        </div>
                        <template x-if="brandPreview">
                            <div class="mt-3 rounded-xl border border-white/10 bg-black/30 p-4 text-xs text-slate-200 space-y-1.5">
                                <p><strong class="text-white">Name:</strong> <span x-text="brandPreview.name"></span></p>
                                <p><strong class="text-white">Tagline:</strong> <span x-text="brandPreview.tagline"></span></p>
                                <p><strong class="text-white">Logo Style:</strong> <code x-text="brandPreview.logo_style"></code></p>
                                <p><strong class="text-white">Palette:</strong> <span class="inline-flex items-center gap-1.5"><span class="inline-block h-3 w-3 rounded-full border border-white/20" :style="'background:' + (brandPreview.palette?.accent || '#38bdf8')"></span><code x-text="brandPreview.palette?.accent"></code></span></p>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Phase 7 Maintenance & Checkpoints --}}
                <div x-show="tabName === 'maintain'" x-cloak class="space-y-5">
                    <form @submit.prevent="submitChange()" class="glass-panel space-y-3 rounded-2xl p-5">
                        <h3 class="text-sm font-semibold text-white">Phase 7: Natural-Language Modification</h3>
                        <p class="text-xs text-slate-300">Creates a recoverable checkpoint automatically before applying targeted edits and running regression verification.</p>
                        <textarea x-model="changePrompt" rows="3" placeholder="e.g. Add a dark-mode toggle or update the hero headline to highlight speed..." class="w-full rounded-xl border border-white/15 bg-black/40 px-3 py-2 text-xs text-white outline-none"></textarea>
                        <button type="submit" :disabled="busy" class="rounded-xl px-4 py-2 text-xs font-semibold text-slate-950 disabled:opacity-50" style="background: linear-gradient(110deg, var(--wb-accent-a), var(--wb-accent-b));" x-text="busy ? 'Applying...' : 'Apply targeted change'"></button>
                    </form>

                    <div class="space-y-2">
                        <p class="text-xs font-medium text-slate-400">Recoverable checkpoints</p>
                        <template x-for="cp in project.checkpoints" :key="cp.id">
                            <div class="glass-panel flex items-center justify-between gap-3 rounded-xl px-3.5 py-2.5 text-xs">
                                <div>
                                    <p class="font-medium text-white" x-text="'#' + cp.id + ' · ' + cp.label"></p>
                                    <p class="text-[10px] text-slate-400" x-text="'Phase ' + cp.phase_number + ' · ' + new Date(cp.created_at).toLocaleString()"></p>
                                </div>
                                <button type="button" @click="restoreCheckpoint(cp.id)" class="rounded-lg border border-white/20 px-2.5 py-1 text-[11px] text-sky-200 hover:border-sky-400">Restore</button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
function sdlcStudio(cfg) {
    return {
        project: cfg.project,
        baseUrl: cfg.baseUrl,
        exportUrl: cfg.exportUrl,
        csrf: cfg.csrf,
        tabName: 'events',
        events: [],
        lastEventId: 0,
        activeFilePath: '',
        activeFileContent: '',
        brandPreview: null,
        changePrompt: '',
        busy: false,
        stepping: false,
        notice: '',

        init() {
            this.pollEvents();
            setInterval(() => this.pollEvents(), 3500);
            if (this.project.status === 'in_progress') {
                this.autoStep();
            }
        },

        async autoStep() {
            if (this.stepping) return;
            this.stepping = true;
            try {
                while (this.project.status === 'in_progress' && !this.project.paused_at) {
                    const res = await fetch(this.baseUrl + '/step', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                    });
                    if (!res.ok) break;
                    const data = await res.json();
                    if (data.project) {
                        this.project = data.project;
                    }
                    await this.pollEvents();
                    if (this.project.status !== 'in_progress') break;
                }
            } finally {
                this.stepping = false;
            }
        },

        async pollEvents() {
            const res = await fetch(this.baseUrl + '/events?since=' + this.lastEventId, { headers: { 'Accept': 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            if (Array.isArray(data.events) && data.events.length > 0) {
                this.events.push(...data.events);
                this.lastEventId = data.events[data.events.length - 1].id;
            }
            this.project.status = data.status;
            this.project.current_phase = data.current_phase;
            this.project.progress_pct = data.progress_pct;
            this.project.tokens_used = data.tokens_used;
            this.project.estimated_cost_usd = data.estimated_cost_usd;
        },

        async reloadProject() {
            const res = await fetch(this.baseUrl, { headers: { 'Accept': 'application/json' } });
            if (res.ok) {
                const data = await res.json();
                this.project = data.project;
            }
        },

        async action(name) {
            this.busy = true;
            const res = await fetch(this.baseUrl + '/' + name, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
            });
            if (res.ok) {
                await this.reloadProject();
                if (name === 'resume') this.autoStep();
            }
            await this.pollEvents();
            this.busy = false;
        },

        async approvePhase(num) {
            this.busy = true;
            this.notice = '';
            const res = await fetch(this.baseUrl + '/phases/' + num + '/approve', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
            });
            if (res.ok) {
                await this.reloadProject();
                this.notice = 'Phase ' + num + ' approved.';
                if (this.project.status === 'in_progress') this.autoStep();
            }
            await this.pollEvents();
            this.busy = false;
        },

        async retryTask(taskId) {
            const res = await fetch(this.baseUrl + '/tasks/' + taskId + '/retry', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
            });
            if (res.ok) await this.reloadProject();
            await this.pollEvents();
        },

        async openFile(path) {
            this.activeFilePath = path;
            const res = await fetch(this.baseUrl + '/files/content?path=' + encodeURIComponent(path), { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            this.activeFileContent = res.ok ? data.content : (data.error || 'Could not load file.');
        },

        async submitChange() {
            if (this.changePrompt.trim().length < 5) return;
            this.busy = true;
            this.notice = '';
            const res = await fetch(this.baseUrl + '/changes', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ instruction: this.changePrompt }),
            });
            const data = await res.json();
            if (res.ok) {
                this.changePrompt = '';
                this.notice = 'Change saved with checkpoint #' + data.checkpoint_id + ' (modified: ' + (data.changed_files || []).join(', ') + ').';
                await this.reloadProject();
            } else {
                this.notice = data.message || 'Could not apply change.';
            }
            await this.pollEvents();
            this.busy = false;
        },

        async restoreCheckpoint(cpId) {
            const res = await fetch(this.baseUrl + '/checkpoints/' + cpId + '/restore', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
            });
            if (res.ok) {
                this.notice = 'Checkpoint #' + cpId + ' restored.';
                await this.reloadProject();
            }
        },

        async regenBrand(element) {
            this.busy = true;
            this.notice = '';
            const res = await fetch(this.baseUrl + '/brand/regenerate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ element }),
            });
            const data = await res.json();
            if (res.ok) {
                this.brandPreview = data.brand;
                this.notice = 'Regenerated brand ' + element + ' and synchronized README.md.';
                await this.reloadProject();
            } else {
                this.notice = data.message || 'Could not regenerate brand element.';
            }
            await this.pollEvents();
            this.busy = false;
        },

        async authorizeDeploy() {
            if (!confirm('Authorize deployment preparation for this project?')) return;
            const res = await fetch(this.baseUrl + '/deploy', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ confirm_publish: true }),
            });
            const data = await res.json();
            this.notice = data.message || 'Deployment authorization recorded.';
            await this.pollEvents();
        }
    };
}
</script>
@endsection
