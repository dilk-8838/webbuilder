<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Symfony\Component\Process\Process;

class DocumentExtractor
{
    private const MAX_CHARS = 12_000;

    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public const DOC_EXTENSIONS = ['pdf', 'docx', 'txt', 'md', 'csv', 'json', 'html'];

    public static function isImage(UploadedFile $file): bool
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = strtolower((string) $file->getMimeType());

        return in_array($ext, self::IMAGE_EXTENSIONS, true) && str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml';
    }

    /**
     * Safely extracts plain text from an uploaded resume/document file.
     *
     * @return array{text: string, email: string|null, suggested_name: string|null, kind: string}
     */
    public static function extract(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $path = $file->getRealPath();
        $rawText = '';

        if ($path !== false && is_file($path)) {
            $rawText = match ($ext) {
                'pdf' => self::extractPdf($path),
                'docx' => self::extractDocx($path),
                'html' => strip_tags((string) file_get_contents($path)),
                'txt', 'md', 'csv', 'json' => (string) file_get_contents($path),
                default => '',
            };
        }

        $clean = self::normalizeWhitespace($rawText);
        $email = null;
        if (preg_match('/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/', $clean, $m) === 1) {
            $email = $m[0];
        }

        $firstLine = '';
        foreach (preg_split('/\R/', $clean) ?: [] as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '' && mb_strlen($trimmed) >= 2 && mb_strlen($trimmed) <= 60) {
                $firstLine = $trimmed;
                break;
            }
        }

        return [
            'text' => mb_substr($clean, 0, self::MAX_CHARS),
            'email' => $email,
            'suggested_name' => $firstLine !== '' ? $firstLine : null,
            'kind' => $ext ?: 'doc',
        ];
    }

    private static function extractPdf(string $path): string
    {
        $binary = self::findPdftotext();
        if ($binary === null) {
            return '';
        }

        // Argument array prevents shell injection; '-' outputs extracted UTF-8 text to stdout.
        $process = new Process([$binary, '-enc', 'UTF-8', '-layout', $path, '-']);
        $process->setTimeout(15);
        $process->run();

        return $process->isSuccessful() ? $process->getOutput() : '';
    }

    private static function findPdftotext(): ?string
    {
        $candidates = [
            'pdftotext',
            'C:\\Program Files\\Git\\mingw64\\bin\\pdftotext.exe',
            'C:\\Program Files (x86)\\Git\\mingw64\\bin\\pdftotext.exe',
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === 'pdftotext') {
                $probe = new Process(PHP_OS_FAMILY === 'Windows' ? ['where', 'pdftotext'] : ['which', 'pdftotext']);
                $probe->run();
                if ($probe->isSuccessful()) {
                    $found = trim(explode("\n", $probe->getOutput())[0] ?? '');
                    if ($found !== '' && is_file($found)) {
                        return $found;
                    }
                }
            } elseif (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private static function extractDocx(string $path): string
    {
        if (! class_exists(\ZipArchive::class)) {
            return '';
        }

        $zip = new \ZipArchive;
        if ($zip->open($path) !== true) {
            return '';
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        if (! is_string($xml) || $xml === '') {
            return '';
        }

        // Disable network entity loading and preserve paragraph breaks before stripping tags.
        $prev = libxml_use_internal_errors(true);
        $withBreaks = (string) preg_replace('/<\/(w:p|w:tr|w:br)>/', "\n", $xml);
        $text = html_entity_decode(strip_tags($withBreaks), ENT_QUOTES | ENT_XML1, 'UTF-8');
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        return $text;
    }

    private static function normalizeWhitespace(string $text): string
    {
        $utf8 = mb_convert_encoding($text, 'UTF-8', 'UTF-8');
        $lines = array_map(
            fn (string $line) => trim((string) preg_replace('/[ \t]+/', ' ', $line)),
            preg_split('/\R/', (string) $utf8) ?: [],
        );
        $lines = array_values(array_filter($lines, fn (string $l) => $l !== ''));

        return implode("\n", $lines);
    }
}
