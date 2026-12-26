<?php

declare(strict_types=1);

namespace App\Sdlc;

use App\Models\Project;

class ReadmeGenerator
{
    public function __construct(private readonly WorkspaceManager $workspace) {}

    /**
     * Generates a customized README.md derived strictly from the project's actual
     * files, stack, requirements, QA report, and environment template.
     */
    public function generate(Project $project): string
    {
        $a = $project->prompt_analysis ?? [];
        $files = $project->files()->orderBy('rel_path')->pluck('rel_path')->all();
        $brandRaw = $this->workspace->readFile($project, 'docs/branding/brand.json');
        $brand = $brandRaw ? (json_decode($brandRaw, true) ?: []) : [];
        $tagline = $brand['tagline'] ?? 'Generated via TenMin 7-Phase SDLC Engine.';
        $displayName = $brand['name'] ?? $project->name;

        $logoHeader = in_array('public/assets/branding/logo.svg', $files, true)
            ? "<p align=\"center\"><img src=\"public/assets/branding/logo.svg\" width=\"64\" alt=\"{$displayName} logo\" /></p>\n\n"
            : '';

        $treeLines = array_map(fn ($f) => "├── {$f}", array_slice($files, 0, 40));
        if (count($files) > 40) {
            $treeLines[] = '└── ... ('.(count($files) - 40).' more file(s))';
        }
        $tree = $treeLines !== [] ? implode("\n", $treeLines) : '(scaffold pending)';

        $installCmds = match ($project->selected_stack) {
            'laravel-sqlite' => "composer install\ncp .env.example .env\nphp artisan key:generate\nphp artisan migrate\nphp artisan serve",
            'react-vite' => "npm install\ncp .env.example .env\nnpm run dev",
            default => "# Serve the public/ directory with any static web server:\nnpx serve public\n# Or with PHP:\nphp -S 127.0.0.1:8080 -t public",
        };

        $buildCmds = match ($project->selected_stack) {
            'laravel-sqlite' => "php artisan config:cache\nphp artisan route:cache",
            'react-vite' => 'npm run build',
            default => '# No build step required for static HTML/CSS/JS.',
        };

        $externalReqs = [];
        if (! empty($a['needs_database'])) {
            $externalReqs[] = 'SQLite database (configured via `DB_CONNECTION=sqlite` in `.env`).';
        }
        if (! empty($a['needs_payments'])) {
            $externalReqs[] = 'Payment gateway credentials (`PAYMENT_PUBLIC_KEY` / `PAYMENT_SECRET_KEY`) — optional during local development.';
        }
        if ($externalReqs === []) {
            $externalReqs[] = 'No external paid APIs or credentials required to run locally.';
        }

        $qaFile = $this->workspace->readFile($project, 'docs/qa/report.md');
        $qaSummary = $qaFile
            ? 'See [docs/qa/report.md](docs/qa/report.md) for the actual Tier 1 verification report (syntax, secrets, XSS, SVG, SEO).'
            : 'QA verification has not been executed yet.';

        $md = "{$logoHeader}# {$displayName}\n\n"
            ."> {$tagline}\n\n"
            ."## Overview\n\n"
            ."{$project->prompt}\n\n"
            ."- **Project Type:** `{$project->project_type}`\n"
            ."- **Complexity:** `{$project->complexity}`\n"
            ."- **Technology Stack:** `{$project->selected_stack}`\n"
            .'- **Modules:** '.(implode(', ', array_map(fn ($m) => "`{$m}`", $a['modules'] ?? ['core'])))."\n\n"
            ."## Folder Structure\n\n"
            ."```text\n{$tree}\n```\n\n"
            ."## Local Setup\n\n"
            ."```bash\n{$installCmds}\n```\n\n"
            ."## Build\n\n"
            ."```bash\n{$buildCmds}\n```\n\n"
            ."## Environment & External Requirements\n\n"
            ."Copy `.env.example` to `.env` before deploying. Never commit real `.env` files.\n\n"
            .implode("\n", array_map(fn ($r) => "- {$r}", $externalReqs))."\n\n"
            ."## Verification & Quality Status\n\n"
            ."{$qaSummary}\n\n"
            ."## Known Limitations\n\n"
            ."- Visual browser tests and containerized `npm`/`composer` builds require a Tier 2 Docker runner and are reported honestly as `skipped_with_reason` in local Tier 1 QA.\n"
            ."- No third-party certifications, testimonials, or legal compliance claims are included.\n\n"
            ."## Documentation\n\n"
            ."- [Planning Overview](docs/planning/overview.md)\n"
            ."- [Software Requirements Specification](docs/requirements/srs.md)\n"
            ."- [Architecture Design](docs/architecture/design.md)\n"
            ."- [Brand Guidelines](docs/branding/guidelines.md)\n"
            ."- [Deployment Guide](docs/deployment/guide.md)\n";

        $this->workspace->writeFile($project, 'README.md', $md, 'docs', 'scaffold');

        return $md;
    }
}
