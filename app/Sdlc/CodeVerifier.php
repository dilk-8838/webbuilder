<?php

declare(strict_types=1);

namespace App\Sdlc;

use App\Models\Project;
use Symfony\Component\Process\Process;

class CodeVerifier
{
    public function __construct(private readonly WorkspaceManager $workspace) {}

    /**
     * Runs safe Tier 1 verification against files inside the isolated workspace.
     * Never executes arbitrary generated code or leaks platform secrets into subprocesses.
     *
     * @return array{
     *   score: int,
     *   passed: int,
     *   failed: int,
     *   skipped: int,
     *   checks: list<array{id: string, category: string, status: string, detail: string}>,
     *   defects: list<array{severity: string, description: string, root_cause: string, file: string}>
     * }
     */
    public function verify(Project $project): array
    {
        $checks = [];
        $defects = [];
        $passed = 0;
        $failed = 0;
        $skipped = 0;

        $files = $project->files()->get();
        $secretRegex = '/(nvapi-[A-Za-z0-9_\-]{10,}|sk-[A-Za-z0-9]{20,}|AIza[0-9A-Za-z_\-]{30,}|rzp_live_[A-Za-z0-9]+|BEGIN (RSA |EC )?PRIVATE KEY)/';
        $xssRegex = '/(javascript:|vbscript:|\beval\s*\(|\bonerror\s*=)/i';

        $phpChecked = 0;
        $phpErrors = [];
        $jsonChecked = 0;
        $jsonErrors = [];
        $secretHits = [];
        $xssHits = [];

        foreach ($files as $file) {
            $rel = $file->rel_path;
            $content = $this->workspace->readFile($project, $rel);
            if ($content === null) {
                continue;
            }

            if (preg_match($secretRegex, $content) === 1 && ! str_starts_with($rel, 'docs/')) {
                $secretHits[] = $rel;
            }

            if (! str_starts_with($rel, 'docs/') && preg_match('/\.(html|php|js|jsx|ts|tsx)$/i', $rel) === 1) {
                if (preg_match($xssRegex, $content) === 1) {
                    $xssHits[] = $rel;
                }
            }

            if (str_ends_with(strtolower($rel), '.json')) {
                $jsonChecked++;
                json_decode($content, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $jsonErrors[] = "{$rel}: ".json_last_error_msg();
                }
            }

            if (str_ends_with(strtolower($rel), '.php')) {
                $phpChecked++;
                $fullPath = $this->workspace->safeResolve($project, $rel);
                // Safe php -l lint only (does NOT execute the PHP file) with stripped environment.
                $proc = new Process([PHP_BINARY, '-l', $fullPath], null, ['PATH' => getenv('PATH') ?: '']);
                $proc->setTimeout(10);
                $proc->run();
                if (! $proc->isSuccessful()) {
                    $phpErrors[] = "{$rel}: ".trim($proc->getErrorOutput() ?: $proc->getOutput());
                }
            }
        }

        // Record Secret Scan
        if ($secretHits === []) {
            $passed++;
            $checks[] = ['id' => 'secret-scan', 'category' => 'security', 'status' => 'passed', 'detail' => 'No hardcoded API keys or private keys detected across workspace files.'];
        } else {
            $failed++;
            $checks[] = ['id' => 'secret-scan', 'category' => 'security', 'status' => 'failed', 'detail' => 'Potential secrets found in: '.implode(', ', $secretHits)];
            foreach ($secretHits as $hit) {
                $defects[] = ['severity' => 'critical', 'description' => "Potential hardcoded secret in {$hit}", 'root_cause' => 'Credential pattern matched in generated source.', 'file' => $hit];
            }
        }

        // Record XSS / Unsafe JS Scan
        if ($xssHits === []) {
            $passed++;
            $checks[] = ['id' => 'xss-scan', 'category' => 'security', 'status' => 'passed', 'detail' => 'No eval(), javascript:, vbscript:, or inline onerror= patterns detected.'];
        } else {
            $failed++;
            $checks[] = ['id' => 'xss-scan', 'category' => 'security', 'status' => 'failed', 'detail' => 'Unsafe script pattern in: '.implode(', ', $xssHits)];
            foreach ($xssHits as $hit) {
                $defects[] = ['severity' => 'high', 'description' => "Unsafe script pattern in {$hit}", 'root_cause' => 'Inline handler or unsafe protocol found.', 'file' => $hit];
            }
        }

        // Record JSON Validation
        if ($jsonErrors === []) {
            $passed++;
            $checks[] = ['id' => 'json-syntax', 'category' => 'syntax', 'status' => 'passed', 'detail' => "Validated {$jsonChecked} JSON file(s) with zero syntax errors."];
        } else {
            $failed++;
            $checks[] = ['id' => 'json-syntax', 'category' => 'syntax', 'status' => 'failed', 'detail' => implode(' | ', $jsonErrors)];
            foreach ($jsonErrors as $err) {
                $defects[] = ['severity' => 'high', 'description' => $err, 'root_cause' => 'Invalid JSON syntax.', 'file' => explode(':', $err)[0]];
            }
        }

        // Record PHP Lint
        if ($phpChecked > 0) {
            if ($phpErrors === []) {
                $passed++;
                $checks[] = ['id' => 'php-lint', 'category' => 'syntax', 'status' => 'passed', 'detail' => "php -l passed on {$phpChecked} PHP file(s)."];
            } else {
                $failed++;
                $checks[] = ['id' => 'php-lint', 'category' => 'syntax', 'status' => 'failed', 'detail' => implode(' | ', $phpErrors)];
                foreach ($phpErrors as $err) {
                    $defects[] = ['severity' => 'critical', 'description' => $err, 'root_cause' => 'PHP syntax error.', 'file' => explode(':', $err)[0]];
                }
            }
        } else {
            $skipped++;
            $checks[] = ['id' => 'php-lint', 'category' => 'syntax', 'status' => 'skipped_with_reason', 'detail' => 'No PHP files in selected stack.'];
        }

        // Brand SVG XML validity check
        $logoSvg = $this->workspace->readFile($project, 'public/assets/branding/logo.svg');
        if ($logoSvg !== null) {
            $prev = libxml_use_internal_errors(true);
            $xml = simplexml_load_string($logoSvg);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
            if ($xml !== false && strtolower($xml->getName()) === 'svg') {
                $passed++;
                $checks[] = ['id' => 'brand-svg', 'category' => 'branding', 'status' => 'passed', 'detail' => 'Generated brand logo SVG is well-formed XML.'];
            } else {
                $failed++;
                $checks[] = ['id' => 'brand-svg', 'category' => 'branding', 'status' => 'failed', 'detail' => 'public/assets/branding/logo.svg is invalid SVG XML.'];
                $defects[] = ['severity' => 'medium', 'description' => 'Invalid logo SVG XML', 'root_cause' => 'Malformed SVG output.', 'file' => 'public/assets/branding/logo.svg'];
            }
        } else {
            $skipped++;
            $checks[] = ['id' => 'brand-svg', 'category' => 'branding', 'status' => 'skipped_with_reason', 'detail' => 'Logo SVG not generated yet.'];
        }

        // SEO metadata + cross-page internal link check across ALL static HTML pages
        $htmlFiles = $files->filter(fn ($f) => str_starts_with($f->rel_path, 'public/') && str_ends_with(strtolower($f->rel_path), '.html'));
        if ($htmlFiles->isNotEmpty()) {
            $missingMeta = [];
            $brokenHtmlLinks = [];
            $seenTitles = [];
            $dupTitles = [];

            foreach ($htmlFiles as $hf) {
                $htmlContent = $this->workspace->readFile($project, $hf->rel_path);
                if ($htmlContent === null) {
                    continue;
                }
                if (preg_match('/<title>(.+?)<\/title>/is', $htmlContent, $tm) === 1) {
                    $titleVal = trim($tm[1]);
                    if (isset($seenTitles[$titleVal])) {
                        $dupTitles[] = "{$hf->rel_path}";
                    }
                    $seenTitles[$titleVal] = true;
                } else {
                    $missingMeta[] = "{$hf->rel_path} (title)";
                }
                if (preg_match('/name=["\']description["\']/i', $htmlContent) !== 1) {
                    $missingMeta[] = "{$hf->rel_path} (description)";
                }
                preg_match_all('/href=["\']([a-z0-9_-]+\.html)["\']/i', $htmlContent, $lm);
                foreach (array_unique($lm[1] ?? []) as $target) {
                    if ($this->workspace->readFile($project, 'public/'.$target) === null) {
                        $brokenHtmlLinks[] = "{$hf->rel_path} -> {$target}";
                    }
                }
            }

            if ($missingMeta === [] && $dupTitles === []) {
                $passed++;
                $checks[] = ['id' => 'seo-meta', 'category' => 'seo', 'status' => 'passed', 'detail' => "Validated unique <title> and meta description across {$htmlFiles->count()} HTML page(s)."];
            } else {
                $failed++;
                $detail = trim(($missingMeta ? 'Missing: '.implode(', ', array_slice($missingMeta, 0, 5)).'. ' : '').($dupTitles ? 'Duplicate titles: '.implode(', ', array_slice($dupTitles, 0, 5)) : ''));
                $checks[] = ['id' => 'seo-meta', 'category' => 'seo', 'status' => 'failed', 'detail' => $detail];
                $defects[] = ['severity' => 'medium', 'description' => $detail, 'root_cause' => 'Incomplete or duplicate HTML SEO tags.', 'file' => 'public/index.html'];
            }

            if ($brokenHtmlLinks === []) {
                $passed++;
                $checks[] = ['id' => 'multipage-links', 'category' => 'navigation', 'status' => 'passed', 'detail' => "All internal HTML links across {$htmlFiles->count()} page(s) resolve cleanly."];
            } else {
                $failed++;
                $detail = 'Broken page links: '.implode(', ', array_slice($brokenHtmlLinks, 0, 6));
                $checks[] = ['id' => 'multipage-links', 'category' => 'navigation', 'status' => 'failed', 'detail' => $detail];
                $defects[] = ['severity' => 'high', 'description' => $detail, 'root_cause' => 'Referenced internal HTML page missing.', 'file' => 'public/index.html'];
            }
        } else {
            $skipped++;
            $checks[] = ['id' => 'seo-meta', 'category' => 'seo', 'status' => 'skipped_with_reason', 'detail' => 'No static HTML pages in selected stack.'];
        }

        // README local Markdown link verification
        $readme = $this->workspace->readFile($project, 'README.md');
        if ($readme !== null) {
            preg_match_all('/\]\(([^)#\s]+)\)/', $readme, $matches);
            $brokenLinks = [];
            foreach ($matches[1] ?? [] as $target) {
                if (preg_match('/^(https?:|mailto:|#)/i', $target) === 1) {
                    continue;
                }
                if ($this->workspace->readFile($project, ltrim($target, './')) === null) {
                    $brokenLinks[] = $target;
                }
            }
            if ($brokenLinks === []) {
                $passed++;
                $checks[] = ['id' => 'readme-links', 'category' => 'docs', 'status' => 'passed', 'detail' => 'All local links in README.md resolve to real workspace files.'];
            } else {
                $failed++;
                $checks[] = ['id' => 'readme-links', 'category' => 'docs', 'status' => 'failed', 'detail' => 'Broken README links: '.implode(', ', $brokenLinks)];
                $defects[] = ['severity' => 'low', 'description' => 'Broken README links: '.implode(', ', $brokenLinks), 'root_cause' => 'Referenced file missing from workspace.', 'file' => 'README.md'];
            }
        } else {
            $skipped++;
            $checks[] = ['id' => 'readme-links', 'category' => 'docs', 'status' => 'skipped_with_reason', 'detail' => 'README.md not generated yet.'];
        }

        // Honestly mark Tier 2 checks as skipped_with_reason rather than faking results.
        $skipped++;
        $checks[] = ['id' => 'browser-visual', 'category' => 'visual', 'status' => 'skipped_with_reason', 'detail' => 'Headless Playwright visual rendering requires Tier 2 Docker sandbox container.'];
        $skipped++;
        $checks[] = ['id' => 'runtime-build', 'category' => 'integration', 'status' => 'skipped_with_reason', 'detail' => 'Full npm/composer isolated container build deferred to Tier 2 runner; static/syntax checks executed.'];

        $totalEvaluated = max(1, $passed + $failed);
        $score = (int) round(($passed / $totalEvaluated) * 100);

        return [
            'score' => $score,
            'passed' => $passed,
            'failed' => $failed,
            'skipped' => $skipped,
            'checks' => $checks,
            'defects' => $defects,
        ];
    }
}
