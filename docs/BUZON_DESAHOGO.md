# Buzon de Desahogo Inteligente - Documentacion

## Descripcion
Modulo que permite a estudiantes completar un chat guiado (hardcoded en Angular), almacena las respuestas, y genera un analisis clinico mediante IA asincrono para que psicologas lo revisen.

## Caracteristicas Principales
- Chat guiado independiente (no requiere cita previa)
- Analisis de IA asincrono (no bloquea al usuario)
- Notificaciones por email a psicologas en casos de riesgo medio/alto
- Dashboard administrativo con estadisticas
- Soporte multi-proveedor de IA (Ollama, Gemini, OpenAI)

## Archivos Creados

### Modelo
- `app/Models/EmotionalCheckin.php` - Modelo Eloquent

### Configuracion
- `config/ai.php` - Configuracion de IA (proveedores, prompts)

### Servicios
- `app/Services/AIService.php` - Servicio multi-proveedor para analisis de IA

### Jobs
- `app/Jobs/AnalyzeEmotionalCheckin.php` - Job asincrono para procesar analisis

### Mail
- `app/Mail/EmotionalCheckinAlert.php` - Notificacion por email

### Controladores
- `app/Http/Controllers/EmotionalCheckinController.php` - Endpoints publicos
- `app/Http/Controllers/Admin/EmotionalCheckinAdminController.php` - Endpoints administrativos

### Vistas
- `resources/views/emails/emotional-checkin-alert.blade.php` - Template de email

### Base de Datos
- `database/emotional_checkins_table.sql` - Script SQL para crear tabla

### Configuracion
- Actualizado `.env.example` - Variables de entorno
- Actualizado `config/services.php` - Email del equipo de psicologia
- Actualizado `routes/api.php` - Rutas API

## Instalacion

### 1. Crear Tabla en MySQL
Ejecutar el script SQL:
```bash
mysql -u root -p nombre_base_datos < database/emotional_checkins_table.sql
```

O manualmente:
```sql
CREATE TABLE IF NOT EXISTS emotional_checkins (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    chat_history JSON NOT NULL,
    conversation_summary TEXT NULL,
    risk_level ENUM('low', 'medium', 'high') NULL,
    main_emotion VARCHAR(100) NULL,
    key_topics JSON NULL,
    ai_analysis JSON NULL,
    ai_provider VARCHAR(50) NULL,
    ai_model VARCHAR(100) NULL,
    analysis_status ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',
    analysis_error TEXT NULL,
    notified_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_user_id (user_id),
    INDEX idx_risk_level (risk_level),
    INDEX idx_analysis_status (analysis_status),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### 2. Configurar Variables de Entorno
Agregar al `.env`:
```env
# Configuracion de IA
AI_PROVIDER=ollama
AI_MODEL=llama2
OLLAMA_URL=http://localhost:11434
OLLAMA_TIMEOUT=30

# Gemini (opcional)
GEMINI_API_KEY=tu_api_key_aqui
GEMINI_MODEL=gemini-pro

# Notificaciones
PSYCHOLOGY_TEAM_EMAIL=psicologia@universidad.edu

# Colas (IMPORTANTE: usar database para procesamiento asincrono)
QUEUE_CONNECTION=database
```

### 3. Configurar Colas
Si usas `QUEUE_CONNECTION=database`, crear la tabla de jobs:
```bash
php artisan queue:table
php artisan migrate --path=database/migrations/2026_02_08_160046_create_jobs_table.php
```

### 4. Configurar Cron (Procesamiento de Colas)
Para procesar los jobs automaticamente, agregar al crontab:
```bash
* * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
```

O iniciar el worker manualmente:
```bash
php artisan queue:work --sleep=3 --tries=3
```

## API Endpoints

### Endpoints Publicos (Requieren autenticacion)

#### Crear Check-in
```http
POST /api/emotional-checkins
Content-Type: application/json
Authorization: Bearer {token}

