<?php

declare(strict_types=1);

namespace App\Sdlc;

use App\Jobs\RunSdlcTaskJob;
use App\Models\Project;
use App\Models\ProjectPhase;
use App\Models\ProjectTask;
use App\Models\User;
use App\Services\AiClient;
use App\Services\SiteValidator;

class Orchestrator
{
    public const PHASE_NAMES = [
        1 => 'Planning, Feasibility & Foundation',
        2 => 'Requirements Analysis (SRS)',
        3 => 'System Architecture & UI/UX Design',
        4 => 'Development & Implementation',
        5 => 'Testing & Quality Assurance',
        6 => 'Deployment & Delivery',
        7 => 'Maintenance & Continuous Improvement',
    ];

    public function __construct(
        private readonly WorkspaceManager $workspace,
        private readonly CodeVerifier $verifier,
        private readonly AiClient $ai,
        private readonly BrandGenerator $brandGenerator,
        private readonly ReadmeGenerator $readmeGenerator,
    ) {}

    public function createProject(
        User $user,
        string $prompt,
        ?string $name = null,
        string $mode = 'guided',
        ?string $preferredStack = null,
    ): Project {
        $analysis = ComplexityClassifier::analyze($prompt, $preferredStack);
        $cleanName = trim((string) $name) !== ''
            ? mb_substr(trim((string) $name), 0, 80)
            : mb_substr(trim(preg_replace('/\s+/', ' ', $prompt) ?? 'New Project'), 0, 56);

        $project = Project::create([
            'user_id' => $user->id,
            'name' => $cleanName,
            'prompt' => trim($prompt),
            'project_type' => $analysis['project_type'],
            'complexity' => $analysis['complexity'],
            'mode' => in_array($mode, ['autonomous', 'guided', 'manual'], true) ? $mode : 'guided',
            'status' => 'planning',
            'selected_stack' => $analysis['selected_stack'],
            'current_phase' => 1,
            'progress_pct' => 0,
            'prompt_analysis' => $analysis,
            'memory_summary' => [
                'name' => $cleanName,
                'type' => $analysis['project_type'],
                'complexity' => $analysis['complexity'],
                'stack' => $analysis['selected_stack'],
                'modules' => $analysis['modules'],
                'needs_auth' => $analysis['needs_auth'],
                'needs_database' => $analysis['needs_database'],
                'needs_payments' => $analysis['needs_payments'],
            ],
        ]);

        // Create all 7 mandatory phases + approval gates based on control mode.
        $taskBlueprints = $this->buildTaskPlan($analysis);
        foreach (self::PHASE_NAMES as $num => $phaseName) {
            $requiresApproval = match ($project->mode) {
                'manual' => true,
                'guided' => in_array($num, [1, 2, 3, 6], true),
                default => $num === 6, // Always require explicit authorization before external deployment.
            };

            $phase = $project->phases()->create([
                'phase_number' => $num,
                'name' => $phaseName,
                'status' => $num === 1 ? 'pending' : 'pending',
                'requires_approval' => $requiresApproval,
            ]);

            foreach ($taskBlueprints[$num] ?? [] as $bp) {
                $project->tasks()->create([
                    'phase_id' => $phase->id,
                    'task_key' => $bp['key'],
                    'specialist' => $bp['specialist'],
                    'title' => $bp['title'],
                    'status' => $bp['status'] ?? 'pending',
                    'depends_on' => $bp['depends_on'] ?? [],
                    'max_attempts' => 2,
                ]);
            }
        }

        $this->workspace->ensureRoot($project);
        $this->workspace->writeFile(
            $project,
            '.sdlc/project.json',
            json_encode([
                'id' => $project->id,
                'name' => $project->name,
                'stack' => $project->selected_stack,
                'complexity' => $project->complexity,
                'mode' => $project->mode,
                'modules' => $analysis['modules'],
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'sdlc-meta',
            'scaffold',
        );

        $this->logEvent($project, 1, 'orchestrator', 'info', "Project initialized ({$analysis['project_type']}, {$analysis['complexity']}, {$analysis['selected_stack']}, mode: {$project->mode}).");
        $this->recalculateProgress($project);

        return $project->fresh(['phases.tasks']);
    }

    /**
     * Advances the project by executing runnable tasks synchronously or via queue.
     * Respects pause, cancel, approval gates, and task dependencies.
     */
    public function advance(Project $project, int $maxTasks = 10): Project
    {
        $project->refresh();
        if (in_array($project->status, ['cancelled', 'waiting_for_user_input'], true) || $project->paused_at !== null) {
            return $project;
        }

        $executed = 0;
        while ($executed < $maxTasks) {
            $project->refresh();
            if ($project->paused_at !== null || $project->status === 'cancelled') {
                break;
            }

            $phase = $this->activePhase($project);
            if (! $phase) {
                $project->update(['status' => 'completed', 'progress_pct' => 100]);
                $this->logEvent($project, 7, 'orchestrator', 'success', 'All applicable SDLC phases completed. Maintenance mode ready.');
                break;
            }

            // Ensure prerequisites from previous phase completed/verified/skipped.
            $project->update(['current_phase' => $phase->phase_number, 'status' => 'in_progress']);
            if ($phase->status === 'pending') {
                $phase->update(['status' => 'in_progress']);
                $this->logEvent($project, $phase->phase_number, 'orchestrator', 'info', "Started Phase {$phase->phase_number}: {$phase->name}.");
            }

            $task = $this->nextRunnableTask($phase);
            if (! $task) {
                // If all tasks in phase are done/verified/skipped:
                $hasOpen = $phase->tasks()->whereIn('status', ['pending', 'in_progress', 'retrying'])->exists();
                $hasFailed = $phase->tasks()->where('status', 'failed')->exists();
                if ($hasFailed) {
                    $phase->update(['status' => 'failed']);
                    $project->update(['status' => 'failed']);
                    break;
                }
                if ($hasOpen) {
                    $phase->update(['status' => 'blocked']);
                    $project->update(['status' => 'blocked']);
                    break;
                }

                // Phase finished — check approval gate before proceeding to next phase.
                if ($phase->requires_approval && $phase->approved_at === null) {
                    $phase->update(['status' => 'waiting_for_user_input']);
                    $project->update(['status' => 'waiting_for_user_input']);
                    $this->logEvent($project, $phase->phase_number, 'orchestrator', 'warn', "Phase {$phase->phase_number} finished — waiting for your approval to continue.");
                    break;
                }

                $phase->update(['status' => 'verified']);
                $this->logEvent($project, $phase->phase_number, 'orchestrator', 'success', "Phase {$phase->phase_number} verified.");
                $this->recalculateProgress($project);

                // Phase 7 remains continuously ready once reached.
                if ($phase->phase_number === 7) {
                    $project->update(['status' => 'completed']);
                    break;
                }
                continue;
            }

            $this->executeTask($project, $phase, $task);
            $this->recalculateProgress($project);
            $executed++;
        }

        return $project->fresh(['phases.tasks']);
    }

    public function dispatchNext(Project $project): void
    {
        RunSdlcTaskJob::dispatch($project->id);
    }

    public function pause(Project $project): Project
    {
        $project->update(['paused_at' => now(), 'status' => 'waiting_for_user_input']);
        $this->logEvent($project, $project->current_phase, 'orchestrator', 'warn', 'Generation paused by user.');

        return $project->fresh();
    }

    public function resume(Project $project): Project
    {
        $project->update(['paused_at' => null, 'status' => 'in_progress']);
        $this->logEvent($project, $project->current_phase, 'orchestrator', 'info', 'Generation resumed from last incomplete task.');

        return $this->advance($project, 6);
    }

    public function cancel(Project $project): Project
    {
        $project->update(['cancelled_at' => now(), 'status' => 'cancelled']);
        $project->tasks()->whereIn('status', ['pending', 'in_progress', 'retrying'])->update(['status' => 'cancelled']);
        $this->logEvent($project, $project->current_phase, 'orchestrator', 'warn', 'Generation cancelled by user.');

        return $project->fresh();
    }

    public function approvePhase(Project $project, int $phaseNumber): Project
    {
        $phase = $project->phases()->where('phase_number', $phaseNumber)->firstOrFail();
        $phase->update(['approved_at' => now(), 'status' => 'verified']);
        $project->update(['paused_at' => null, 'status' => 'in_progress']);
        $this->logEvent($project, $phaseNumber, 'orchestrator', 'success', "User approved Phase {$phaseNumber}: {$phase->name}.");

        return $this->advance($project, 6);
    }

    public function retryTask(Project $project, ProjectTask $task): Project
    {
        if ($task->attempt_count >= $task->max_attempts) {
            $task->update(['max_attempts' => $task->attempt_count + 1]);
        }
        $task->update(['status' => 'retrying', 'last_error' => null]);
        $task->phase->update(['status' => 'in_progress']);
        $project->update(['status' => 'in_progress', 'paused_at' => null]);
        $this->logEvent($project, $task->phase->phase_number, $task->specialist, 'info', "Retrying task: {$task->title}.");

        return $this->advance($project, 4);
    }

    /**
     * Phase 7 natural-language change request:
     * Impact analysis -> Checkpoint -> Targeted patch -> Verification -> Change summary.
     */
    public function applyChangeRequest(Project $project, string $instruction): array
    {
        $this->logEvent($project, 7, 'orchestrator', 'info', "Phase 7 change request: {$instruction}");

        // 1. Save recoverable checkpoint BEFORE modifying anything.
        $cp = $this->workspace->createCheckpoint($project, 'Before: '.mb_substr($instruction, 0, 70), 7);

        // 2. Targeted impact analysis + minimal file update via AI (with safe doc record fallback).
        $changedFiles = [];
        $tokens = 0;
        $targetFile = match ($project->selected_stack) {
            'laravel-sqlite' => 'resources/views/pages/home.blade.php',
            'react-vite' => 'src/App.jsx',
            default => 'public/index.html',
        };
        $existingContent = $this->workspace->readFile($project, $targetFile) ?? '';

        if ($this->ai->isConfigured()) {
            $prompt = "Target file: {$targetFile}\nChange request: {$instruction}\n\nExisting content:\n".mb_substr($existingContent, 0, 4500)
                ."\n\nReturn ONLY the complete updated file content with minimal targeted edits preserving unaffected code. No markdown fences.";
            try {
                $resp = $this->ai->complete(SpecialistRegistry::get('frontend_engineer')['system_prompt'], $prompt, 0.35, 1600);
                $updated = preg_replace('/^```[a-z]*\s*|\s*```$/i', '', trim($resp['text'])) ?? $existingContent;
                if (trim($updated) !== '' && $updated !== $existingContent) {
                    $this->workspace->writeFile($project, $targetFile, $updated, 'maintenance', 'patch');
                    $changedFiles[] = $targetFile;
                    $tokens = (int) ($resp['tokens'] ?? 0);
                }
            } catch (\Throwable $e) {
                $this->logEvent($project, 7, 'frontend_engineer', 'warn', 'AI patch unavailable — recorded change request in backlog: '.$e->getMessage());
            }
        }

        // Always append change log artifact cleanly & keep README synchronized.
        $changeLog = "# Maintenance Change Log\n\n- **Date:** ".now()->toISOString()
            ."\n- **Request:** {$instruction}"
            ."\n- **Checkpoint Before Change:** `#{$cp->id}` ({$cp->label})"
            ."\n- **Modified Files:** ".($changedFiles !== [] ? implode(', ', $changedFiles) : 'None (queued for manual review)')
            ."\n";
        $this->saveArtifact($project, 7, 'change-summary', $changeLog, 'markdown');
        $this->workspace->writeFile($project, 'docs/qa/change-log.md', $changeLog, 'docs', 'patch');
        $changedFiles[] = 'docs/qa/change-log.md';
        $this->readmeGenerator->generate($project);
        $changedFiles[] = 'README.md';

        // 3. Regression verification.
        $qa = $this->verifier->verify($project);
        $this->recordTokens($project, $tokens);
        $this->logEvent($project, 7, 'qa_engineer', $qa['failed'] === 0 ? 'success' : 'warn', "Regression check: {$qa['passed']} passed, {$qa['failed']} failed, {$qa['skipped']} skipped.");

        return [
            'checkpoint_id' => $cp->id,
            'changed_files' => $changedFiles,
            'qa' => $qa,
            'tokens_used' => $tokens,
        ];
    }

    public function executeTask(Project $project, ProjectPhase $phase, ProjectTask $task): void
    {
        $task->update([
            'status' => 'in_progress',
            'attempt_count' => $task->attempt_count + 1,
        ]);
        $this->logEvent($project, $phase->phase_number, $task->specialist, 'info', "[{$task->task_key}] {$task->title}");

        try {
            $result = match ($task->task_key) {
                'p1_plan' => $this->runP1Plan($project),
                'p1_scaffold' => $this->runP1Scaffold($project),
                'p2_srs' => $this->runP2Srs($project),
                'p3_architecture' => $this->runP3Architecture($project),
                'p3_design' => $this->runP3Design($project),
                'p4_implement' => $this->runP4Implement($project),
                'p5_qa' => $this->runP5Qa($project),
                'p6_delivery' => $this->runP6Delivery($project),
                'p7_memory' => $this->runP7Memory($project),
                default => ['tokens' => 0, 'summary' => 'No-op task'],
            };

            $tokens = (int) ($result['tokens'] ?? 0);
            $task->update([
                'status' => 'verified',
                'tokens_used' => $task->tokens_used + $tokens,
                'result_summary' => $result,
                'last_error' => null,
            ]);
            $this->recordTokens($project, $tokens);
            $this->logEvent($project, $phase->phase_number, $task->specialist, 'success', "Completed: {$task->title}".($tokens > 0 ? " ({$tokens} tokens)" : ''));
        } catch (\Throwable $e) {
            $task->update([
                'status' => 'failed',
                'last_error' => mb_substr($e->getMessage(), 0, 500),
            ]);
            $this->logEvent($project, $phase->phase_number, $task->specialist, 'error', "Failed: {$task->title} — {$e->getMessage()}");
        }
    }

    /** @return array<string, mixed> */
    private function runP1Plan(Project $project): array
    {
        $a = $project->prompt_analysis ?? ComplexityClassifier::analyze($project->prompt, $project->selected_stack);
        $budget = CostEstimator::complexityBudget($project->complexity);

        $doc = "# Phase 1: Project Plan & Feasibility — {$project->name}\n\n"
            ."## Original Prompt\n{$project->prompt}\n\n"
            ."## Classification\n- **Type:** `{$project->project_type}`\n- **Complexity:** `{$project->complexity}`\n- **Selected Stack:** `{$project->selected_stack}`\n- **Reasoning:** {$a['stack_reason']}\n\n"
            ."## Planned Modules\n".implode("\n", array_map(fn ($m) => "- `{$m}`", $a['modules'] ?? []))."\n\n"
            ."## Feasibility & Cost Estimate\n- **Database Needed:** ".($a['needs_database'] ? 'Yes' : 'No')
            ."\n- **Auth Needed:** ".($a['needs_auth'] ? 'Yes' : 'No')
            ."\n- **Payments Needed:** ".($a['needs_payments'] ? 'Yes (non-blocking pending keys)' : 'No')
            ."\n- **Estimated Tokens:** {$budget['range_tokens']} ({$budget['est_usd']} — {$budget['billing_note']})\n\n"
            ."## Risk Register\n- Free LLM latency/rate limits → mitigated with compact JSON patches and resumable checkpoints.\n- External credentials (payments/email/hosting) → deferred cleanly without blocking build.\n";

        $this->saveArtifact($project, 1, 'planning-report', $doc, 'markdown');
        $this->workspace->writeFile($project, 'docs/planning/overview.md', $doc, 'docs', 'scaffold');

        return ['tokens' => 0, 'artifacts' => ['planning-report']];
    }

    /** @return array<string, mixed> */
    private function runP1Scaffold(Project $project): array
    {
        $a = $project->prompt_analysis ?? ComplexityClassifier::analyze($project->prompt, $project->selected_stack);
        $slug = SiteValidator::slugify($project->name, 'project');
        $bp = StackBlueprints::scaffold($project->selected_stack, $project->name, $slug, $a);

        foreach ($bp['dirs'] as $dir) {
            $this->workspace->makeDir($project, $dir);
        }
        foreach ($bp['files'] as $rel => $content) {
            $this->workspace->writeFile($project, $rel, $content, 'scaffold', 'scaffold');
        }
        $this->workspace->createCheckpoint($project, 'Phase 1 Initial Scaffold', 1, array_keys($bp['files']));
        $this->workspace->makeDir($project, 'docs/branding');
        $this->workspace->makeDir($project, 'public/assets/branding');
        $this->readmeGenerator->generate($project);

        return ['tokens' => 0, 'dirs_created' => count($bp['dirs']) + 2, 'files_created' => count($bp['files'])];
    }

    /** @return array<string, mixed> */
    private function runP2Srs(Project $project): array
    {
        $a = $project->prompt_analysis ?? [];
        $reqs = [
            ['req_id' => 'FR-001', 'category' => 'FR', 'priority' => 'critical', 'description' => "Core homepage & value proposition tailored to: {$project->name}", 'acceptance_criteria' => 'Page renders cleanly on desktop/tablet/mobile with clear primary CTA.'],
            ['req_id' => 'FR-002', 'category' => 'FR', 'priority' => 'high', 'description' => 'Navigation menu and working section/page links.', 'acceptance_criteria' => 'Every link resolves to a valid section or route with zero 404s.'],
            ['req_id' => 'FR-003', 'category' => 'FR', 'priority' => 'high', 'description' => 'Contact / inquiry workflow with input validation.', 'acceptance_criteria' => 'Invalid emails rejected; valid submissions handled safely.'],
            ['req_id' => 'UI-001', 'category' => 'UI', 'priority' => 'high', 'description' => 'Consistent project-specific visual identity, typography, and spacing.', 'acceptance_criteria' => 'Responsive breakpoints verified with readable contrast.'],
            ['req_id' => 'SEC-001', 'category' => 'SEC', 'priority' => 'critical', 'description' => 'No hardcoded secrets, unsafe URLs, or inline script injection.', 'acceptance_criteria' => 'Automated secret & XSS scan passes with 0 findings.'],
            ['req_id' => 'NFR-001', 'category' => 'NFR', 'priority' => 'medium', 'description' => 'Fast load time, semantic HTML, and SEO title/meta description.', 'acceptance_criteria' => 'Valid title and description tags present.'],
            ['req_id' => 'BRAND-001', 'category' => 'UI', 'priority' => 'high', 'description' => 'Coherent brand identity with original SVG logo, favicon, tagline, and palette.', 'acceptance_criteria' => 'public/assets/branding/logo.svg and docs/branding/guidelines.md exist with valid XML.'],
            ['req_id' => 'SEO-001', 'category' => 'NFR', 'priority' => 'medium', 'description' => 'Open Graph metadata, favicon link, and concise page title/description.', 'acceptance_criteria' => 'Primary entry HTML includes title, description, og:title, and favicon reference.'],
            ['req_id' => 'DOC-001', 'category' => 'DOC', 'priority' => 'high', 'description' => 'Customized README.md generated strictly from actual workspace files and stack.', 'acceptance_criteria' => 'README.md exists and every local Markdown link resolves to a real file.'],
        ];
        if (! empty($a['needs_auth'])) {
            $reqs[] = ['req_id' => 'SEC-002', 'category' => 'SEC', 'priority' => 'critical', 'description' => 'Authentication with hashed passwords, CSRF, and ownership checks.', 'acceptance_criteria' => 'Unauthenticated users denied protected routes; cross-user access returns 403.'];
        }
        if (! empty($a['needs_payments'])) {
            $reqs[] = ['req_id' => 'FR-004', 'category' => 'FR', 'priority' => 'high', 'description' => 'Non-blocking payment gateway integration (Razorpay/Stripe/PayPal).', 'acceptance_criteria' => 'App operates cleanly while keys are pending and encrypts keys once added.'];
        }

        foreach ($reqs as $r) {
            $project->requirements()->updateOrCreate(
                ['req_id' => $r['req_id']],
                array_merge($r, ['status' => 'specified']),
            );
        }

        $md = "# Phase 2: Software Requirements Specification (SRS)\n\n| ID | Category | Priority | Requirement | Acceptance Criteria |\n| --- | --- | --- | --- | --- |\n";
        foreach ($reqs as $r) {
            $md .= "| {$r['req_id']} | {$r['category']} | {$r['priority']} | {$r['description']} | {$r['acceptance_criteria']} |\n";
        }
        $this->saveArtifact($project, 2, 'srs', $md, 'markdown');
        $this->workspace->writeFile($project, 'docs/requirements/srs.md', $md, 'docs', 'scaffold');

        return ['tokens' => 0, 'requirements_count' => count($reqs)];
    }

    /** @return array<string, mixed> */
    private function runP3Architecture(Project $project): array
    {
        $a = $project->prompt_analysis ?? [];
        $hld = "# Phase 3: High-Level & Low-Level Design — {$project->name}\n\n"
            ."- **Stack:** `{$project->selected_stack}`\n"
            ."- **Complexity:** `{$project->complexity}`\n"
            .'- **Modules:** '.implode(', ', $a['modules'] ?? [])."\n"
            ."- **Security:** Output escaping, safe URL protocol allowlist, CSRF on forms, secret-free `.env.example`.\n"
            .'- **Database:** '.(! empty($a['needs_database']) ? 'Normalized SQLite schema with foreign keys & indexes.' : 'None required for static tier.')."\n";

        $this->saveArtifact($project, 3, 'hld-lld', $hld, 'markdown');
        $this->workspace->writeFile($project, 'docs/architecture/design.md', $hld, 'docs', 'scaffold');

        return ['tokens' => 0, 'artifacts' => ['hld-lld']];
    }

    /** @return array<string, mixed> */
    private function runP3Design(Project $project): array
    {
        $generated = $this->brandGenerator->generate($project);
        $brand = $generated['brand'];
        $tokens = (int) $generated['tokens'];

        $design = [
            'name' => $brand['name'],
            'tagline' => $brand['tagline'],
            'palette' => $brand['palette'],
            'font' => $brand['typography']['body'],
            'typography' => $brand['typography'],
            'logo_style' => $brand['logo_style'],
            'hero_layout' => 'split',
            'direction' => 'Modern high-contrast responsive interface tailored to '.$project->project_type,
        ];

        $json = json_encode($design, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        $this->saveArtifact($project, 3, 'design-system', $json, 'json');
        $this->saveArtifact($project, 3, 'brand-guidelines', (string) $this->workspace->readFile($project, 'docs/branding/guidelines.md'), 'markdown');
        $this->workspace->writeFile($project, 'docs/architecture/design-system.json', $json, 'docs', $tokens > 0 ? 'ai' : 'scaffold');

        $project->requirements()->where('category', 'UI')->update(['design_ref' => 'docs/architecture/design-system.json']);
        $project->requirements()->where('req_id', 'BRAND-001')->update(['design_ref' => 'docs/branding/guidelines.md']);

        return ['tokens' => $tokens, 'palette' => $design['palette'], 'tagline' => $brand['tagline'], 'logo_style' => $brand['logo_style']];
    }

    /** @return array<string, mixed> */
    private function runP4Implement(Project $project): array
    {
        $designArtifact = $project->artifacts()->where('kind', 'design-system')->first();
        $design = $designArtifact ? (json_decode($designArtifact->content, true) ?: []) : [];
        $pal = $design['palette'] ?? ['bg' => '#0b1120', 'surface' => '#111827', 'text' => '#f8fafc', 'muted' => '#94a3b8', 'accent' => '#38bdf8'];

        $headline = $project->name;
        $subheadline = mb_substr($project->prompt, 0, 220);
        $features = [
            ['title' => 'Clear architecture', 'description' => 'Structured and maintainable from day one.'],
            ['title' => 'Responsive design', 'description' => 'Looks sharp across desktop, tablet, and mobile.'],
            ['title' => 'Security-first setup', 'description' => 'Safe links, zero exposed secrets, clean output escaping.'],
        ];
        $tokens = 0;

        if ($this->ai->isConfigured()) {
            try {
                $resp = $this->ai->complete(
                    SpecialistRegistry::get('frontend_engineer')['system_prompt'],
                    "Write crisp homepage copy as raw JSON {headline, subheadline, cta, features:[{title,description},{title,description},{title,description}]} for: {$project->name} — {$project->prompt}.",
                    0.45,
                    480,
                );
                $tokens = (int) ($resp['tokens'] ?? 0);
                $parsed = AiClient::extractJsonObject($resp['text']);
                if (! empty($parsed['headline'])) {
                    $headline = trim(strip_tags((string) $parsed['headline']));
                }
                if (! empty($parsed['subheadline'])) {
                    $subheadline = trim(strip_tags((string) $parsed['subheadline']));
                }
                if (! empty($parsed['features']) && is_array($parsed['features'])) {
                    $features = array_slice(array_values(array_filter($parsed['features'], fn ($f) => is_array($f) && ! empty($f['title']))), 0, 3);
                }
            } catch (\Throwable) {
                // Keep clean deterministic fallback copy.
            }
        }

        $safeName = e($project->name);
        $safeHead = e($headline);
        $safeSub = e($subheadline);
        $cardsHtml = '';
        foreach ($features as $f) {
            $cardsHtml .= '<article class="card"><h3>'.e((string) $f['title']).'</h3><p>'.e((string) ($f['description'] ?? '')).'</p></article>';
        }

        $css = ":root{--bg:{$pal['bg']};--surface:{$pal['surface']};--text:{$pal['text']};--muted:{$pal['muted']};--accent:{$pal['accent']};}"
            ."*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font-family:system-ui,-apple-system,sans-serif;line-height:1.6}"
            .".wrap{max-width:1080px;margin:0 auto;padding:24px}.nav{display:flex;justify-content:space-between;align-items:center;padding:16px 0;border-bottom:1px solid rgba(148,163,184,.2)}"
            .".btn{background:var(--accent);color:#0b1120;padding:10px 20px;border-radius:10px;text-decoration:none;font-weight:600;display:inline-block}"
            .".hero{padding:80px 0 56px}.hero h1{font-size:clamp(2.2rem,5vw,3.8rem);line-height:1.08;margin:0 0 16px}.muted{color:var(--muted);max-width:640px}"
            .".grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:20px;margin:32px 0}"
            .".card{background:var(--surface);border:1px solid rgba(148,163,184,.2);border-radius:14px;padding:24px}"
            ."footer{border-top:1px solid rgba(148,163,184,.2);padding:28px 0;color:var(--muted);font-size:14px}";

        $html = "<!doctype html>\n<html lang=\"en\"><head><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1\">"
            ."<title>{$safeName}</title><meta name=\"description\" content=\"{$safeSub}\">"
            ."<meta property=\"og:title\" content=\"{$safeName}\"><meta property=\"og:description\" content=\"{$safeSub}\">"
            ."<link rel=\"icon\" type=\"image/svg+xml\" href=\"favicon.svg\"><link rel=\"stylesheet\" href=\"assets/style.css\"></head>"
            ."<body><div class=\"wrap\"><header class=\"nav\"><span style=\"display:inline-flex;align-items:center;gap:10px\"><img src=\"assets/branding/logo.svg\" width=\"28\" height=\"28\" alt=\"\"><strong>{$safeName}</strong></span><a class=\"btn\" href=\"#contact\">Get started</a></header>"
            ."<main><section class=\"hero\"><h1>{$safeHead}</h1><p class=\"muted\">{$safeSub}</p><p style=\"margin-top:24px\"><a class=\"btn\" href=\"#features\">Explore</a></p></section>"
            ."<section id=\"features\" class=\"grid\">{$cardsHtml}</section>"
            ."<section id=\"contact\" class=\"card\"><h2>Get in touch</h2><p class=\"muted\">Ready to start? Reach out anytime.</p></section></main>"
            ."<footer>© ".date('Y')." {$safeName}. Generated via TenMin 7-Phase SDLC Engine.</footer></div></body></html>\n";

        $written = [];
        if ($project->selected_stack === 'react-vite') {
            $appJsx = "export default function App() {\n  return (\n    <div className=\"wrap\">\n      <header className=\"nav\"><strong>{$safeName}</strong><a className=\"btn\" href=\"#contact\">Get started</a></header>\n      <main>\n        <section className=\"hero\"><h1>{$safeHead}</h1><p className=\"muted\">{$safeSub}</p></section>\n        <section id=\"features\" className=\"grid\">{$cardsHtml}</section>\n      </main>\n    </div>\n  );\n}\n";
            $this->workspace->writeFile($project, 'src/App.jsx', $appJsx, 'frontend', $tokens > 0 ? 'ai' : 'scaffold');
            $this->workspace->writeFile($project, 'src/styles/index.css', $css, 'frontend', 'scaffold');
            $written = ['src/App.jsx', 'src/styles/index.css'];
        } elseif ($project->selected_stack === 'laravel-sqlite') {
            $blade = "@extends('layouts.app')\n@section('title', '{$safeName}')\n@section('content')\n<style>{$css}</style>\n<div class=\"wrap\"><header class=\"nav\"><strong>{$safeName}</strong><a class=\"btn\" href=\"#contact\">Get started</a></header><main><section class=\"hero\"><h1>{$safeHead}</h1><p class=\"muted\">{$safeSub}</p></section><section id=\"features\" class=\"grid\">{$cardsHtml}</section></main><footer>© ".date('Y')." {$safeName}</footer></div>\n@endsection\n";
            $this->workspace->writeFile($project, 'resources/views/pages/home.blade.php', $blade, 'frontend', $tokens > 0 ? 'ai' : 'scaffold');
            $written = ['resources/views/pages/home.blade.php'];
        } else {
            $this->workspace->writeFile($project, 'public/index.html', $html, 'frontend', $tokens > 0 ? 'ai' : 'scaffold');
            $this->workspace->writeFile($project, 'public/assets/style.css', $css, 'frontend', 'scaffold');
            $written = ['public/index.html', 'public/assets/style.css'];
        }

        $project->requirements()->whereIn('category', ['FR', 'UI'])->update([
            'file_ref' => $written[0],
            'status' => 'implemented',
        ]);
        $this->readmeGenerator->generate($project);
        $project->requirements()->where('req_id', 'DOC-001')->update([
            'file_ref' => 'README.md',
            'status' => 'implemented',
        ]);
        $this->workspace->createCheckpoint($project, 'Phase 4 Implementation Snapshot', 4, array_merge($written, ['README.md']));

        return ['tokens' => $tokens, 'files_written' => array_merge($written, ['README.md'])];
    }

    /** @return array<string, mixed> */
    private function runP5Qa(Project $project): array
    {
        $report = $this->verifier->verify($project);

        // Register real defects discovered during Tier 1 verification.
        foreach ($report['defects'] as $idx => $def) {
            $id = 'DEF-'.str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT);
            $project->defects()->updateOrCreate(
                ['defect_id' => $id],
                [
                    'severity' => $def['severity'],
                    'description' => $def['description'],
                    'root_cause' => $def['root_cause'],
                    'status' => 'open',
                ],
            );
        }

        if ($report['failed'] === 0) {
            $project->requirements()->update([
                'test_ref' => 'docs/qa/report.md',
                'status' => 'verified',
            ]);
        }

        $md = "# Phase 5: QA & Security Verification Report\n\n"
            ."- **Score:** {$report['score']}/100\n- **Passed:** {$report['passed']} | **Failed:** {$report['failed']} | **Skipped (honest):** {$report['skipped']}\n\n"
            ."| Check | Category | Status | Detail |\n| --- | --- | --- | --- |\n";
        foreach ($report['checks'] as $c) {
            $md .= "| {$c['id']} | {$c['category']} | {$c['status']} | {$c['detail']} |\n";
        }

        $this->saveArtifact($project, 5, 'qa-report', $md, 'markdown');
        $this->workspace->writeFile($project, 'docs/qa/report.md', $md, 'docs', 'scaffold');

        return ['tokens' => 0, 'score' => $report['score'], 'passed' => $report['passed'], 'failed' => $report['failed'], 'skipped' => $report['skipped']];
    }

    /** @return array<string, mixed> */
    private function runP6Delivery(Project $project): array
    {
        $guide = "# Phase 6: Deployment & Delivery Guide — {$project->name}\n\n"
            ."- **Export:** Download the secret-stripped ZIP archive directly from the SDLC Studio.\n"
            ."- **Stack:** `{$project->selected_stack}`\n"
            ."- **Rollback Plan:** Restore any previous checkpoint from the History panel before redeploying.\n"
            ."- **Secrets:** `.env` files are strictly excluded from exports; configure environment variables on your target host.\n";

        $this->saveArtifact($project, 6, 'deployment-guide', $guide, 'markdown');
        $this->workspace->writeFile($project, 'docs/deployment/guide.md', $guide, 'docs', 'scaffold');

        return ['tokens' => 0, 'artifacts' => ['deployment-guide']];
    }

    /** @return array<string, mixed> */
    private function runP7Memory(Project $project): array
    {
        $memory = [
            'name' => $project->name,
            'type' => $project->project_type,
            'complexity' => $project->complexity,
            'stack' => $project->selected_stack,
            'files_count' => $project->files()->count(),
            'requirements_count' => $project->requirements()->count(),
            'open_defects' => $project->defects()->where('status', 'open')->count(),
            'updated_at' => now()->toISOString(),
        ];
        $project->update(['memory_summary' => $memory]);
        $this->saveArtifact($project, 7, 'project-memory', json_encode($memory, JSON_PRETTY_PRINT), 'json');

        return ['tokens' => 0, 'memory' => $memory];
    }

    /** @return array<int, list<array<string, mixed>>> */
    private function buildTaskPlan(array $analysis): array
    {
        return [
            1 => [
                ['key' => 'p1_plan', 'specialist' => 'system_architect', 'title' => 'Classify scope, feasibility, stack & cost estimate', 'depends_on' => []],
                ['key' => 'p1_scaffold', 'specialist' => 'devops_engineer', 'title' => 'Physically scaffold isolated project folder structure', 'depends_on' => ['p1_plan']],
            ],
            2 => [
                ['key' => 'p2_srs', 'specialist' => 'business_analyst', 'title' => 'Generate SRS & requirements traceability matrix', 'depends_on' => ['p1_scaffold']],
            ],
            3 => [
                ['key' => 'p3_architecture', 'specialist' => 'system_architect', 'title' => 'Produce HLD/LLD & security architecture', 'depends_on' => ['p2_srs']],
                ['key' => 'p3_design', 'specialist' => 'ui_ux_designer', 'title' => 'Create tailored visual design system tokens', 'depends_on' => ['p2_srs']],
            ],
            4 => [
                ['key' => 'p4_implement', 'specialist' => 'frontend_engineer', 'title' => 'Generate source code & checkpoint snapshot', 'depends_on' => ['p3_architecture', 'p3_design']],
            ],
            5 => [
                ['key' => 'p5_qa', 'specialist' => 'qa_engineer', 'title' => 'Run syntax, secret, XSS & honesty QA checks', 'depends_on' => ['p4_implement']],
            ],
            6 => [
                ['key' => 'p6_delivery', 'specialist' => 'devops_engineer', 'title' => 'Prepare delivery package, guide & rollback plan', 'depends_on' => ['p5_qa']],
            ],
            7 => [
                ['key' => 'p7_memory', 'specialist' => 'documentation_agent', 'title' => 'Persist project memory for ongoing edits', 'depends_on' => ['p6_delivery']],
            ],
        ];
    }

    private function activePhase(Project $project): ?ProjectPhase
    {
        return $project->phases()
            ->whereNotIn('status', ['verified', 'skipped_with_reason'])
            ->orderBy('phase_number')
            ->first();
    }

    private function nextRunnableTask(ProjectPhase $phase): ?ProjectTask
    {
        $completedKeys = $phase->project->tasks()
            ->whereIn('status', ['completed', 'verified', 'skipped_with_reason'])
            ->pluck('task_key')
            ->all();

        $candidates = $phase->tasks()
            ->whereIn('status', ['pending', 'retrying'])
            ->orderBy('id')
            ->get();

        foreach ($candidates as $task) {
            $deps = $task->depends_on ?? [];
            $unmet = array_diff($deps, $completedKeys);
            if ($unmet === []) {
                return $task;
            }
        }

        return null;
    }

    private function recalculateProgress(Project $project): void
    {
        $total = $project->tasks()->where('status', '!=', 'skipped_with_reason')->count();
        $done = $project->tasks()->whereIn('status', ['completed', 'verified'])->count();
        $pct = $total > 0 ? (int) round(($done / $total) * 100) : 0;
        $project->update(['progress_pct' => $pct]);
    }

    private function recordTokens(Project $project, int $tokens): void
    {
        if ($tokens <= 0) {
            return;
        }
        $total = $project->tokens_used + $tokens;
        $project->update([
            'tokens_used' => $total,
            'estimated_cost_usd' => CostEstimator::estimateUsd($total, $this->ai->provider()),
        ]);
    }

    private function saveArtifact(Project $project, int $phase, string $kind, string $content, string $format): void
    {
        $nextVersion = ((int) $project->artifacts()->where('kind', $kind)->max('version')) + 1;
        $project->artifacts()->create([
            'phase_number' => $phase,
            'kind' => $kind,
            'version' => $nextVersion,
            'format' => $format,
            'content' => $content,
        ]);
    }

    public function logEvent(Project $project, int $phase, string $specialist, string $level, string $message, array $meta = []): void
    {
        $project->events()->create([
            'phase_number' => $phase,
            'specialist' => $specialist,
            'level' => $level,
            'message' => mb_substr($message, 0, 500),
            'meta' => $meta !== [] ? $meta : null,
            'created_at' => now(),
        ]);
    }
}
