<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AIService
{
    protected string $provider;

    protected array $config;

    public function __construct()
    {
        $this->provider = config('ai.provider', 'ollama');
        $this->config = config("ai.providers.{$this->provider}", []);
    }

    /**
     * Analiza una conversacion emocional y devuelve el resultado estructurado
     */
    public function analyzeConversation(array $chatHistory): array
    {
        try {
            $conversation = $this->formatConversation($chatHistory);
            $prompt = str_replace(
                '{conversation}',
                $conversation,
                config('ai.emotional_analysis.prompt')
            );

            $response = match ($this->provider) {
                'ollama' => $this->callOllama($prompt),
                'llamacpp' => $this->callLlamaCpp($prompt),
                'gemini' => $this->callGemini($prompt),
                'openai' => $this->callOpenAI($prompt),
                default => throw new \Exception("Proveedor de IA no soportado: {$this->provider}"),
            };

            return [
                'success' => true,
                'data' => $this->parseResponse($response),
                'provider' => $this->provider,
                'model' => $this->config['model'] ?? config('ai.model'),
            ];

        } catch (\Exception $e) {
            Log::error('Error en analisis de IA', [
                'provider' => $this->provider,
                'error' => $e->getMessage(),
                'chat_history' => $chatHistory,
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'provider' => $this->provider,
                'model' => $this->config['model'] ?? config('ai.model'),
            ];
        }
    }

    /**
     * Formatea el historial de chat para el prompt
     */
    protected function formatConversation(array $chatHistory): string
    {
        $formatted = [];

        foreach ($chatHistory as $message) {
            $role = $message['role'] === 'bot' ? 'Chatbot' : 'Estudiante';
            $formatted[] = "{$role}: {$message['message']}";
        }

        return implode("\n\n", $formatted);
    }

    /**
     * Llama a Ollama (API local)
     */
    protected function callOllama(string $prompt): string
    {
        $response = Http::timeout($this->config['timeout'] ?? 30)
            ->post("{$this->config['url']}/api/generate", [
                'model' => config('ai.model'),
                'prompt' => $prompt,
                'stream' => false,
                'options' => [
                    'temperature' => config('ai.emotional_analysis.temperature', 0.3),
                    'num_predict' => config('ai.emotional_analysis.max_tokens', 500),
                ],
            ]);

        if (! $response->successful()) {
            throw new \Exception("Error Ollama: {$response->body()}");
        }

        return $response->json('response', '');
    }

    /**
     * Llama a llama.cpp server (API local)
     */
    protected function callLlamaCpp(string $prompt): string
    {
        $response = Http::timeout($this->config['timeout'] ?? 60)
            ->post("{$this->config['url']}/v1/chat/completions", [
                'model' => config('ai.model'),
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Eres un asistente de análisis clínico para un servicio de atención psicológica universitaria. Analiza la siguiente conversación y retorna SOLO un JSON válido con la estructura especificada. No incluyas texto adicional, markdown, ni código. Solo el JSON puro.',
                    ],
                    [
                        'role' => 'user',
                        'content' => $prompt,
                    ],
                ],
                'temperature' => config('ai.emotional_analysis.temperature', 0.3),
                'max_tokens' => config('ai.emotional_analysis.max_tokens', 500),
                'stream' => false,
            ]);

        if (! $response->successful()) {
            throw new \Exception("Error llama.cpp: {$response->body()}");
        }

        return $response->json('choices.0.message.content', '');
    }

    /**
     * Llama a Google Gemini
     */
    protected function callGemini(string $prompt): string
    {
        $apiKey = $this->config['api_key'];
        $model = $this->config['model'];

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
        ])->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => config('ai.emotional_analysis.temperature', 0.3),
                'maxOutputTokens' => config('ai.emotional_analysis.max_tokens', 500),
            ],
        ]);

        if (! $response->successful()) {
            throw new \Exception("Error Gemini: {$response->body()}");
        }

        $candidates = $response->json('candidates', []);

        return $candidates[0]['content']['parts'][0]['text'] ?? '';
    }

    /**
     * Llama a OpenAI (para futuras integraciones)
     */
    protected function callOpenAI(string $prompt): string
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer '.$this->config['api_key'],
            'Content-Type' => 'application/json',
        ])->post('https://api.openai.com/v1/chat/completions', [
            'model' => $this->config['model'],
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
            'temperature' => config('ai.emotional_analysis.temperature', 0.3),
            'max_tokens' => config('ai.emotional_analysis.max_tokens', 500),
        ]);

        if (! $response->successful()) {
            throw new \Exception("Error OpenAI: {$response->body()}");
        }

        return $response->json('choices.0.message.content', '');
    }

    /**
     * Parsea la respuesta de la IA
     */
    protected function parseResponse(string $response): array
    {
        // Limpiar markdown si existe
        $cleanResponse = preg_replace('/```json\s*|\s*```/', '', $response);
        $cleanResponse = trim($cleanResponse);

        $data = json_decode($cleanResponse, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            Log::warning('Respuesta de IA no es JSON valido, intentando extraer', [
                'response' => $response,
            ]);

            // Fallback: intentar extraer JSON de texto
            if (preg_match('/\{.*\}/s', $response, $matches)) {
                $data = json_decode($matches[0], true);
            }
        }

        if (! $data || json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('No se pudo parsear la respuesta de la IA');
        }

        // Validar y sanitizar risk_level para evitar errores SQL
        $riskMap = [
            'low' => 'low', 'bajo' => 'low', 'leve' => 'low',
            'medium' => 'medium', 'medio' => 'medium', 'moderado' => 'medium',
            'high' => 'high', 'alto' => 'high', 'grave' => 'high', 'severo' => 'high',
        ];

        $inputRisk = strtolower($data['risk_level'] ?? 'low');
        $finalRisk = 'low';

        // Intentar mapeo directo o búsqueda parcial
        foreach ($riskMap as $key => $val) {
            if (str_contains($inputRisk, $key)) {
                $finalRisk = $val;
                break;
            }
        }
        $data['risk_level'] = $finalRisk;

        // Definir valores por defecto en Español
        $defaults = [
            'summary' => 'Resumen no disponible.',
            'main_emotion' => 'No detectado',
            'key_topics' => [],
            'urgency_indicators' => [],
            'recommended_approach' => 'No reportado',
            'emotional_intensity' => null,
            'symptom_duration' => 'No reportado',
            'therapy_history' => 'No reportado',
            'physical_symptoms' => [],
            'user_expectations' => 'No reportado',
        ];

        // Aplicar defaults para campos faltantes
        foreach ($defaults as $field => $default) {
            if (! isset($data[$field])) {
                $data[$field] = $default;
            }
        }

        return $data;
    }
}
