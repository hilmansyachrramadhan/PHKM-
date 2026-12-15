<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Handles requests to the OpenAI Responses API.
 */
class OpenAIService
{
    /**
     * Send a user message to the OpenAI Responses API and return the text reply.
     */
    public function respond(string $message, ?string $systemInstruction = null): string
    {
        $apiKey = (string) config('services.openai.api_key');
        $model = (string) config('services.openai.model', 'gpt-4o-mini');
        $endpoint = (string) config('services.openai.endpoint', 'https://api.openai.com/v1/responses');

        if ($apiKey === '') {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        $payload = [
            'model' => $model,
            'input' => $message,
        ];

        if ($systemInstruction !== null && $systemInstruction !== '') {
            $payload['instructions'] = $systemInstruction;
        }

        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->timeout(30)
            ->post($endpoint, $payload);

        if ($response->failed()) {
            throw new RuntimeException('OpenAI Responses API returned status ' . $response->status() . '.');
        }

        $reply = $this->extractOutputText($response->json() ?? []);
        if ($reply === '') {
            throw new RuntimeException('OpenAI Responses API returned an empty reply.');
        }

        return $reply;
    }

    /**
     * Extract text output from an OpenAI Responses API payload.
     */
    protected function extractOutputText(array $payload): string
    {
        if (!empty($payload['output_text']) && is_string($payload['output_text'])) {
            return trim($payload['output_text']);
        }

        $chunks = [];
        foreach ($payload['output'] ?? [] as $item) {
            if (($item['type'] ?? null) !== 'message') {
                continue;
            }
            foreach ($item['content'] ?? [] as $part) {
                if (($part['type'] ?? null) === 'output_text' && isset($part['text']) && is_string($part['text'])) {
                    $chunks[] = $part['text'];
                }
            }
        }

        return trim(implode("\n", $chunks));
    }
}
