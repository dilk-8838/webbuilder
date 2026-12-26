<?php

declare(strict_types=1);

namespace App\Sdlc;

use App\Models\Project;
use App\Models\ProjectCheckpoint;
use App\Models\ProjectFile;
use Illuminate\Support\Str;

class WorkspaceManager
{
    public function rootDir(Project $project): string
    {
        if (! Str::isUuid($project->id)) {
            throw new \InvalidArgumentException('Invalid project UUID.');
        }

        return storage_path('app/workspaces/'.$project->id);
    }

    public function ensureRoot(Project $project): string
    {
        $root = $this->rootDir($project);
        if (! is_dir($root)) {
            mkdir($root, 0775, true);
        }

        return $root;
    }

    /**
     * Validates a relative path stays strictly inside the project's workspace root.
     * Blocks absolute paths, traversal (".."), null bytes, and symlinks.
     */
    public function safeResolve(Project $project, string $relativePath): string
    {
        $clean = str_replace('\\', '/', trim($relativePath));
        $clean = ltrim($clean, '/');

        if ($clean === '' || str_contains($clean, "\0") || preg_match('/^[a-zA-Z]:/', $clean) === 1) {
            throw new \RuntimeException('Rejected unsafe file path.');
        }

        $segments = explode('/', $clean);
        foreach ($segments as $seg) {
            if ($seg === '' || $seg === '.' || $seg === '..') {
                throw new \RuntimeException('Rejected path traversal segment.');
            }
        }

        $root = $this->ensureRoot($project);
        $realRoot = realpath($root);
        if ($realRoot === false) {
            throw new \RuntimeException('Workspace root unavailable.');
        }

        $full = $realRoot.DIRECTORY_SEPARATOR.implode(DIRECTORY_SEPARATOR, $segments);

        // If target or parent exists, verify symlinks cannot escape workspace root.
        $probe = $full;
        while (! file_exists($probe) && $probe !== $realRoot) {
            $parent = dirname($probe);
            if ($parent === $probe) {
                break;
            }
            $probe = $parent;
        }
        $realProbe = realpath($probe);
        if ($realProbe === false || ! str_starts_with($realProbe.DIRECTORY_SEPARATOR, $realRoot.DIRECTORY_SEPARATOR) && $realProbe !== $realRoot) {
            throw new \RuntimeException('Rejected symlink escape outside workspace.');
        }

        return $full;
    }

    public function makeDir(Project $project, string $relativeDir): void
    {
        $full = $this->safeResolve($project, $relativeDir);
        if (! is_dir($full)) {
            mkdir($full, 0775, true);
        }
    }

    public function writeFile(Project $project, string $relPath, string $content, string $module = 'core', string $source = 'ai'): ProjectFile
    {
        $cleanRel = str_replace('\\', '/', ltrim($relPath, '/'));
        $full = $this->safeResolve($project, $cleanRel);
        $dir = dirname($full);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        file_put_contents($full, $content, LOCK_EX);
        $hash = hash('sha256', $content);

        $existing = $project->files()->where('rel_path', $cleanRel)->first();
        if ($existing) {
            $existing->update([
                'sha256' => $hash,
                'module' => $module,
                'size_bytes' => strlen($content),
                'version' => $existing->version + 1,
                'source' => $source,
            ]);
            $this->syncInventoryFile($project);

            return $existing;
        }

        $record = $project->files()->create([
            'rel_path' => $cleanRel,
            'sha256' => $hash,
            'module' => $module,
            'size_bytes' => strlen($content),
            'version' => 1,
            'source' => $source,
        ]);
        $this->syncInventoryFile($project);

        return $record;
    }

    public function readFile(Project $project, string $relPath): ?string
    {
        $full = $this->safeResolve($project, $relPath);
        if (! is_file($full)) {
            return null;
        }

        return (string) file_get_contents($full);
    }