{
  "chat_history": [
    {"role": "bot", "message": "Hola! Reciba una cordial bienvenida...", "timestamp": "2025-01-15T10:00:00Z"},
    {"role": "user", "message": "Me siento muy estresado ultimamente...", "timestamp": "2025-01-15T10:01:00Z"},
    {"role": "bot", "message": "Gracias por compartirlo...", "timestamp": "2025-01-15T10:02:00Z"}
  ]
}
```

**Respuesta (201 Created):**
```json
{
  "success": true,
  "message": "Check-in registrado exitosamente. El analisis esta en proceso.",
  "data": {
    "id": 1,
    "status": "pending",
    "created_at": "2025-01-15T10:05:00.000000Z"
  }
}
```

#### Ver Historial Propio
```http
GET /api/emotional-checkins/my-history?page=1&per_page=10
Authorization: Bearer {token}
```

#### Ver Check-in Especifico
```http
GET /api/emotional-checkins/{id}
Authorization: Bearer {token}
```

### Endpoints Administrativos (Requieren rol: Super-Admin o Psicologa)

#### Listar Todos los Check-ins
```http
GET /api/admin/emotional-checkins?risk_level=high&date_from=2025-01-01&date_to=2025-01-31&search=juan
Authorization: Bearer {token}
```

**Parametros opcionales:**
- `risk_level`: low, medium, high
- `analysis_status`: pending, processing, completed, failed
- `user_id`: ID del usuario
- `date_from`: Fecha inicio (YYYY-MM-DD)
- `date_to`: Fecha fin (YYYY-MM-DD)
- `search`: Buscar por nombre/email
- `per_page`: Resultados por pagina (default: 20)

#### Ver Estadisticas del Dashboard
```http
GET /api/admin/emotional-checkins/dashboard
Authorization: Bearer {token}
```

**Respuesta:**
```json
{
    "success": true,
    "data": {
        "current_page": 1,
        "data": [
            {
                "id": 4,
                "user_id": 1,
                "chat_history": [
                    {
                        "role": "bot",
                        "message": "Hola, bienvenido."
                    },
                    {
                        "role": "user",
                        "message": "¡Hola! Me siento muy bien hoy."
                    },
                    {
                        "role": "bot",
                        "message": "¡Qué bueno! ¿Qué te hace sentir así?"
                    },
                    {
                        "role": "user",
                        "message": "Aprobé todas mis materias y pasé un gran día con mi familia."
                    }
                ],
                "conversation_summary": "El estudiante se siente muy emocionado por haber aprobado sus materias y pasar un buen día con su familia.",
                "risk_level": "low",
                "main_emotion": "contentment",
                "key_topics": [
                    "aprobación",
                    "familia"
                ],
                "ai_analysis": {
                    "summary": "El estudiante se siente muy emocionado por haber aprobado sus materias y pasar un buen día con su familia.",
                    "risk_level": "low",
                    "main_emotion": "contentment",
                    "key_topics": [
                        "aprobación",
                        "familia"
                    ],
                    "urgency_indicators": [],
                    "recommended_approach": "Comunicar a la familia sobre el éxito académico y celebrar con ellos."
                },
                "ai_provider": "ollama",
                "ai_model": "qwen2.5:1.5b",
                "analysis_status": "completed",
                "analysis_error": null,
                "notified_at": null,
                "created_at": "2026-02-08T22:08:31.000000Z",
                "updated_at": "2026-02-08T22:08:48.000000Z",
                "deleted_at": null,
                "user": {
                    "id": 1,
                    "name": "Super-Admin User",
                    "surname": null,
                    "email": "pg21005@ues.edu.sv",
                    "specialitie_id": null,
                    "mobile": null,
                    "birth_date": null,
                    "gender": 1,
                    "address": null,
                    "carnet": null,
                    "subjects_updated_for_cycle": 1,
                    "current_cycle_id": null,
                    "email_verified_at": "2025-07-24T00:02:19.000000Z",
                    "created_at": "2023-09-28T10:46:57.000000Z",
                    "updated_at": "2026-02-08T21:33:44.000000Z",
                    "deleted_at": null,
                    "is_2fa_enabled": 1,
                    "otp_code": null,
                    "otp_expires_at": null
                }
            },
  }
}
```

#### Ver Detalle de un Check-in
```http
GET /api/admin/emotional-checkins/{id}
Authorization: Bearer {token}
```

#### Reprocesar Analisis Fallido
```http
POST /api/admin/emotional-checkins/{id}/reanalyze
Authorization: Bearer {token}
```

## Flujo de Datos

```
1. Estudiante completa chat en Angular (guion hardcoded)
2. Frontend envia POST /api/emotional-checkins con chat_history
3. Backend guarda en DB con status 'pending'
4. Backend dispara Job asincrono (retorna 201 inmediatamente)
5. Estudiante ve mensaje de confirmacion al instante
6. Queue Worker procesa el Job
7. Job llama a IA (Ollama/Gemini/etc) para analizar
8. IA devuelve JSON con: summary, risk_level, main_emotion, key_topics
9. Job actualiza DB con resultados (status 'completed')
10. Si risk_level >= medium, envia email a psicologas
11. Psicologas ven datos en dashboard administrativo
```

## Estructura del JSON de IA

El servicio de IA debe devolver un JSON con esta estructura:

```json
{
  "summary": "Estudiante reporta alta ansiedad por examenes finales. Menciona dificultades para dormir.",
  "risk_level": "medium",
  "main_emotion": "ansiedad",
  "key_topics": ["examenes", "sueño", "estres academico"],
  "urgency_indicators": ["insomnio persistente"],
  "recommended_approach": "Tecnicas de manejo de estres y relajacion"
}
```

## Campos del Modelo

| Campo | Tipo | Descripcion |
|-------|------|-------------|
| id | bigint | ID autoincremental |
| user_id | bigint | ID del usuario (foreign key) |
| chat_history | json | Array completo del chat |
| conversation_summary | text | Resumen ejecutivo por IA |
| risk_level | enum | low, medium, high |
| main_emotion | string | Emocion principal detectada |
| key_topics | json | Array de palabras clave |
| ai_analysis | json | JSON completo del analisis |
| ai_provider | string | Proveedor usado (ollama, gemini) |
| ai_model | string | Modelo especifico |
| analysis_status | enum | pending, processing, completed, failed |
| analysis_error | text | Mensaje de error (si aplica) |
| notified_at | timestamp | Cuando se notifico por email |
| created_at | timestamp | Fecha de creacion |
| updated_at | timestamp | Fecha de actualizacion |
| deleted_at | timestamp | Soft delete |

## Configuracion de IA

### Usar Ollama (Local)
```env
AI_PROVIDER=ollama
AI_MODEL=llama2
OLLAMA_URL=http://localhost:11434
```

Asegurate de tener Ollama instalado y corriendo:
```bash
ollama run llama2
```

### Usar Google Gemini
```env
AI_PROVIDER=gemini
GEMINI_API_KEY=tu_api_key_aqui
GEMINI_MODEL=gemini-pro
```

### Usar OpenAI
```env
AI_PROVIDER=openai
OPENAI_API_KEY=tu_api_key_aqui
OPENAI_MODEL=gpt-3.5-turbo
```

## Seguridad

- Solo usuarios autenticados pueden crear check-ins
- Los usuarios solo pueden ver sus propios check-ins
- Los administradores (Super-Admin, Psicologa) ven todos los check-ins
- El analisis de IA no expone datos sensibles en logs
- Las notificaciones por email van solo al equipo autorizado

## Monitoreo

Revisa los logs para monitorear el sistema:
```bash
tail -f storage/logs/laravel.log | grep "emocional"
```

Busca mensajes como:
- "Analisis emocional completado"
- "Alerta enviada al equipo de psicologia"
- "Fallo el analisis emocional"

## Troubleshooting

### Los jobs no se procesan
Verifica:
1. `QUEUE_CONNECTION=database` en .env
2. La tabla `jobs` existe en la BD
3. El worker esta corriendo: `php artisan queue:work`

### Error al conectar con Ollama
Verifica:
1. Ollama esta corriendo: `ollama list`
2. El modelo esta descargado: `ollama pull llama2`
3. La URL es correcta: `OLLAMA_URL=http://localhost:11434`

### Emails no se envian
Verifica:
1. Configuracion de mail en .env
2. `PSYCHOLOGY_TEAM_EMAIL` esta configurado
3. El check-in tiene `risk_level` medium o high

## Proximos Pasos Sugeridos

1. Crear interfaz en Angular para el chat guiado
2. Agregar tests unitarios y de integracion
3. Implementar cache para reducir llamadas a IA
4. Agregar reportes exportables (Excel/PDF)
5. Implementar notificaciones en tiempo real (WebSockets)
