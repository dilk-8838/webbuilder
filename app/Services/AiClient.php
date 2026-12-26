<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Http;

class AiClient
{
    public function provider(): string
    {
        return strtolower(trim((string) config('services.ai.provider', '')));
    }

    public function model(): string
    {
        return trim((string) config('services.ai.model', 'qwen/qwen4-35b-a3b')) ?: 'qwen/qwen4-35b-a3b';
    }

    public function baseUrl(): string
    {
        return rtrim(trim((string) config('services.ai.base_url', 'https://integrate.api.nvidia.com/v1')), '/');
    }

    public function timeout(): int
    {
        return max(5, min(90, (int) config('services.ai.timeout', 25)));
    }

    /** @return array<string, mixed> */
    private function httpOptions(): array
    {
        $caBundle = trim((string) config('services.ai.ca_bundle', ''));
        if ($caBundle !== '' && is_file($caBundle) && is_readable($caBundle)) {
            return ['verify' => $caBundle];
        }

        return [];
    }

    public function isConfigured(): bool
    {
        $key = trim((string) config('services.ai.api_key', ''));

        return $key !== '' && in_array($this->provider(), ['nvidia', 'openai', 'gemini'], true);
    }

    /** @return array{configured: bool, provider: string, model: string} */
    public function publicStatus(): array
    {
        return [
            'configured' => $this->isConfigured(),
            'provider' => $this->isConfigured() ? $this->provider() : 'local',
            'model' => $this->isConfigured() ? $this->model() : 'deterministic-template',
        ];
    }

    /**
     * Calls the configured LLM provider and returns raw text content + usage metadata.
     * Never exposes API keys in return values or exceptions.
     *
     * @return array{text: string, tokens: int|null, duration_ms: int, provider: string, model: string}
     */
    public function complete(
        string $systemPrompt,
        string $userPrompt,
        float $temperature = 0.6,
        int $maxTokens = 3000,
    ): array {
        $apiKey = trim((string) config('services.ai.api_key', ''));
        $provider = $this->provider();
        $model = $this->model();
        $started = hrtime(true);

        if ($apiKey === '' || ! in_array($provider, ['nvidia', 'openai', 'gemini'], true)) {
            throw new \RuntimeException('No AI provider configured.');
        }

        if ($provider === 'gemini') {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/'.urlencode($model).':generateContent?key='.urlencode($apiKey);
            $response = Http::withOptions($this->httpOptions())->timeout($this->timeout())->post($url, [
                'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                'contents' => [['parts' => [['text' => $userPrompt]]]],
                'generationConfig' => [
                    'temperature' => $temperature,
                    'maxOutputTokens' => $maxTokens,
                ],
            ]);

            if (! $response->successful()) {
                throw new \RuntimeException("AI request failed (HTTP {$response->status()}).");
            }

            $text = (string) ($response->json('candidates.0.content.parts.0.text') ?? '');
            $tokens = $response->json('usageMetadata.totalTokenCount');
        } else {
            // NVIDIA Integrate API and OpenAI both use the OpenAI-compatible chat/completions contract.
            $endpoint = $provider === 'nvidia'
                ? $this->baseUrl().'/chat/completions'
                : 'https://api.openai.com/v1/chat/completions';

            $payload = [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
                'temperature' => $temperature,
                'max_tokens' => $maxTokens,
            ];
            if ($provider === 'nvidia') {
                // Disable hidden reasoning buffers so JSON replies return in ~2–4s instead of timing out.
                $payload['chat_template_kwargs'] = ['enable_thinking' => false];
            }

            $response = Http::withOptions($this->httpOptions())
                ->withToken($apiKey)
                ->timeout($this->timeout())
                ->acceptJson()
                ->post($endpoint, $payload);

            if (! $response->successful()) {
                throw new \RuntimeException("AI request failed (HTTP {$response->status()}).");
            }

            $text = (string) ($response->json('choices.0.message.content') ?? '');
            $tokens = $response->json('usage.total_tokens');
        }

        $durationMs = (int) round((hrtime(true) - $started) / 1_000_000);
        if (trim($text) === '') {
            throw new \RuntimeException('AI returned an empty response.');
        }

        return [
            'text' => $text,
            'tokens' => is_numeric($tokens) ? (int) $tokens : null,
            'duration_ms' => max(1, $durationMs),
            'provider' => $provider,
            'model' => $model,
        ];
    }

    /**
     * Extracts a JSON object from raw model output (handles markdown fences or stray text).
     *
     * @return array<string, mixed>|null
     */
    public static function extractJsonObject(string $raw): ?array
    {
        $trimmed = trim($raw);

        // Strip ```json ... ``` fences if present.
        if (preg_match('/```(?:json)?\s*([\s\S]*?)```/i', $trimmed, $m) === 1) {
            $trimmed = trim($m[1]);
        }

        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        $firstBrace = strpos($trimmed, '{');
        $lastBrace = strrpos($trimmed, '}');
        if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
            $slice = substr($trimmed, $firstBrace, $lastBrace - $firstBrace + 1);
            $decoded = json_decode($slice, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}
