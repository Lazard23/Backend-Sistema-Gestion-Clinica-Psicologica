<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Modelo de Auditoría.
 *
 * Representa un registro de auditoría generado por el middleware. El campo
 * `payload` es un JSON flexible para adjuntar metadatos (por ejemplo,
 * estadísticas de consultas, etiquetas de sujeto, etc.).
 */
class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_id',
        'actor_id',
        'event',
        'subject_type',
        'subject_id',
        'method',
        'route',
        'path',
        'ip',
        'user_agent',
        'status_code',
        'duration_ms',
        'payload',
    ];

    // Cast de atributos
    protected $casts = [
        'payload' => 'array',
    ];

    /**
     * Usuario que originó la acción (puede ser null si no había actor).
     */
    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Recurso afectado (polimórfico). Actualmente no se usa, pero se deja para
     * futuras extensiones donde se quiera ligar a un modelo concreto.
     */
    public function subject()
    {
        return $this->morphTo(null, 'subject_type', 'subject_id');
    }
}
