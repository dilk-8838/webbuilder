<?php

declare(strict_types=1);

namespace App\Services;

class CopyRewriter
{
    public static function rewrite(string $text, string $mode): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', $text));
        if ($clean === '') {
            return '';
        }

        if ($mode === 'shorter') {
            $first = trim(preg_split('/[.!?]/', $clean)[0] ?: $clean);
            $words = explode(' ', $first);
            if (count($words) <= 10) {
                return rtrim($first, '.!?').'.';
            }

            return rtrim(implode(' ', array_slice($words, 0, 9)), ',;:-').'.';
        }

        if ($mode === 'punchier') {
            $stripped = trim((string) preg_replace(
                '/\b(very|really|just|actually|simply|help you|we provide|in order to)\b\s*/i',
                '',
                $clean,
            ));
            $stripped = (string) preg_replace('/\s+/', ' ', $stripped);
            $out = ucfirst($stripped);

            return preg_match('/[.!?]$/', $out) === 1 ? $out : $out.'.';
        }

        $softened = (string) preg_replace(
            ['/\b(utilize|leverage)\b/i', '/\bcommence\b/i', '/\bendeavor\b/i', '/\b(solution|synergy)\b/i'],
            ['use', 'start', 'try', 'tool'],
            $clean,
        );
        $out = ucfirst($softened);

        return preg_match('/[.!?]$/', $out) === 1 ? $out : $out.'.';
    }
}