    /** @return array<string, array{sha256: string, content: string}> */
    public function snapshotAllFiles(Project $project): array
    {
        $snapshot = [];
        foreach ($project->files()->get() as $file) {
            $content = $this->readFile($project, $file->rel_path);
            if ($content !== null && strlen($content) <= 200_000) {
                $snapshot[$file->rel_path] = [
                    'sha256' => $file->sha256,
                    'content' => $content,
                ];
            }
        }

        return $snapshot;
    }

    /** @param list<string> $changedFiles */
    public function createCheckpoint(Project $project, string $label, int $phaseNumber, array $changedFiles = []): ProjectCheckpoint
    {
        return $project->checkpoints()->create([
            'label' => mb_substr($label, 0, 120),
            'phase_number' => $phaseNumber,
            'snapshot_files' => $this->snapshotAllFiles($project),
            'changed_files' => array_values(array_unique($changedFiles)),
            'created_at' => now(),
        ]);
    }

    public function restoreCheckpoint(Project $project, ProjectCheckpoint $checkpoint): int
    {
        $snapshot = $checkpoint->snapshot_files ?? [];
        $restored = 0;

        foreach ($snapshot as $relPath => $meta) {
            if (! is_array($meta) || ! isset($meta['content'])) {
                continue;
            }
            $this->writeFile($project, (string) $relPath, (string) $meta['content'], 'restore', 'manual');
            $restored++;
        }

        return $restored;
    }

    /**
     * Builds a secret-stripped ZIP archive of the generated project workspace.
     * Excludes .env, *.sqlite*, *.key, node_modules, vendor.
     */
    public function exportZip(Project $project): string
    {
        $root = $this->ensureRoot($project);
        $realRoot = realpath($root);
        if ($realRoot === false) {
            throw new \RuntimeException('Workspace directory unavailable.');
        }

        $zipPath = tempnam(sys_get_temp_dir(), 'sdlc_zip_');
        if ($zipPath === false) {
            throw new \RuntimeException('Could not allocate temporary ZIP file.');
        }

        $zip = new \ZipArchive;
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Could not create ZIP archive.');
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($realRoot, \FilesystemIterator::SKIP_DOTS),
        );

        foreach ($iterator as $item) {
            if (! $item->isFile() || $item->isLink()) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($item->getPathname(), strlen($realRoot) + 1));

            // Strictly skip secrets, DB files, and heavy dependencies from exports.
            if (preg_match('/(^|\/)(\.env($|\.(?!example$))|.*\.sqlite.*|.*\.key|node_modules\/|vendor\/)/i', $rel) === 1) {
                continue;
            }
            $zip->addFile($item->getPathname(), $rel);
        }

        $zip->close();

        return $zipPath;
    }

    public function deleteWorkspace(Project $project): void
    {
        if (! Str::isUuid($project->id)) {
            return;
        }
        $root = storage_path('app/workspaces/'.$project->id);
        $baseWorkspaces = realpath(storage_path('app/workspaces'));
        $realTarget = realpath($root);

        if ($baseWorkspaces === false || $realTarget === false || ! str_starts_with($realTarget, $baseWorkspaces.DIRECTORY_SEPARATOR)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($realTarget, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            if ($item->isDir() && ! $item->isLink()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($realTarget);
    }

    private function syncInventoryFile(Project $project): void
    {
        $root = $this->ensureRoot($project);
        $metaDir = $root.DIRECTORY_SEPARATOR.'.sdlc';
        if (! is_dir($metaDir)) {
            mkdir($metaDir, 0775, true);
        }
        $inventory = $project->files()->get(['rel_path', 'sha256', 'module', 'size_bytes', 'version', 'source'])->toArray();
        @file_put_contents(
            $metaDir.DIRECTORY_SEPARATOR.'file-inventory.json',
            json_encode(['project_id' => $project->id, 'files' => $inventory], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            LOCK_EX,
        );
    }
}
