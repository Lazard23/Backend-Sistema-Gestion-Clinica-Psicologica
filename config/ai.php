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
Eres un asistente de análisis clínico para un servicio de atención psicológica universitaria.
Analiza la siguiente conversación entre un estudiante y un chatbot de bienvenida.

CHAT STRUCTURE - The chatbot follows this question flow:

BLOCK 1 - ACADEMIC INFO:
- Student career/major
- Current semester (1-10)

BLOCK 2 - REASON FOR CONSULTATION:
- Main topic: Difficulty sleeping, Appetite changes, Constant fatigue, Anxiety attacks, Frequent crying, None
- Previous therapy: Yes / No / Currently in therapy
- What to work on: Academic stress, Anxiety, Persistent sadness, Family problems, Couple problems, Concentration issues, Not sure
- Duration: Days, 1-2 weeks, More than a month, Several months, Not sure
- Emotional intensity (1-10 scale)

BLOCK 3 - PHYSICAL SYMPTOMS:
- Reported symptoms: Difficulty sleeping, Appetite changes, Constant fatigue, Anxiety attacks, Frequent crying, None

BLOCK 4 - OPEN QUESTIONS:
- Additional details user wants to mention
- Expectations from the process

CONVERSATION:
{conversation}

Your task is to analyze the student's emotional state and return ONLY a valid JSON with this exact structure:

{
    "summary": "Executive summary of 2-3 sentences about emotional state, reason for consultation and academic situation",
    "risk_level": "low|medium|high",
    "main_emotion": "Main detected emotion (anxiety, sadness, stress, frustration, worry, etc)",
    "key_topics": ["topic1", "topic2", "topic3", "topic4", "topic5"],
    "urgency_indicators": ["indicator1", "indicator2"],
    "recommended_approach": "Brief therapeutic approach recommendation",
    "emotional_intensity": "Numeric value 1-10 if reported by user, null if not applicable",
    "symptom_duration": "Duration mentioned by user",
    "therapy_history": "Has prior experience / No prior experience / Currently in therapy",
    "physical_symptoms": ["list of physical symptoms reported"],
    "user_expectations": "Summary of what user expects from the process (from open question response)"
}

IMPORTANT RULES:
- risk_level "high" ONLY if there are clear risk indicators (self-harm, suicidal ideation, severe crisis, thoughts of harm)
- risk_level "medium" if symptoms are intense (frequent anxiety attacks, deep sadness, several months with symptoms)
- key_topics: maximum 5 relevant keywords from the reason for consultation
- urgency_indicators: specific alert signals found (if any)
- emotional_intensity: report the numeric value if user provided it
- symptom_duration: report the duration mentioned by user
- user_expectations: summarize in one sentence what user responded about their expectations
- Be objective, clinical and professional in the analysis
- Return ONLY the JSON, no markdown, no code, no additional explanations
- If no information for a field, use null for objects/numbers or "Not reported" for strings
PROMPT,

        'max_tokens' => 500,
        'temperature' => 0.3,
    ],
];
