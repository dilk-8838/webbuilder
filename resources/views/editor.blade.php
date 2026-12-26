@extends('layouts.app')

@section('title', 'Edit '.$site->name.' — TenMin 3D Studio')

@section('content')
<div
    x-data="siteEditor({
        siteId: @js($site->id),
        slug: @js($site->slug),
        status: @js($site->status),
        document: @js($site->draft_document),
        presets: @js($presets),
        fontPairs: @js($fontPairs),
        sectionLabels: @js($sectionLabels),
        sectionVariants: @js($sectionVariants),
        defaultSections: @js($defaultSections),
        draftUrl: @js(route('api.sites.draft', $site)),
        publishUrl: @js(route('api.sites.publish', $site)),
        rewriteUrl: @js(route('api.sites.rewrite', $site)),
        aiEditUrl: @js(route('api.sites.ai-edit', $site)),
        revisionsUrl: @js(route('api.sites.revisions', $site)),
        restoreBaseUrl: @js(url("/api/sites/{$site->id}/revisions")),
        assetsUrl: @js(route('api.sites.assets.index', $site)),
        uploadUrl: @js(route('api.sites.assets.upload', $site)),
        securityUrl: @js(route('api.sites.security', $site)),
        securityFixUrl: @js(route('api.sites.security.fix', $site)),
        paymentsUrl: @js(route('api.sites.payments.index', $site)),
        paymentsSaveUrl: @js(route('api.sites.payments.save', $site)),
        security: @js($security),
        payments: @js($payments),
        previewUrl: @js(route('sites.preview', $site)),
        exportUrl: @js(route('sites.export', $site)),
        aiStatus: @js($aiStatus),
        revisions: @js($revisions),
        csrf: @js(csrf_token())
    })"
    class="relative flex h-screen flex-col overflow-hidden bg-[#060b16] text-slate-100"
    style="background-color: var(--wb-void, #060b16);"
