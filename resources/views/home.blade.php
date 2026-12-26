@extends('layouts.app')

@section('title', 'TenMin — 3D Vibe Website Studio')

@section('content')
<div
    x-data="{
        shape: 'sculpt',
        mood: 'cobalt',
        speed: 1,
        depth: 1,
        category: 'saas',
        tone: 'bold',
        presetId: 'obsidian-draft',
        businessName: '',
        description: '',
        submitting: false,
        dragging: false,
        files: [],
        addFiles(fileList) {
            const incoming = Array.from(fileList || []);
            const combined = [...this.files, ...incoming].slice(0, 6);
            this.files = combined;
            const dt = new DataTransfer();
            this.files.forEach((f) => dt.items.add(f));
            if (this.$refs.fileInput) this.$refs.fileInput.files = dt.files;
        },
        removeFile(index) {
            this.files.splice(index, 1);
            const dt = new DataTransfer();
            this.files.forEach((f) => dt.items.add(f));
            if (this.$refs.fileInput) this.$refs.fileInput.files = dt.files;
        },
        formatSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return Math.round(bytes / 1024) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
        },
        promptIdeas: [
            { label: 'Orbital SaaS', name: 'Helio Cloud', desc: 'Interactive 3D cloud analytics platform with real-time depth previews.', category: 'saas', shape: 'sculpt', mood: 'cobalt' },
            { label: 'Spatial Portfolio', name: 'Mira K.', desc: '3D product designer crafting WebGL launches, shaders, and motion systems.', category: 'portfolio', shape: 'prism', mood: 'studio' },
            { label: 'Aurora Studio', name: 'Kinetix Lab', desc: 'Boutique creative studio building immersive spatial brand websites.', category: 'local-business', shape: 'lattice', mood: 'aurora' },
            { label: 'Solar Launch', name: 'Pulse 2026', desc: 'Live keynote and interactive showcase for hardware and AI makers.', category: 'event', shape: 'rings', mood: 'solar' }
        ],
        emitScene() {
            window.dispatchEvent(new CustomEvent('tenmin:scene', {
                detail: { shape: this.shape, mood: this.mood, speed: Number(this.speed), depth: Number(this.depth) }
            }));
        },
        applyIdea(idea) {
            this.businessName = idea.name;
            this.description = idea.desc;
            this.category = idea.category;
            this.shape = idea.shape;
            this.mood = idea.mood;
            this.emitScene();
        }
    }"
    x-init="emitScene()"
    class="relative min-h-screen overflow-x-hidden bg-[#060b16] text-slate-100 transition-colors duration-500"
    style="background-color: var(--wb-void, #060b16);"
