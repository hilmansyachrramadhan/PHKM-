<?php

namespace App\Http\Controllers;

use App\Services\GeminiService;
use App\Services\GovBotContextService;
use App\Services\OpenAIService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Handles authenticated chatbot message requests.
 */
class ChatbotController extends Controller
{
    public function __construct(
        protected OpenAIService $openAIService,
        protected GeminiService $geminiService,
        protected GovBotContextService $govBotContextService,
    ) {
    }

    /**
     * Validate the prompt, forward it to OpenAI, and return a safe JSON response.
     */
    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ], [
            'message.required' => 'Pesan wajib diisi.',
            'message.max' => 'Pesan maksimal 2000 karakter.',
        ]);

        try {
            $provider = strtolower((string) config('services.ai.provider', 'openai'));
            $message = trim($validated['message']);
            $systemInstruction = $this->govBotContextService->buildSystemInstruction($request, $message);
            $reply = match ($provider) {
                'gemini' => $this->geminiService->respond($message, $systemInstruction),
                default => $this->openAIService->respond($message, $systemInstruction),
            };
            $reply = $this->govBotContextService->sanitizeReply($reply);

            return response()->json([
                'status' => 'success',
                'reply' => $reply,
            ]);
        } catch (Throwable $e) {
            // Log error class/message without exposing request headers or API keys to clients.
            Log::error('Chatbot AI request failed', [
                'provider' => config('services.ai.provider', 'openai'),
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Layanan AI sedang tidak tersedia. Silakan coba lagi nanti.',
            ], 502);
        }
    }
}
