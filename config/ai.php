<?php

return [
    'provider' => env('AI_PROVIDER', 'ollama'),
    'model' => env('AI_MODEL', 'llama2'),
    
    'providers' => [
        'ollama' => [
            'url' => env('OLLAMA_URL', 'http://localhost:11434'),
            'timeout' => env('OLLAMA_TIMEOUT', 30),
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
Eres un asistente de analisis clinico para un servicio de atencion psicologica universitaria.
Analiza la siguiente conversacion entre un estudiante y un chatbot de bienvenida.

CONVERSACION:
{conversation}

Tu tarea es analizar el estado emocional del estudiante y devolver UNICAMENTE un JSON valido con esta estructura exacta:

{
    "summary": "Resumen ejecutivo de maximo 3 oraciones sobre el estado emocional y motivo de consulta",
    "risk_level": "low|medium|high",
    "main_emotion": "Emocion principal detectada (ej: ansiedad, tristeza, estres, frustracion, etc)",
    "key_topics": ["tema1", "tema2", "tema3"],
    "urgency_indicators": ["indicador1", "indicador2"],
    "recommended_approach": "Enfoque terapeutico sugerido breve"
}

REGLAS:
- risk_level "high" solo si hay indicadores de riesgo (autolesion, ideacion suicida, crisis severa)
- key_topics: maximo 5 palabras clave relevantes
- urgency_indicators: senales de alerta especificas encontradas (si las hay)
- Se objetivo y profesional en el analisis
- Devuelve SOLO el JSON, sin markdown ni explicaciones adicionales
PROMPT,
        
        'max_tokens' => 500,
        'temperature' => 0.3,
    ],
];
