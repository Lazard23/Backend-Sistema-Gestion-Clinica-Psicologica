-- SQL para crear la tabla emotional_checkins
-- Ejecutar manualmente en MySQL

CREATE TABLE IF NOT EXISTS emotional_checkins (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    chat_history JSON NOT NULL COMMENT 'Array de mensajes: [{role: bot|user, message: string, timestamp: datetime}]',
    conversation_summary TEXT NULL COMMENT 'Resumen ejecutivo generado por IA',
    risk_level ENUM('low', 'medium', 'high') NULL COMMENT 'Nivel de riesgo detectado',
    main_emotion VARCHAR(100) NULL COMMENT 'Emocion principal (ansiedad, tristeza, etc)',
    key_topics JSON NULL COMMENT 'Array de palabras clave detectadas',
    ai_analysis JSON NULL COMMENT 'JSON completo del analisis de IA',
    ai_provider VARCHAR(50) NULL COMMENT 'Proveedor de IA usado (ollama, gemini, etc)',
    ai_model VARCHAR(100) NULL COMMENT 'Modelo especifico usado',
    analysis_status ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',
    analysis_error TEXT NULL COMMENT 'Mensaje de error si falla el analisis',
    notified_at TIMESTAMP NULL COMMENT 'Cuando se notifico a psicologas',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    
    INDEX idx_user_id (user_id),
    INDEX idx_risk_level (risk_level),
    INDEX idx_analysis_status (analysis_status),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Comentario de la tabla
ALTER TABLE emotional_checkins COMMENT = 'Registro de check-ins emocionales del Buzon de Desahogo Inteligente';
