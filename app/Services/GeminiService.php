<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Handles requests to the Google Gemini generateContent API.
 */
class GeminiService
{
    /**
     * Send a user message to Gemini and return the text reply.
     */
    public function respond(string $message, ?string $systemInstruction = null): string
    {
        $apiKey = (string) config('services.gemini.api_key');
        $model = (string) config('services.gemini.model', 'gemini-2.5-flash');
        $endpoint = rtrim((string) config('services.gemini.endpoint', 'https://generativelanguage.googleapis.com/v1beta'), '/');

        if ($apiKey === '') {
            throw new RuntimeException('Gemini API key is not configured.');
        }

        $url = "{$endpoint}/models/{$model}:generateContent";

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $message],
                    ],
                ],
            ],
        ];

        if ($systemInstruction !== null && $systemInstruction !== '') {
            $payload['system_instruction'] = [
                'parts' => [
                    ['text' => $systemInstruction],
                ],
            ];
        }

        $response = Http::withHeaders([
            'x-goog-api-key' => $apiKey,
        ])
            ->acceptJson()
            ->timeout(30)
            ->post($url, $payload);

        if ($response->failed()) {
            throw new RuntimeException('Gemini API returned status ' . $response->status() . '.');
        }

        $reply = $this->extractOutputText($response->json() ?? []);
        if ($reply === '') {
            throw new RuntimeException('Gemini API returned an empty reply.');
        }

        return $reply;
    }

    /**
     * Extract text parts from a Gemini generateContent response payload.
     */
    protected function extractOutputText(array $payload): string
    {
        $chunks = [];
        $parts = $payload['candidates'][0]['content']['parts'] ?? [];

        foreach ($parts as $part) {
            if (!empty($part['thought'])) {
                continue;
            }
            if (isset($part['text']) && is_string($part['text'])) {
                $chunks[] = $part['text'];
            }
        }

        return trim(implode("\n", $chunks));
    }
}