>
    {{-- Calm WebGL 3D scene behind frosted studio chrome --}}
    <canvas
        id="wb-scene-3d"
        data-scene-mode="editor"
        class="pointer-events-none fixed inset-0 z-0 h-full w-full opacity-55"
        aria-hidden="true"
    ></canvas>
    <div
        class="pointer-events-none fixed inset-0 z-[1]"
        style="background: radial-gradient(circle at 50% 50%, rgba(6, 11, 22, 0.35), rgba(4, 8, 18, 0.85) 85%);"
    ></div>

    {{-- Top glass toolbar --}}
    <header class="relative z-20 flex h-14 shrink-0 items-center justify-between gap-3 border-b border-white/10 bg-[#060b16]/65 px-4 backdrop-blur-xl">
        <div class="flex min-w-0 items-center gap-3">
            <a href="{{ route('home') }}" class="shrink-0" aria-label="TenMin Home"><img src="{{ asset('branding/logo-icon.svg') }}" alt="TenMin" class="h-7 w-7 rounded-lg" /></a>
            <a href="{{ route('dashboard') }}" class="rounded-lg border border-white/15 bg-white/5 px-2.5 py-1.5 text-xs font-medium text-slate-200 transition hover:border-white/35">← Sites</a>
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-white" x-text="doc.siteName"></p>
                <p class="text-[11px] text-slate-400" x-text="saveStatus"></p>
            </div>
        </div>

        <div class="hidden items-center gap-1 rounded-xl border border-white/12 bg-black/35 p-0.5 md:flex">
            <button type="button" @click="viewport = 'desktop'" :class="viewport === 'desktop' ? 'bg-white/18 text-white' : 'text-slate-400 hover:text-white'" class="rounded-lg px-2.5 py-1 text-xs font-medium transition">Desktop</button>
            <button type="button" @click="viewport = 'tablet'" :class="viewport === 'tablet' ? 'bg-white/18 text-white' : 'text-slate-400 hover:text-white'" class="rounded-lg px-2.5 py-1 text-xs font-medium transition">Tablet</button>
            <button type="button" @click="viewport = 'mobile'" :class="viewport === 'mobile' ? 'bg-white/18 text-white' : 'text-slate-400 hover:text-white'" class="rounded-lg px-2.5 py-1 text-xs font-medium transition">Mobile</button>
            <span class="mx-1 h-4 w-px bg-white/15"></span>
            <button
                type="button"
                @click="stage3d = !stage3d"
                :class="stage3d ? 'bg-sky-400/25 text-sky-200 ring-1 ring-sky-400/50' : 'text-slate-400 hover:text-white'"
                class="rounded-lg px-2.5 py-1 text-xs font-medium transition"
            >3D Stage</button>
        </div>

        <div class="flex items-center gap-2">
            <span class="hidden rounded-lg border border-sky-400/30 bg-sky-400/10 px-2.5 py-1 text-[11px] font-medium text-sky-200 xl:inline-flex" x-text="aiStatus.configured ? (aiStatus.provider.toUpperCase() + ' · ' + aiStatus.model) : 'Local mode'"></span>
            <span class="hidden rounded-lg border border-white/10 bg-white/5 px-2.5 py-1 text-xs font-medium text-slate-300 lg:inline-flex" x-text="formattedElapsed + ' / 10:00'"></span>
            <button type="button" @click="undo()" :disabled="past.length === 0" class="rounded-lg border border-white/15 bg-white/5 px-2 py-1 text-xs font-medium text-slate-200 hover:border-white/35 disabled:opacity-30">Undo</button>
            <button type="button" @click="redo()" :disabled="future.length === 0" class="rounded-lg border border-white/15 bg-white/5 px-2 py-1 text-xs font-medium text-slate-200 hover:border-white/35 disabled:opacity-30">Redo</button>
            <a :href="exportUrl" class="hidden rounded-lg border border-white/15 bg-white/5 px-3 py-1.5 text-xs font-medium text-slate-200 hover:border-white/35 sm:inline-flex">HTML</a>
            <button
                type="button"
                @click="publishSite()"
                :disabled="publishing"
                class="rounded-lg px-3.5 py-1.5 text-xs font-semibold text-slate-950 transition hover:brightness-110 disabled:opacity-60"
                style="background: linear-gradient(110deg, var(--wb-accent-a), var(--wb-accent-b));"
                x-text="publishing ? 'Publishing...' : (status === 'published' ? 'Update live' : 'Publish')"
            ></button>
        </div>
    </header>

    {{-- Main 3-column spatial workspace --}}
    <div class="relative z-10 flex min-h-0 flex-1">
        {{-- Left frosted glass sidebar --}}
        <aside class="flex w-64 shrink-0 flex-col border-r border-white/10 bg-[#080f1f]/65 backdrop-blur-xl">
            <div class="grid grid-cols-6 border-b border-white/10 text-[10px] font-medium">
                <button type="button" @click="leftTab = 'sections'" :class="leftTab === 'sections' ? 'border-b-2 border-sky-400 text-white' : 'text-slate-400 hover:text-white'" class="py-2.5 transition">Edit</button>
                <button type="button" @click="leftTab = 'theme'" :class="leftTab === 'theme' ? 'border-b-2 border-sky-400 text-white' : 'text-slate-400 hover:text-white'" class="py-2.5 transition">Look</button>
                <button type="button" @click="leftTab = 'seo'" :class="leftTab === 'seo' ? 'border-b-2 border-sky-400 text-white' : 'text-slate-400 hover:text-white'" class="py-2.5 transition">SEO</button>
                <button type="button" @click="leftTab = 'payments'" :class="leftTab === 'payments' ? 'border-b-2 border-sky-400 text-white' : 'text-slate-400 hover:text-white'" class="py-2.5 transition">Pay</button>
                <button type="button" @click="leftTab = 'security'; loadSecurity()" :class="leftTab === 'security' ? 'border-b-2 border-sky-400 text-white' : 'text-slate-400 hover:text-white'" class="py-2.5 transition">
                    Safe
                </button>
                <button type="button" @click="leftTab = 'history'; loadRevisions()" :class="leftTab === 'history' ? 'border-b-2 border-sky-400 text-white' : 'text-slate-400 hover:text-white'" class="py-2.5 transition">Log</button>
            </div>

            <div class="flex-1 overflow-y-auto p-3">
                {{-- Sections tab --}}
                <div x-show="leftTab === 'sections'" class="space-y-4">
                    <ul class="space-y-1.5">
                        <template x-for="(sec, idx) in sections" :key="sec.id">
                            <li
                                :class="selectedId === sec.id ? 'border-sky-400/70 bg-sky-400/12 font-semibold text-white' : 'border-white/10 bg-white/5 text-slate-300 hover:border-white/25'"
                                class="flex items-center justify-between gap-1 rounded-lg border px-2.5 py-2 text-xs transition"
                            >
                                <button type="button" @click="selectSection(sec.id)" class="min-w-0 flex-1 truncate text-left" x-text="sectionLabels[sec.type] || sec.type"></button>
                                <div class="flex items-center gap-0.5">
                                    <button type="button" @click="moveSection(sec.id, -1)" :disabled="idx === 0" class="px-1 text-slate-400 hover:text-white disabled:opacity-25">↑</button>
                                    <button type="button" @click="moveSection(sec.id, 1)" :disabled="idx === sections.length - 1" class="px-1 text-slate-400 hover:text-white disabled:opacity-25">↓</button>
                                    <button type="button" x-show="sections.length > 1" @click="removeSection(sec.id)" class="px-1 text-slate-400 hover:text-rose-300">×</button>
                                </div>
                            </li>
                        </template>
                    </ul>

                    <div class="border-t border-white/10 pt-3">
                        <p class="mb-2 text-[11px] font-medium text-slate-400">Add section</p>
                        <div class="grid grid-cols-2 gap-1.5">
                            @foreach (['hero', 'features', 'testimonials', 'pricing', 'faq', 'cta', 'contact'] as $type)
                                <button type="button" @click="addSection('{{ $type }}')" class="rounded-lg border border-white/12 bg-white/5 px-2 py-1.5 text-left text-[11px] font-medium text-slate-200 transition hover:border-sky-400/60">+ {{ $sectionLabels[$type] }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Theme tab --}}
                <div x-show="leftTab === 'theme'" x-cloak class="space-y-5">
                    <div>
                        <p class="mb-2 text-xs font-medium text-slate-300">Color presets</p>
                        <div class="space-y-1.5">
                            <template x-for="preset in presets" :key="preset.id">
                                <button
                                    type="button"
                                    @click="applyPreset(preset)"
                                    :class="doc.theme.presetId === preset.id ? 'border-sky-400/70 bg-sky-400/12 font-semibold text-white' : 'border-white/10 bg-white/5 text-slate-300 hover:border-white/25'"
                                    class="flex w-full items-center justify-between rounded-lg border px-2.5 py-2 text-xs transition"
                                >
                                    <span x-text="preset.name"></span>
                                    <span class="flex gap-1">
                                        <span class="h-3.5 w-3.5 rounded-full border border-white/20" :style="`background:${preset.tokens.bg}`"></span>
                                        <span class="h-3.5 w-3.5 rounded-full border border-white/20" :style="`background:${preset.tokens.accent}`"></span>
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-300">Accent color</label>
                        <div class="flex items-center gap-2">
                            <input type="color" :value="doc.theme.accent" @input="setAccent($event.target.value)" class="h-8 w-10 cursor-pointer rounded border border-white/20 bg-transparent" />
                            <span class="text-xs text-slate-300" x-text="doc.theme.accent"></span>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-300">Typography</label>
                        <select :value="doc.theme.fontPair" @change="mutate(() => { doc.theme.fontPair = $event.target.value; })" class="w-full rounded-lg border border-white/15 bg-black/40 px-2.5 py-1.5 text-xs text-white outline-none">
                            @foreach ($fontPairs as $id => $pair)
                                <option value="{{ $id }}" class="bg-slate-900">{{ $pair['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-medium text-slate-300">Corner style</label>
                        <div class="grid grid-cols-3 gap-1.5">
                            @foreach (['none', 'soft', 'rounded'] as $r)
                                <button type="button" @click="mutate(() => { doc.theme.radius = '{{ $r }}'; })" :class="doc.theme.radius === '{{ $r }}' ? 'border-sky-400 bg-sky-400/20 text-white' : 'border-white/12 bg-white/5 text-slate-300'" class="rounded-lg border py-1.5 text-xs capitalize transition">{{ $r }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- SEO tab --}}
                <div x-show="leftTab === 'seo'" x-cloak class="space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-300">URL slug</label>
                        <div class="flex items-center rounded-lg border border-white/15 bg-black/35">
                            <span class="pl-2.5 text-xs text-slate-400">/sites/</span>
                            <input type="text" x-model="slug" @input="scheduleSave()" class="w-full bg-transparent px-1 py-2 text-xs text-white outline-none" />
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-300">Page title</label>
                        <input type="text" :value="doc.seo.title" @input="mutate(() => { doc.seo.title = $event.target.value; doc.siteName = $event.target.value.split('—')[0].trim() || doc.siteName; })" class="w-full rounded-lg border border-white/15 bg-black/35 px-2.5 py-2 text-xs text-white outline-none" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-medium text-slate-300">Meta description</label>
                        <textarea rows="4" :value="doc.seo.description" @input="mutate(() => { doc.seo.description = $event.target.value; })" class="w-full rounded-lg border border-white/15 bg-black/35 px-2.5 py-2 text-xs text-white outline-none"></textarea>
                    </div>
                </div>

                {{-- Payments tab (non-blocking Razorpay / Stripe / PayPal) --}}
                <div x-show="leftTab === 'payments'" x-cloak class="space-y-4">
                    <p class="text-[11px] text-slate-300">Attach a gateway anytime. Your site keeps building even if you add API keys later.</p>

                    <div class="space-y-2 rounded-lg border border-white/12 bg-white/5 p-3">
                        <label class="block text-[11px] font-medium text-slate-300">Gateway</label>
                        <select x-model="payForm.provider" class="w-full rounded-lg border border-white/15 bg-black/40 px-2 py-1.5 text-xs text-white">
                            <option value="razorpay" class="bg-slate-900">Razorpay (INR / Global)</option>
                            <option value="stripe" class="bg-slate-900">Stripe</option>
                            <option value="paypal" class="bg-slate-900">PayPal</option>
                        </select>

                        <div class="grid grid-cols-2 gap-1.5">
                            <select x-model="payForm.mode" class="rounded-lg border border-white/15 bg-black/40 px-2 py-1.5 text-xs text-white">
                                <option value="test" class="bg-slate-900">Test mode</option>
                                <option value="live" class="bg-slate-900">Live mode</option>
                            </select>
                            <input type="text" x-model="payForm.currency" placeholder="INR" maxlength="3" class="rounded-lg border border-white/15 bg-black/35 px-2 py-1.5 text-xs text-white uppercase outline-none" />
                        </div>

                        <input type="text" x-model="payForm.public_key" placeholder="Public Key ID (optional now)" class="w-full rounded-lg border border-white/15 bg-black/35 px-2 py-1.5 text-xs text-white outline-none" />
                        <input type="password" x-model="payForm.secret_key" placeholder="Secret Key (encrypted at rest)" class="w-full rounded-lg border border-white/15 bg-black/35 px-2 py-1.5 text-xs text-white outline-none" />
                        <input type="password" x-model="payForm.webhook_secret" placeholder="Webhook Secret (optional)" class="w-full rounded-lg border border-white/15 bg-black/35 px-2 py-1.5 text-xs text-white outline-none" />

                        <button
                            type="button"
                            @click="savePayment()"
                            :disabled="payBusy"
                            class="w-full rounded-lg bg-sky-400 px-3 py-1.5 text-xs font-semibold text-slate-950 hover:brightness-110 disabled:opacity-50"
                            x-text="payBusy ? 'Saving...' : (payForm.public_key && payForm.secret_key ? 'Save encrypted keys' : 'Attach now (add keys later)')"
                        ></button>
                        <p x-show="payNotice" x-cloak class="text-[11px] text-emerald-300" x-text="payNotice"></p>
                    </div>

                    <div class="space-y-2" x-show="payments.length > 0">
                        <p class="text-[11px] font-medium text-slate-400">Connected gateways</p>
                        <template x-for="p in payments" :key="p.provider">
                            <div class="rounded-lg border border-white/12 bg-black/30 p-2.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-semibold capitalize text-white" x-text="p.provider"></span>
                                    <span
                                        class="rounded-full px-2 py-0.5 text-[10px] font-medium"
                                        :class="p.status === 'configured' ? 'bg-emerald-400/20 text-emerald-200' : 'bg-amber-400/20 text-amber-200'"
                                        x-text="p.status === 'configured' ? 'Live' : 'Pending keys'"
                                    ></span>
                                </div>
                                <p class="mt-1 text-[10px] text-slate-400" x-text="(p.public_key_hint || 'Keys not added yet') + ' · ' + p.currency"></p>
                                <button type="button" @click="removePayment(p.provider)" class="mt-1.5 text-[10px] text-rose-300 hover:underline">Remove</button>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Security check tab --}}
                <div x-show="leftTab === 'security'" x-cloak class="space-y-3">
                    <div class="flex items-center justify-between rounded-lg border border-white/12 bg-white/5 p-3">
                        <div>
                            <p class="text-[11px] text-slate-400">Security Score</p>
                            <p class="text-xl font-semibold text-white" x-text="(security?.score ?? 100) + '/100 (' + (security?.grade ?? 'A') + ')'"></p>
                        </div>
                        <button
                            type="button"
                            @click="autoFixSecurity()"
                            class="rounded-lg border border-sky-400/50 bg-sky-400/15 px-2.5 py-1.5 text-[11px] font-medium text-sky-100 hover:bg-sky-400/25"
                        >Auto-fix</button>
                    </div>

                    <template x-for="chk in (security?.checks || [])" :key="chk.id">
                        <div class="rounded-lg border border-white/10 bg-black/25 p-2.5 text-xs">
                            <div class="flex items-start justify-between gap-2">
                                <span class="font-medium text-white" x-text="chk.title"></span>
                                <span
                                    class="shrink-0 rounded px-1.5 py-0.5 text-[9px] font-semibold uppercase"
                                    :class="chk.severity === 'pass' ? 'bg-emerald-400/20 text-emerald-200' : (chk.severity === 'warn' ? 'bg-amber-400/20 text-amber-200' : 'bg-rose-400/20 text-rose-200')"
                                    x-text="chk.severity"
                                ></span>
                            </div>
                            <p class="mt-1 text-[10px] leading-relaxed text-slate-400" x-text="chk.detail"></p>
                        </div>
                    </template>
                </div>

                {{-- History tab --}}
                <div x-show="leftTab === 'history'" x-cloak class="space-y-2.5">
                    <p class="text-[11px] text-slate-400">Restore any previous draft or live snapshot stored in SQLite.</p>
                    <template x-for="rev in revisions" :key="rev.id">
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-white/12 bg-white/5 px-2.5 py-2 text-xs">
                            <div class="min-w-0">
                                <p class="font-medium text-white" x-text="rev.is_published ? 'Published #' + rev.id : 'Snapshot #' + rev.id"></p>
                                <p class="truncate text-[10px] text-slate-400" x-text="new Date(rev.created_at).toLocaleString()"></p>
                            </div>
                            <button type="button" @click="restoreRevision(rev.id)" class="shrink-0 rounded border border-white/20 px-2 py-1 text-[11px] text-sky-200 hover:border-sky-400">Restore</button>
                        </div>
                    </template>
                </div>
            </div>
        </aside>

        {{-- Center 3D-framed live preview iframe + AI Vibe Prompt Bar --}}
        <main class="spatial-stage relative flex min-w-0 flex-1 flex-col items-center justify-between gap-3 overflow-auto p-4 md:p-6">
            <form
                @submit.prevent="runAiEdit()"
                class="glass-panel flex w-full max-w-3xl shrink-0 items-center gap-2 rounded-2xl px-3 py-2"
            >
                <input
                    x-ref="editorFileInput"
                    type="file"
                    accept=".pdf,.docx,.txt,.md,.csv,.json,.html,.jpg,.jpeg,.png,.webp,.gif"
                    @change="handleEditorUpload($event.target.files[0]); $event.target.value = ''"
                    class="hidden"
                />
                <button
                    type="button"
                    @click="$refs.editorFileInput.click()"
                    :disabled="uploading"
                    class="shrink-0 rounded-xl border border-white/15 bg-white/8 px-3 py-1.5 text-xs font-medium text-slate-200 transition hover:border-sky-400/60 disabled:opacity-50"
                    x-text="uploading ? 'Reading...' : '+ File / Photo'"
                ></button>
                <input
                    type="text"
                    x-model="aiPrompt"
                    :disabled="aiBusy"
                    placeholder="Ask AI to redesign colors, rewrite copy, or upload a resume/photo..."
                    class="w-full bg-transparent px-1 py-1 text-xs text-white placeholder-slate-400 outline-none sm:text-sm"
                />
                <button
                    type="submit"
                    :disabled="aiBusy || aiPrompt.trim().length < 4"
                    class="shrink-0 rounded-xl px-3.5 py-1.5 text-xs font-semibold text-slate-950 transition hover:brightness-110 disabled:opacity-45"
                    style="background: linear-gradient(110deg, var(--wb-accent-a), var(--wb-accent-b));"
                    x-text="aiBusy ? 'Applying...' : 'AI Edit'"
                ></button>
            </form>
            <p x-show="aiError" x-cloak class="text-xs font-medium text-rose-300" x-text="aiError"></p>

            <div
                :class="viewportClass"
                :style="stage3d
                    ? 'transform: perspective(1500px) rotateX(4deg) rotateY(-6deg) scale(0.94); box-shadow: 0 38px 90px rgba(0,0,0,0.68), 0 0 0 1px rgba(56,189,248,0.4);'
                    : 'transform: perspective(1500px) rotateX(0deg) rotateY(0deg) scale(1); box-shadow: 0 24px 70px rgba(0,0,0,0.52), 0 0 0 1px rgba(255,255,255,0.16);'"
                class="min-h-[540px] w-full flex-1 overflow-hidden rounded-2xl bg-white transition-all duration-500 ease-out"
            >
                <iframe x-ref="previewFrame" title="Live website preview" sandbox="allow-scripts allow-same-origin" class="h-full w-full border-0"></iframe>
            </div>
        </main>

        {{-- Right frosted glass inspector --}}
        <aside class="hidden w-80 shrink-0 overflow-y-auto border-l border-white/10 bg-[#080f1f]/65 p-4 backdrop-blur-xl lg:block">
            <template x-if="selectedSection">
                <div class="space-y-4">
                    <div>
                        <h2 class="text-sm font-semibold text-white" x-text="sectionLabels[selectedSection.type] || selectedSection.type"></h2>
                        <p class="mt-0.5 text-xs text-slate-400">Choose a layout style and edit content.</p>
                    </div>

                    <div>
                        <span class="mb-1.5 block text-xs font-medium text-slate-300">Layout variant</span>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="v in (sectionVariants[selectedSection.type] || [])" :key="v">
                                <button
                                    type="button"
                                    @click="mutate(() => { selectedSection.variant = v; })"
                                    :class="selectedSection.variant === v ? 'border-sky-400 bg-sky-400/20 text-white' : 'border-white/12 bg-white/5 text-slate-300 hover:border-white/30'"
                                    class="rounded-lg border px-2.5 py-1 text-xs font-medium capitalize transition"
                                    x-text="v.replace('-', ' ')"
                                ></button>
                            </template>
                        </div>
                    </div>

                    <div class="space-y-3 border-t border-white/10 pt-4">
                        <template x-for="field in editableFields(selectedSection)" :key="field.key">
                            <div class="space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <label class="text-xs font-medium text-slate-300" x-text="field.label"></label>
                                    <div x-show="field.rewritable" class="flex gap-1">
                                        <button type="button" @click="rewriteField(field.key, 'shorter')" class="rounded border border-white/15 bg-white/5 px-1.5 py-0.5 text-[10px] text-slate-200 hover:border-sky-400/60">shorter</button>
                                        <button type="button" @click="rewriteField(field.key, 'punchier')" class="rounded border border-white/15 bg-white/5 px-1.5 py-0.5 text-[10px] text-slate-200 hover:border-sky-400/60">punchier</button>
                                    </div>
                                </div>
                                <template x-if="field.multiline">
                                    <textarea rows="3" :value="selectedSection.props[field.key] || ''" @input="mutate(() => { selectedSection.props[field.key] = $event.target.value; })" class="w-full rounded-lg border border-white/15 bg-black/35 px-2.5 py-1.5 text-sm text-white outline-none focus:border-sky-400/70"></textarea>
                                </template>
                                <template x-if="!field.multiline">
                                    <input type="text" :value="selectedSection.props[field.key] || ''" @input="mutate(() => { selectedSection.props[field.key] = $event.target.value; })" class="w-full rounded-lg border border-white/15 bg-black/35 px-2.5 py-1.5 text-sm text-white outline-none focus:border-sky-400/70" />
                                </template>
                            </div>
                        </template>

                        <template x-if="Array.isArray(selectedSection.props.items)">
                            <div class="space-y-2 border-t border-white/10 pt-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-medium text-slate-300">Items</span>
                                    <button type="button" @click="addItem()" class="text-xs font-medium text-sky-300 hover:text-sky-200">+ Add</button>
                                </div>
                                <template x-for="(item, idx) in selectedSection.props.items" :key="idx">
                                    <div class="space-y-1.5 rounded-lg border border-white/12 bg-white/5 p-2.5">
                                        <div class="flex justify-between text-[11px] text-slate-400">
                                            <span x-text="'Item ' + (idx + 1)"></span>
                                            <button type="button" x-show="selectedSection.props.items.length > 1" @click="mutate(() => { selectedSection.props.items.splice(idx, 1); })" class="hover:text-rose-300">Remove</button>
                                        </div>
                                        <template x-for="k in Object.keys(item)" :key="k">
                                            <input type="text" :placeholder="k" :value="item[k]" @input="mutate(() => { item[k] = $event.target.value; })" class="w-full rounded border border-white/15 bg-black/35 px-2 py-1 text-xs text-white outline-none" />
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <template x-if="Array.isArray(selectedSection.props.tiers)">
                            <div class="space-y-2 border-t border-white/10 pt-3">
                                <span class="block text-xs font-medium text-slate-300">Pricing tiers</span>
                                <template x-for="(tier, idx) in selectedSection.props.tiers" :key="idx">
                                    <div class="space-y-1.5 rounded-lg border border-white/12 bg-white/5 p-2.5">
                                        <div class="grid grid-cols-2 gap-1.5">
                                            <input type="text" :value="tier.name" @input="mutate(() => { tier.name = $event.target.value; })" class="rounded border border-white/15 bg-black/35 px-2 py-1 text-xs font-medium text-white" />
                                            <input type="text" :value="tier.price" @input="mutate(() => { tier.price = $event.target.value; })" class="rounded border border-white/15 bg-black/35 px-2 py-1 text-xs text-white" />
                                        </div>
                                        <input type="text" :value="tier.description" @input="mutate(() => { tier.description = $event.target.value; })" class="w-full rounded border border-white/15 bg-black/35 px-2 py-1 text-xs text-white" />
                                        <input type="text" :value="tier.ctaLabel" @input="mutate(() => { tier.ctaLabel = $event.target.value; })" class="w-full rounded border border-white/15 bg-black/35 px-2 py-1 text-xs text-white" />
                                        <label class="flex items-center gap-1.5 text-xs text-slate-300">
                                            <input type="checkbox" :checked="!!tier.highlighted" @change="mutate(() => { tier.highlighted = $event.target.checked; })" />
                                            Highlight plan
                                        </label>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </template>
        </aside>
    </div>

    {{-- Spatial publish confirmation modal --}}
    <div x-show="livePath" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true">
        <div class="glass-panel glow-ring w-full max-w-md rounded-2xl p-6">
            <div class="flex items-start justify-between">
                <h2 class="text-lg font-semibold text-white">Your website is live</h2>
                <button type="button" @click="livePath = null" class="text-slate-400 hover:text-white">✕</button>
            </div>
            <p class="mt-2 text-sm text-slate-300">Published in <span x-text="formattedElapsed"></span>. Your SQLite snapshot is live at:</p>
            <div class="mt-4 rounded-xl border border-white/15 bg-black/40 px-3 py-2.5 text-sm font-medium text-sky-200" x-text="livePath"></div>
            <div class="mt-5 flex gap-2">
                <a :href="livePath" target="_blank" class="flex-1 rounded-xl px-4 py-2.5 text-center text-sm font-semibold text-slate-950 transition hover:brightness-110" style="background: linear-gradient(110deg, var(--wb-accent-a), var(--wb-accent-b));">Open live site ↗</a>
                <a :href="exportUrl" class="rounded-xl border border-white/20 bg-white/5 px-4 py-2.5 text-sm font-medium text-white hover:border-white/40">HTML</a>
            </div>
        </div>
    </div>
