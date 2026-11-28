<?php

namespace App\Services\Ai;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiClient
{
    public function __construct(
        private ?string $key = null,
        private ?string $model = null,
        private ?string $baseUrl = null,
        private ?int $timeout = null,
        private ?int $retries = null,
        private ?array $fallbacks = null,
    ) {
        $this->fallbacks ??= array_filter(array_map('trim', explode(',', (string) config('services.gemini.fallback_models'))));
        $this->key ??= config('services.gemini.key');
        $this->model ??= config('services.gemini.model');
        $this->baseUrl ??= config('services.gemini.base_url');
        $this->timeout ??= config('services.gemini.timeout');
        $this->retries ??= config('services.gemini.retries');
    }

    public function configured(): bool
    {
        return filled($this->key);
    }

    /**
     * Ask for a JSON object. $parts may contain strings or
     * ['mime' => ..., 'data' => base64] for images.
     *
     * @return array{data: array, grounding: array}
     */
    public function json(string $system, array $parts, bool $search = false, float $temperature = 0.2): array
    {
        $result = $this->call($system, $parts, $search, $temperature, ! $search);
        $data = $this->parseJson($result['text']);

        if ($data === null) {
            // One repair attempt: models occasionally wrap or truncate JSON.
            $retry = $this->call(
                'You fix malformed JSON. Return ONLY the corrected JSON object, nothing else.',
                [$result['text']], false, 0.0, true,
            );
            $data = $this->parseJson($retry['text']);
        }

        if ($data === null) {
            throw new AiUnavailableException('The AI returned a response we could not understand.');
        }

        return ['data' => $data, 'grounding' => $result['grounding']];
    }

    /** @return array{text: string, grounding: array} */
    private function call(string $system, array $parts, bool $search, float $temperature, bool $jsonMode): array
    {
        if (! $this->configured()) {
            throw new AiUnavailableException('No AI key configured (set GEMINI_API_KEY in .env).');
        }

        $body = [
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => [[
                'role' => 'user',
                'parts' => array_map(fn ($p) => is_string($p)
                    ? ['text' => $p]
                    : ['inline_data' => ['mime_type' => $p['mime'], 'data' => $p['data']]], $parts),
            ]],
            'generationConfig' => array_filter([
                'temperature' => $temperature,
                // Search grounding cannot be combined with JSON mode, so we parse leniently then.
                'responseMimeType' => $jsonMode ? 'application/json' : null,
            ], fn ($v) => $v !== null),
        ];

        if ($search) {
            $body['tools'] = [['google_search' => new \stdClass]];
        }

        // Try the main model, then fallbacks if it's overloaded or not available to this key.
        $models = array_values(array_unique(array_filter([$this->model, ...$this->fallbacks])));
        $lastError = 'unknown error';
        foreach ($models as $i => $model) {
            try {
                return $this->callModel($model, $body);
            } catch (ModelUnavailable $e) {
                $lastError = $e->getMessage();
                Log::warning('Gemini model unavailable, trying fallback', ['model' => $model, 'error' => $lastError]);
            }
        }

        throw new AiUnavailableException("The AI is unavailable right now ({$lastError}). Your inputs are saved — try again in a minute.");
    }

    /** @return array{text: string, grounding: array} */
    private function callModel(string $model, array $body): array
    {
        $url = "{$this->baseUrl}/models/{$model}:generateContent";
        $attempt = 0;
        $lastError = 'unknown error';

        while ($attempt <= $this->retries) {
            $attempt++;
            try {
                $response = Http::withHeaders(['x-goog-api-key' => $this->key])
                    ->timeout($this->timeout)
                    ->acceptJson()
                    ->post($url, $body);
            } catch (ConnectionException $e) {
                $lastError = 'could not reach the AI service';
                Log::warning('Gemini connection failed', ['error' => $e->getMessage(), 'attempt' => $attempt]);
                $this->backoff($attempt);

                continue;
            }

            if ($response->successful()) {
                $candidate = $response->json('candidates.0');
                $text = collect($candidate['content']['parts'] ?? [])->pluck('text')->filter()->implode("\n");

                if ($text === '') {
                    $reason = $candidate['finishReason'] ?? $response->json('promptFeedback.blockReason') ?? 'empty';
                    throw new AiUnavailableException("The AI returned no content ({$reason}).");
                }

                $grounding = collect($candidate['groundingMetadata']['groundingChunks'] ?? [])
                    ->map(fn ($c) => ['title' => $c['web']['title'] ?? null, 'uri' => $c['web']['uri'] ?? null])
                    ->filter(fn ($c) => $c['uri'])
                    ->values()->all();

                return ['text' => $text, 'grounding' => $grounding];
            }

            $status = $response->status();
            $lastError = "AI service error {$status}";
            Log::warning('Gemini error', ['status' => $status, 'body' => mb_substr($response->body(), 0, 500)]);

            // A used-up quota won't recover in a few seconds: move on to the next model.
            if ($status === 429 && str_contains(strtolower((string) $response->json('error.message')), 'quota')) {
                throw new ModelUnavailable("{$model}: quota exceeded");
            }

            // Client errors other than rate-limit won't fix themselves by retrying.
            if ($status < 500 && $status !== 429) {
                $msg = $response->json('error.message') ?? $lastError;
                if ($status === 404 || preg_match('/model.*(not found|no longer available|not supported)/i', $msg)) {
                    throw new ModelUnavailable("{$model}: {$msg}");
                }
                throw new AiUnavailableException("AI request rejected: {$msg}");
            }

            $this->backoff($attempt);
        }

        throw new ModelUnavailable($lastError);
    }

    private function backoff(int $attempt): void
    {
        if (! app()->runningUnitTests()) {
            usleep(min(8, 2 ** $attempt) * 500_000);
        }
    }

    public function parseJson(string $text): ?array
    {
        $text = trim($text);
        if (preg_match('/```(?:json)?\s*(.*?)```/s', $text, $m)) {
            $text = trim($m[1]);
        }
        $decoded = json_decode($text, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        // Fall back to the outermost {...} block.
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start !== false && $end > $start) {
            $decoded = json_decode(substr($text, $start, $end - $start + 1), true);

            return is_array($decoded) ? $decoded : null;
        }

        return null;
    }
}