>
    {{-- Full-viewport real WebGL Three.js 3D background --}}
    <canvas
        id="wb-scene-3d"
        class="pointer-events-none fixed inset-0 z-0 h-full w-full"
        aria-hidden="true"
    ></canvas>

    {{-- Subtle radial atmospheric vignette so floating glass text stays ultra-legible --}}
    <div
        class="pointer-events-none fixed inset-0 z-[1]"
        style="background: radial-gradient(circle at 50% 42%, transparent 18%, rgba(4, 8, 18, 0.58) 72%, rgba(4, 8, 18, 0.88) 100%);"
    ></div>

    {{-- Floating navigation bar --}}
    <header class="sticky top-0 z-30 border-b border-white/10 bg-[#060b16]/45 backdrop-blur-xl">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
            @include('partials.brand-logo', ['logoClass' => 'h-10 w-auto'])
            <nav class="flex items-center gap-4 text-sm text-slate-300">
                <a href="{{ route('sdlc.index') }}" class="hidden transition hover:text-white md:inline">SDLC Studio</a>
                <a href="#studio-controls" class="hidden transition hover:text-white md:inline">3D Studio</a>
                <a href="#templates" class="hidden transition hover:text-white md:inline">Templates</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="rounded-full border border-white/20 bg-white/10 px-4 py-1.5 font-medium text-white backdrop-blur-md transition hover:border-white/40 hover:bg-white/15">My Sites</a>
                    <a href="{{ route('account') }}" class="hidden transition hover:text-white sm:inline">Account</a>
                @else
                    <a href="{{ route('login') }}" class="transition hover:text-white">Sign in</a>
                    <a href="{{ route('register') }}" class="rounded-full border border-white/20 bg-white/10 px-4 py-1.5 font-medium text-white backdrop-blur-md transition hover:border-white/40 hover:bg-white/15">Get started</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="relative z-10">
        {{-- Opening 3D Hero + Floating Vibe Prompt Box --}}
        <section class="mx-auto flex min-h-[calc(100vh-68px)] max-w-6xl flex-col items-center justify-center px-6 py-16 text-center">
            <div class="mb-6 inline-flex items-center gap-2.5 rounded-full border border-sky-400/30 bg-sky-400/10 px-4 py-1.5 text-xs font-medium text-sky-200 backdrop-blur-md">
                <img src="{{ asset('branding/logo-icon.svg') }}" alt="" class="h-4 w-4 rounded-sm" />
                <span>Seven phases. Real files. Zero black boxes.</span>
            </div>

            <h1 class="gradient-title max-w-4xl text-5xl font-semibold leading-[1.03] tracking-[-0.035em] sm:text-6xl lg:text-7xl">
                Build websites in living 3D space.
            </h1>

            <p class="mt-6 max-w-2xl text-base leading-relaxed text-slate-300 sm:text-lg">
                Describe what you want to launch, sculpt the scene in real time with WebGL lighting and depth, and move straight into a live visual preview.
            </p>

            {{-- Floating Glass Vibe-Coding Command Surface --}}
            <div class="spatial-stage mt-10 w-full max-w-3xl">
                <form
                    method="POST"
                    action="{{ route('sites.generate') }}"
                    enctype="multipart/form-data"
                    data-tilt-card
                    data-tilt-strength="4"
                    @submit="submitting = true"
                    class="tilt-card glass-panel glow-ring rounded-2xl p-4 text-left sm:p-6"
                >
                    @csrf
                    <input type="hidden" name="category" :value="category" />
                    <input type="hidden" name="tone" :value="tone" />
                    <input type="hidden" name="preset_id" :value="presetId" />

                    <div class="flex flex-wrap items-center gap-2 pb-4">
                        <template x-for="idea in promptIdeas" :key="idea.label">
                            <button
                                type="button"
                                @click="applyIdea(idea)"
                                :class="businessName === idea.name ? 'border-white/60 bg-white/18 text-white' : 'border-white/12 bg-white/5 text-slate-300 hover:border-white/30 hover:text-white'"
                                class="rounded-full border px-3 py-1 text-xs font-medium transition"
                                x-text="idea.label"
                            ></button>
                        </template>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-12">
                        <div class="sm:col-span-4">
                            <label for="business_name" class="sr-only">Site name</label>
                            <input
                                id="business_name"
                                name="business_name"
                                type="text"
                                :required="files.length === 0"
                                x-model="businessName"
                                placeholder="Your name or brand"
                                class="w-full rounded-xl border border-white/15 bg-black/35 px-3.5 py-3 text-sm text-white placeholder-slate-400 outline-none transition focus:border-sky-400/70"
                            />
                        </div>
                        <div class="sm:col-span-8">
                            <label for="description" class="sr-only">Prompt description</label>
                            <input
                                id="description"
                                name="description"
                                type="text"
                                :required="files.length === 0"
                                x-model="description"
                                placeholder="Describe your site, or just drop your resume &amp; photos below..."
                                class="w-full rounded-xl border border-white/15 bg-black/35 px-3.5 py-3 text-sm text-white placeholder-slate-400 outline-none transition focus:border-sky-400/70"
                            />
                        </div>
                    </div>

                    {{-- Drag & drop resume / document / photo uploader --}}
                    <div
                        @dragover.prevent="dragging = true"
                        @dragleave.prevent="dragging = false"
                        @drop.prevent="dragging = false; addFiles($event.dataTransfer.files)"
                        :class="dragging ? 'border-sky-400 bg-sky-400/10' : 'border-white/15 bg-black/25 hover:border-white/30'"
                        class="mt-3 rounded-xl border border-dashed px-4 py-3.5 transition"
                    >
                        <input
                            x-ref="fileInput"
                            id="attachments"
                            name="attachments[]"
                            type="file"
                            multiple
                            accept=".pdf,.docx,.txt,.md,.csv,.json,.html,.jpg,.jpeg,.png,.webp,.gif"
                            @change="addFiles($event.target.files)"
                            class="hidden"
                        />
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="text-xs text-slate-300">
                                <span class="font-medium text-white">Drop resume, docs, or photos</span>
                                <span class="text-slate-400"> · PDF, DOCX, TXT, MD, JPG, PNG, WEBP (up to 6 files, 8 MB each)</span>
                            </div>
                            <button
                                type="button"
                                @click="$refs.fileInput.click()"
                                class="rounded-lg border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-medium text-white transition hover:border-white/40 hover:bg-white/18"
                            >
                                Browse files
                            </button>
                        </div>

                        <div x-show="files.length > 0" x-cloak class="mt-3 flex flex-wrap gap-2">
                            <template x-for="(file, idx) in files" :key="file.name + '-' + idx">
                                <span class="inline-flex items-center gap-2 rounded-full border border-sky-400/35 bg-sky-400/12 px-3 py-1 text-xs text-sky-100">
                                    <span x-text="file.type.startsWith('image/') ? 'Photo' : 'File'" class="text-[10px] font-semibold text-sky-300"></span>
                                    <span class="max-w-[160px] truncate" x-text="file.name"></span>
                                    <span class="text-[10px] text-slate-300" x-text="formatSize(file.size)"></span>
                                    <button type="button" @click="removeFile(idx)" class="text-slate-300 hover:text-white" aria-label="Remove file">×</button>
                                </span>
                            </template>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2 text-xs text-slate-400">
                            <span x-show="files.length === 0">Upload a resume to auto-fill bio, skills, projects, and email</span>
                            <span x-show="files.length > 0" x-cloak class="text-sky-300" x-text="files.length + ' file(s) ready — AI will read &amp; build your site from them'"></span>
                        </div>
                        <button
                            type="submit"
                            :disabled="submitting"
                            class="inline-flex items-center justify-center rounded-xl px-5 py-2.5 text-sm font-semibold text-slate-950 transition hover:brightness-110 disabled:opacity-60"
                            style="background: linear-gradient(110deg, var(--wb-accent-a), var(--wb-accent-b));"
                        >
                            <span x-show="!submitting">Generate site</span>
                            <span x-show="submitting" x-cloak>Reading files &amp; building...</span>
                        </button>
                    </div>

                    @if ($errors->any())
                        <p class="mt-3 text-xs font-medium text-rose-300">{{ $errors->first() }}</p>
                    @endif
                </form>
            </div>
        </section>

        {{-- Live Interactive 3D Scene Studio Controls --}}
        <section id="studio-controls" class="mx-auto max-w-6xl px-6 py-20">
            <div class="spatial-stage">
                <div data-tilt-card data-tilt-strength="5" class="tilt-card glass-panel rounded-3xl p-6 sm:p-10">
                    <div class="grid gap-10 lg:grid-cols-12 lg:items-center">
                        <div class="lg:col-span-5">
                            <h2 class="text-3xl font-semibold tracking-tight text-white sm:text-4xl">
                                Direct the 3D world live.
                            </h2>
                            <p class="mt-3 text-sm leading-relaxed text-slate-300 sm:text-base">
                                Switch core geometry, studio lighting spectrum, motion velocity, and camera depth. Every change updates the WebGL scene behind this glass immediately.
                            </p>
                        </div>

                        <div class="grid gap-6 sm:grid-cols-2 lg:col-span-7">
                            <div>
                                <p class="mb-2.5 text-xs font-medium text-slate-300">Geometry core</p>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach (['sculpt' => 'Torus Knot', 'lattice' => 'Lattice', 'rings' => 'Orbital Ring', 'prism' => 'Crystal Prism'] as $id => $label)
                                        <button
                                            type="button"
                                            @click="shape = '{{ $id }}'; emitScene()"
                                            :class="shape === '{{ $id }}' ? 'border-white/60 bg-white/18 text-white' : 'border-white/12 bg-white/5 text-slate-300 hover:border-white/30'"
                                            class="rounded-xl border px-3 py-2 text-xs font-medium transition"
                                        >{{ $label }}</button>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <p class="mb-2.5 text-xs font-medium text-slate-300">Lighting mood</p>
                                <div class="grid grid-cols-2 gap-2">
                                    @foreach ([
                                        ['id' => 'cobalt', 'label' => 'Cobalt', 'dot' => '#38bdf8'],
                                        ['id' => 'aurora', 'label' => 'Aurora', 'dot' => '#2dd4bf'],
                                        ['id' => 'solar', 'label' => 'Solar', 'dot' => '#fb923c'],
                                        ['id' => 'studio', 'label' => 'Monolith', 'dot' => '#cbd5e1'],
                                    ] as $m)
                                        <button
                                            type="button"
                                            @click="mood = '{{ $m['id'] }}'; emitScene()"
                                            :class="mood === '{{ $m['id'] }}' ? 'border-white/60 bg-white/18 text-white' : 'border-white/12 bg-white/5 text-slate-300 hover:border-white/30'"
                                            class="flex items-center gap-2 rounded-xl border px-3 py-2 text-xs font-medium transition"
                                        >
                                            <span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $m['dot'] }};"></span>
                                            <span>{{ $m['label'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <div>
                                <div class="mb-2 flex justify-between text-xs text-slate-300">
                                    <label for="motion-speed">Motion speed</label>
                                    <span x-text="Number(speed).toFixed(1) + 'x'"></span>
                                </div>
                                <input
                                    id="motion-speed"
                                    type="range"
                                    min="0.2"
                                    max="2.5"
                                    step="0.1"
                                    x-model="speed"
                                    @input="emitScene()"
                                    class="h-1.5 w-full cursor-pointer appearance-none rounded-lg bg-white/15 accent-sky-400"
                                />
                            </div>

                            <div>
                                <div class="mb-2 flex justify-between text-xs text-slate-300">
                                    <label for="camera-depth">Camera distance</label>
                                    <span x-text="Number(depth).toFixed(1) + 'x'"></span>
                                </div>
                                <input
                                    id="camera-depth"
                                    type="range"
                                    min="0.5"
                                    max="2.0"
                                    step="0.1"
                                    x-model="depth"
                                    @input="emitScene()"
                                    class="h-1.5 w-full cursor-pointer appearance-none rounded-lg bg-white/15 accent-sky-400"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- 3D Layered Capability Showcase --}}
        <section id="stages" class="mx-auto max-w-6xl px-6 py-20">
            <div class="mb-12 max-w-xl">
                <h2 class="text-3xl font-semibold tracking-tight text-white sm:text-4xl">
                    Designed like a spatial canvas.
                </h2>
                <p class="mt-3 text-base text-slate-300">
                    Hover across any surface to tilt its depth planes and inspect the lighting reflection.
                </p>
            </div>

            <div class="spatial-stage grid gap-6 md:grid-cols-3">
                @foreach ([
                    ['title' => 'Real WebGL hero', 'copy' => 'Iridescent physically lit geometry, orbital rings, and 1,350 reactive particles rendered live at 60fps.', 'accent' => 'var(--wb-accent-a)'],
                    ['title' => 'Scroll choreography', 'copy' => 'Scrolling smoothly glides the camera around the core while expanding wireframe website plates outward.', 'accent' => 'var(--wb-accent-b)'],
                    ['title' => 'Layered glass depth', 'copy' => 'True 3D perspective tilt surfaces with pointer-tracked specular glow and accessible reduced-motion support.', 'accent' => '#cbd5e1'],
                ] as $item)
                    <article data-tilt-card data-tilt-strength="12" class="tilt-card glass-panel rounded-2xl p-7">
                        <div class="tilt-depth-2 mb-8 flex h-28 items-center justify-center rounded-xl border border-white/12 bg-black/30">
                            <div class="relative h-14 w-24 rounded-lg border border-white/25 bg-white/5" style="transform: rotateX(18deg) rotateY(-20deg); box-shadow: 0 18px 34px -10px {{ $item['accent'] }};">
                                <div class="absolute inset-x-2 top-2 h-1.5 w-10 rounded-full" style="background: {{ $item['accent'] }};"></div>
                                <div class="absolute inset-x-2 bottom-2.5 h-6 rounded border border-white/15 bg-white/5"></div>
                            </div>
                        </div>
                        <div class="tilt-depth-1">
                            <h3 class="text-lg font-semibold text-white">{{ $item['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-300">{{ $item['copy'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- 3D Starter Templates Shelf --}}
        <section id="templates" class="mx-auto max-w-6xl px-6 pb-28 pt-14">
            <div class="mb-10 max-w-xl">
                <h2 class="text-3xl font-semibold tracking-tight text-white sm:text-4xl">
                    Launch a starter blueprint.
                </h2>
                <p class="mt-3 text-base text-slate-300">
                    Open any spatial card straight inside the visual builder to customize sections and publish.
                </p>
            </div>

            <div class="spatial-stage grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($templates as $tpl)
                    @php $p = $presetMap[$tpl['presetId']] ?? $presets[0]; @endphp
                    <article data-tilt-card data-tilt-strength="13" class="tilt-card glass-panel flex flex-col justify-between rounded-2xl p-5">
                        <div>
                            <div class="tilt-depth-2 relative mb-5 flex h-28 flex-col justify-between overflow-hidden rounded-xl border border-white/15 p-3" style="background: linear-gradient(135deg, rgba(15,23,42,0.85), rgba(30,41,59,0.55));">
                                <div class="flex items-center justify-between">
                                    <span class="h-2 w-12 rounded-sm bg-white/80"></span>
                                    <span class="h-3 w-8 rounded-full" style="background-color: {{ $p['tokens']['accent'] }};"></span>
                                </div>
                                <div class="space-y-1.5">
                                    <span class="block h-2.5 w-4/5 rounded-sm bg-white/75"></span>
                                    <span class="block h-2 w-3/5 rounded-sm bg-white/30"></span>
                                </div>
                            </div>
                            <div class="tilt-depth-1">
                                <h3 class="text-base font-semibold text-white">{{ $tpl['name'] }}</h3>
                                <p class="mt-1.5 text-sm text-slate-300">{{ $tpl['tagline'] }}</p>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('sites.store') }}" class="tilt-depth-1 mt-6">
                            @csrf
                            <input type="hidden" name="category" value="{{ $tpl['id'] }}" />
                            <button
                                type="submit"
                                class="w-full rounded-xl border border-white/20 bg-white/10 px-3 py-2 text-sm font-medium text-white transition hover:border-white/45 hover:bg-white/20"
                            >
                                Open template
                            </button>
                        </form>
                    </article>
                @endforeach
            </div>
        </section>
    </main>

    <footer class="relative z-10 border-t border-white/10 bg-[#060b16]/60 backdrop-blur-xl">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-6 py-8 text-xs text-slate-400">
            <span class="flex items-center gap-2 font-medium text-slate-200">
                <img src="{{ asset('branding/logo-icon.svg') }}" alt="" class="h-5 w-5" />
                TenMin
            </span>
            <div class="flex flex-wrap gap-4">
                <a href="{{ route('pages.features') }}" class="hover:text-white">Features</a>
                <a href="{{ route('pages.how') }}" class="hover:text-white">How It Works</a>
                <a href="{{ route('pages.docs') }}" class="hover:text-white">Docs</a>
                <a href="{{ route('pages.security') }}" class="hover:text-white">Security</a>
                <a href="{{ route('pages.changelog') }}" class="hover:text-white">Changelog</a>
                <a href="{{ route('pages.privacy') }}" class="hover:text-white">Privacy</a>
                <a href="{{ route('pages.terms') }}" class="hover:text-white">Terms</a>
                <a href="{{ route('dashboard') }}" class="text-slate-200 hover:underline">My Sites</a>
            </div>
        </div>
    </footer>
</div>
@endsection