</div>

<script>
function siteEditor(config) {
    return {
        siteId: config.siteId,
        slug: config.slug,
        status: config.status,
        doc: structuredClone(config.document),
        presets: config.presets,
        sectionLabels: config.sectionLabels,
        sectionVariants: config.sectionVariants,
        defaultSections: config.defaultSections,
        draftUrl: config.draftUrl,
        publishUrl: config.publishUrl,
        rewriteUrl: config.rewriteUrl,
        aiEditUrl: config.aiEditUrl,
        revisionsUrl: config.revisionsUrl,
        restoreBaseUrl: config.restoreBaseUrl,
        assetsUrl: config.assetsUrl,
        uploadUrl: config.uploadUrl,
        securityUrl: config.securityUrl,
        securityFixUrl: config.securityFixUrl,
        paymentsUrl: config.paymentsUrl,
        paymentsSaveUrl: config.paymentsSaveUrl,
        previewUrl: config.previewUrl,
        exportUrl: config.exportUrl,
        aiStatus: config.aiStatus,
        security: config.security,
        payments: config.payments || [],
        payForm: { provider: 'razorpay', mode: 'test', currency: 'INR', public_key: '', secret_key: '', webhook_secret: '' },
        payBusy: false,
        payNotice: '',
        revisions: config.revisions || [],
        aiPrompt: '',
        aiBusy: false,
        aiError: null,
        uploading: false,
        csrf: config.csrf,
        selectedId: config.document.pages[0]?.sections[1]?.id || config.document.pages[0]?.sections[0]?.id || null,
        leftTab: 'sections',
        viewport: 'desktop',
        stage3d: true,
        past: [],
        future: [],
        saveStatus: 'Saved',
        publishing: false,
        livePath: null,
        elapsed: 0,
        saveTimer: null,
        previewTimer: null,

        init() {
            this.refreshPreview();
            setInterval(() => { this.elapsed++; }, 1000);
            window.addEventListener('message', (event) => {
                if (event.origin !== window.location.origin) return;
                if (event.data?.type === 'WB_SELECT_SECTION' && event.data.sectionId) {
                    this.selectSection(event.data.sectionId);
                }
            });
        },

        get sections() { return this.doc.pages[0]?.sections || []; },
        get selectedSection() { return this.sections.find((s) => s.id === this.selectedId) || null; },
        get formattedElapsed() {
            return Math.floor(this.elapsed / 60) + ':' + String(this.elapsed % 60).padStart(2, '0');
        },
        get viewportClass() {
            if (this.viewport === 'mobile') return 'max-w-[390px]';
            if (this.viewport === 'tablet') return 'max-w-[768px]';
            return 'max-w-full';
        },

        snapshot() { return structuredClone(Alpine.raw(this.doc)); },

        mutate(fn) {
            this.past.push(this.snapshot());
            if (this.past.length > 35) this.past.shift();
            this.future = [];
            fn();
            this.scheduleSave();
            this.schedulePreview();
        },

        selectSection(id) {
            this.selectedId = id;
            this.schedulePreview();
        },

        addSection(type) {
            const tpl = structuredClone(this.defaultSections[type]);
            tpl.id = type + '-' + Math.random().toString(36).slice(2, 8);
            this.mutate(() => {
                const idx = this.sections.findIndex((s) => s.type === 'footer');
                if (idx >= 0) this.sections.splice(idx, 0, tpl);
                else this.sections.push(tpl);
                this.selectedId = tpl.id;
            });
        },

        removeSection(id) {
            if (this.sections.length <= 1) return;
            this.mutate(() => {
                this.doc.pages[0].sections = this.sections.filter((s) => s.id !== id);
                if (this.selectedId === id) this.selectedId = this.sections[0]?.id || null;
            });
        },

        moveSection(id, dir) {
            const list = this.sections;
            const i = list.findIndex((s) => s.id === id);
            const target = i + dir;
            if (i < 0 || target < 0 || target >= list.length) return;
            this.mutate(() => {
                const [item] = list.splice(i, 1);
                list.splice(target, 0, item);
            });
        },

        applyPreset(preset) {
            this.mutate(() => { this.doc.theme = structuredClone(preset.tokens); });
        },

        setAccent(hex) {
            this.mutate(() => { this.doc.theme.accent = hex; });
        },

        addItem() {
            const sec = this.selectedSection;
            if (!sec || !Array.isArray(sec.props.items)) return;
            const blank = {};
            Object.keys(sec.props.items[0] || { title: '', description: '' }).forEach((k) => { blank[k] = 'New ' + k; });
            this.mutate(() => { sec.props.items.push(blank); });
        },

        undo() {
            if (this.past.length === 0) return;
            this.future.unshift(this.snapshot());
            this.doc = this.past.pop();
            this.scheduleSave();
            this.schedulePreview();
        },

        redo() {
            if (this.future.length === 0) return;
            this.past.push(this.snapshot());
            this.doc = this.future.shift();
            this.scheduleSave();
            this.schedulePreview();
        },

        editableFields(sec) {
            const defs = {
                navbar: [['brand', 'Brand'], ['ctaLabel', 'Button label'], ['ctaHref', 'Button link']],
                hero: [['headline', 'Headline', true, true], ['subheadline', 'Subheadline', true, true], ['primaryCtaLabel', 'Primary button'], ['primaryCtaHref', 'Primary link'], ['secondaryCtaLabel', 'Secondary button'], ['imageUrl', 'Image URL']],
                features: [['heading', 'Heading', false, true], ['subheading', 'Subheading', true, true]],
                testimonials: [['heading', 'Heading']],
                pricing: [['heading', 'Heading'], ['subheading', 'Subheading']],
                faq: [['heading', 'Heading']],
                contact: [['heading', 'Heading'], ['subheading', 'Subheading', true], ['email', 'Email'], ['location', 'Location / hours'], ['submitLabel', 'Submit button']],
                cta: [['heading', 'Heading', false, true], ['subheading', 'Subheading', true, true], ['buttonLabel', 'Button label'], ['buttonHref', 'Button link']],
                footer: [['brand', 'Brand'], ['tagline', 'Tagline'], ['copyright', 'Copyright']],
            };
            return (defs[sec.type] || []).map(([key, label, multiline, rewritable]) => ({ key, label, multiline: !!multiline, rewritable: !!rewritable }));
        },

        async rewriteField(key, mode) {
            const sec = this.selectedSection;
            if (!sec || !sec.props[key]) return;
            const res = await fetch(this.rewriteUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                body: JSON.stringify({ text: sec.props[key], mode }),
            });
            const data = await res.json();
            if (res.ok && data.text) {
                this.mutate(() => { sec.props[key] = data.text; });
            }
        },

        schedulePreview() {
            clearTimeout(this.previewTimer);
            this.previewTimer = setTimeout(() => this.refreshPreview(), 120);
        },

        async refreshPreview() {
            const res = await fetch(this.previewUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf },
                body: JSON.stringify({ document: Alpine.raw(this.doc), selected_section_id: this.selectedId }),
            });
            if (res.ok && this.$refs.previewFrame) {
                this.$refs.previewFrame.srcdoc = await res.text();
            }
        },

        scheduleSave() {
            this.saveStatus = 'Unsaved changes';
            clearTimeout(this.saveTimer);
            this.saveTimer = setTimeout(() => this.saveDraftNow(), 600);
        },

        async saveDraftNow() {
            this.saveStatus = 'Saving...';
            try {
                const res = await fetch(this.draftUrl, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ document: Alpine.raw(this.doc), slug: this.slug }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Save failed');
                this.slug = data.slug;
                this.saveStatus = 'Saved';
            } catch {
                this.saveStatus = 'Save failed';
            }
        },

        async publishSite() {
            this.publishing = true;
            try {
                await this.saveDraftNow();
                const res = await fetch(this.publishUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Publish failed');
                this.status = 'published';
                this.livePath = data.live_path;
                this.loadRevisions();
            } finally {
                this.publishing = false;
            }
        },

        async runAiEdit() {
            const instruction = this.aiPrompt.trim();
            if (instruction.length < 4) return;
            this.aiBusy = true;
            this.aiError = null;
            this.saveStatus = 'AI editing...';
            try {
                const res = await fetch(this.aiEditUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                    body: JSON.stringify({ instruction, document: Alpine.raw(this.doc) }),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.error || data.message || 'AI edit failed');
                this.past.push(this.snapshot());
                this.future = [];
                this.doc = data.document;
                this.aiPrompt = '';
                this.saveStatus = 'AI updated (' + (data.duration_ms / 1000).toFixed(1) + 's)';
                if (data.security) this.security = data.security;
                if (data.payment_pending) {
                    this.payNotice = data.payment_pending.toUpperCase() + ' attached! Keep editing — add API keys anytime in the Pay tab.';
                    this.loadPayments();
                }
                this.schedulePreview();
                this.loadRevisions();
            } catch (e) {
                this.aiError = e.message || 'AI edit failed';
                this.saveStatus = 'AI edit failed';
            } finally {
                this.aiBusy = false;
            }
        },

        async loadRevisions() {
            const res = await fetch(this.revisionsUrl, { headers: { 'Accept': 'application/json' } });
            if (res.ok) {
                const data = await res.json();
                this.revisions = data.revisions || [];
            }
        },

        async restoreRevision(revId) {
            const res = await fetch(this.restoreBaseUrl + '/' + revId + '/restore', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (res.ok && data.document) {
                this.past.push(this.snapshot());
                this.doc = data.document;
                this.saveStatus = 'Restored #' + revId;
                this.schedulePreview();
            }
        },

        async handleEditorUpload(file) {
            if (!file) return;
            this.uploading = true;
            this.aiError = null;
            this.saveStatus = 'Uploading ' + file.name + '...';
            try {
                const fd = new FormData();
                fd.append('file', file);
                const res = await fetch(this.uploadUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                    body: fd,
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || data.error || 'Upload failed');

                if (data.is_image && data.asset?.url) {
                    this.mutate(() => {
                        const hero = this.sections.find((s) => s.type === 'hero');
                        if (hero) {
                            hero.props.imageUrl = data.asset.url;
                            hero.variant = 'split';
                            this.selectedId = hero.id;
                        }
                    });
                    this.saveStatus = 'Photo added to hero';
                } else if (data.extracted_text) {
                    this.aiPrompt = 'Update my entire website using this uploaded resume/file (keep real name, skills, projects, bio, and email): ' + data.extracted_text.slice(0, 8000);
                    if (this.aiStatus.configured) {
                        await this.runAiEdit();
                    } else {
                        this.saveStatus = 'Resume read — review prompt & apply';
                    }
                } else {
                    this.aiError = 'File uploaded, but no readable text was found inside it.';
                    this.saveStatus = 'No text extracted';
                }
            } catch (e) {
                this.aiError = e.message || 'Upload failed';
                this.saveStatus = 'Upload failed';
            } finally {
                this.uploading = false;
            }
        },

        async loadSecurity() {
            const res = await fetch(this.securityUrl, { headers: { 'Accept': 'application/json' } });
            if (res.ok) this.security = await res.json();
        },

        async autoFixSecurity() {
            const res = await fetch(this.securityFixUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
            });
            const data = await res.json();
            if (res.ok && data.document) {
                this.past.push(this.snapshot());
                this.doc = data.document;
                this.security = data.security;
                this.saveStatus = 'Security auto-fixed';
                this.schedulePreview();
            }
        },

        async loadPayments() {
            const res = await fetch(this.paymentsUrl, { headers: { 'Accept': 'application/json' } });
            if (res.ok) {
                const data = await res.json();
                this.payments = data.payments || [];
            }
        },

        async savePayment() {
            this.payBusy = true;
            this.payNotice = '';
            try {
                const res = await fetch(this.paymentsSaveUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
                    body: JSON.stringify(this.payForm),
                });
                const data = await res.json();
                if (!res.ok) throw new Error(data.message || 'Could not save gateway');
                this.payForm.public_key = '';
                this.payForm.secret_key = '';
                this.payForm.webhook_secret = '';
                if (data.security) this.security = data.security;
                await this.loadPayments();
                this.payNotice = data.payment?.status === 'configured'
                    ? 'Encrypted keys saved — checkout is live!'
                    : 'Gateway attached. Keep building and add keys whenever ready.';
            } catch (e) {
                this.payNotice = e.message || 'Error saving payment gateway';
            } finally {
                this.payBusy = false;
            }
        },

        async removePayment(provider) {
            const res = await fetch(this.paymentsSaveUrl + '/' + encodeURIComponent(provider), {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json' },
            });
            if (res.ok) {
                const data = await res.json();
                if (data.security) this.security = data.security;
                await this.loadPayments();
            }
        }
    };
}
</script>
@endsection
