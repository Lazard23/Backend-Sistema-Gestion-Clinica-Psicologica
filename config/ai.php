<?php

return [
    'provider' => env('AI_PROVIDER', 'ollama'),
    'model' => env('AI_MODEL', 'llama2'),

    'providers' => [
        'ollama' => [
            'url' => env('OLLAMA_URL', 'http://localhost:11434'),
            'timeout' => env('OLLAMA_TIMEOUT', 30),
        ],

        'llamacpp' => [
            'url' => env('LLAMA_CPP_URL', 'http://localhost:8080'),
            'timeout' => env('LLAMA_CPP_TIMEOUT', 60),
        ],

        'gemini' => [
            'api_key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-pro'),
        ],

        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-3.5-turbo'),
        ],
    ],

    'emotional_analysis' => [
        'prompt' => <<<'PROMPT'
Eres un psicólogo clínico analizando una conversación de triaje entre un estudiante y un chatbot.
Analiza la siguiente conversación y genera un reporte en formato JSON.

CONVERSACIÓN:
{conversation}

Instrucciones:
1. Analiza el estado emocional, motivo de consulta y situación académica.
2. Genera un JSON válido. NO incluyas markdown (```json).
3. El campo "risk_level" DEBE ser estrictamente uno de estos valores: "low", "medium", "high".
4. El resto de los campos de texto deben estar en ESPAÑOL.

Estructura del JSON:
{
    "summary": "Resumen ejecutivo en Español (2-3 frases) sobre el estado emocional y motivo de consulta",
    "risk_level": "low" | "medium" | "high",
    "main_emotion": "Emoción principal detectada en Español (ej: Ansiedad, Tristeza)",
    "key_topics": ["Tema1", "Tema2"] (Lista de temas principales en Español),
    "urgency_indicators": ["Indicador1", "Indicador2"] (Lista de señales de alerta en Español, o [] si no hay),
    "recommended_approach": "Enfoque terapéutico breve recomendado en Español",
    "emotional_intensity": Valor numérico (1-10) o null,
    "symptom_duration": "Duración reportada en Español",
    "therapy_history": "Historial de terapia en Español",
    "physical_symptoms": ["Síntoma1", "Síntoma2"] (Lista en Español),
    "user_expectations": "Expectativas del usuario en Español"
}

Criterios de Riesgo (risk_level):
- "high": Ideación suicida, autolesiones, crisis severa.
- "medium": Síntomas intensos (ataques de ansiedad, tristeza profunda, larga duración).
- "low": Malestar general, estrés académico, sin riesgo inminente.

Responde SOLO con el JSON.
PROMPT,

        'max_tokens' => 500,
        'temperature' => 0.1,
    ],
];
