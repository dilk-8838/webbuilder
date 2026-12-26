<?php

declare(strict_types=1);

namespace App\Sdlc;

class CostEstimator
{
    /**
     * Estimates equivalent API cost (USD) based on token volume.
     * Note: NVIDIA free-tier models cost $0.00 billed; this tracks paid-equivalent estimate transparently.
     */
    public static function estimateUsd(int $tokens, string $provider): float
    {
        if ($tokens <= 0) {
            return 0.0;
        }
        $ratePer1k = match (strtolower($provider)) {
            'nvidia' => 0.0005, // free tier billed $0; conservative paid-equivalent estimate
            'gemini' => 0.0004,
            'openai' => 0.0006,
            default => 0.0,
        };

        return round(($tokens / 1000) * $ratePer1k, 4);
    }

    /** @return array{range_tokens: string, est_usd: string, billing_note: string} */
    public static function complexityBudget(string $complexity): array
    {
        return match ($complexity) {
            'enterprise' => ['range_tokens' => '140k–300k', 'est_usd' => '$0.30–$0.90', 'billing_note' => 'Estimated paid equivalent; $0.00 on free NVIDIA tier'],
            'advanced' => ['range_tokens' => '60k–140k', 'est_usd' => '$0.12–$0.35', 'billing_note' => 'Estimated paid equivalent; $0.00 on free NVIDIA tier'],
            'moderate' => ['range_tokens' => '20k–45k', 'est_usd' => '$0.03–$0.10', 'billing_note' => 'Estimated paid equivalent; $0.00 on free NVIDIA tier'],
            default => ['range_tokens' => '8k–16k', 'est_usd' => '$0.01–$0.03', 'billing_note' => 'Estimated paid equivalent; $0.00 on free NVIDIA tier'],
        };
    }
}
