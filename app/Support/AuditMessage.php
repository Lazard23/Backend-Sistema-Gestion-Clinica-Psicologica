<?php

namespace App\Support;

use App\Models\AuditLog;

/**
 * Generador de mensajes legibles para auditoría.
 *
 * Política de resolución (en orden):
 * 1) Coincidencia exacta por evento (LOGIN, LOGOUT, etc.) en config('audit_messages.events').
 * 2) Nombre de ruta + método, soportando comodín '*', en config('audit_messages.routes').
 * 2b) Patrón de recursos RESTful "<recurso>.(index|show|store|update|destroy)".
 * 3) Path exacto + método en config('audit_messages.paths').
 * 4) Prefijos de path.
 * 5) Heurística basada en el primer segmento del path para derivar recurso.
 * 6) Fallback por método (GET/POST/PUT/PATCH/DELETE) o mensaje genérico.
 *
 * Se admiten variables como {subject_id}, {actor}, {subject_label} que se
 * construyen desde el log y su payload (ver buildReplacements).
 */
class AuditMessage
{
    public static function build(AuditLog $log): string
    {
        $cfg = config('audit_messages');

        // 1) Eventos explícitos
        $event = strtoupper((string) ($log->event ?? ''));
        if ($event && isset($cfg['events'][$event])) {
            return $cfg['events'][$event];
        }

        $method = strtoupper((string) ($log->method ?? 'GET'));
        $route = $log->route ?: null;
        $path = ltrim((string) $log->path, '/');

        $replacements = self::buildReplacements($log);

        // 2) Por nombre de ruta + método
        if ($route && isset($cfg['routes'][$route])) {
            $map = $cfg['routes'][$route];
            $tpl = $map[$method] ?? $map['*'] ?? null;
            if ($tpl) {
                return self::fill($tpl, $replacements);
            }
        }

        // 2b) Por patrón de recurso: <recurso>.(index|show|store|update|destroy)
        if ($route && preg_match('/^([a-zA-Z0-9_-]+)\.(index|show|store|update|destroy)$/', $route, $m)) {
            [$all, $resource, $action] = $m;
            $labels = self::resourceLabels();
            $label = $labels[$resource] ?? ['plural' => $resource, 'singular' => rtrim($resource, 's')];
            $plural = $label['plural'];
            $singular = $label['singular'];
            $tpl = null;
            switch ($action) {
                case 'index': if ($method === 'GET') $tpl = "Visualizó la lista de {$plural}"; break;
                case 'show': if ($method === 'GET') $tpl = "Visualizó {$singular} #{subject_id}"; break;
                case 'store': if ($method === 'POST') $tpl = "Registró {$singular}"; break;
                case 'update': if (in_array($method, ['PUT','PATCH'])) $tpl = "Actualizó {$singular} #{subject_id}"; break;
                case 'destroy': if ($method === 'DELETE') $tpl = "Eliminó {$singular} #{subject_id}"; break;
            }
            if ($tpl) {
                return self::fill($tpl, $replacements);
            }
        }

        // 3) Por path (exacto) + método
        if ($path && isset($cfg['paths'][$path])) {
            $map = $cfg['paths'][$path];
            $tpl = $map[$method] ?? $map['*'] ?? null;
            if ($tpl) {
                return self::fill($tpl, $replacements);
            }
        }

        // 4) Por prefijos de path
        foreach ($cfg['paths'] as $p => $map) {
            if (str_starts_with($path, $p)) {
                $tpl = $map[$method] ?? $map['*'] ?? null;
                if ($tpl) {
                    return self::fill($tpl, $replacements);
                }
            }
        }

        // 5) Heurística por recurso derivado del path (mejor que un genérico por método)
        $pathClean = trim($path, '/');
        if ($pathClean !== '') {
            $segments = explode('/', $pathClean);
            // Omitir prefijo api si existe
            if (isset($segments[0]) && $segments[0] === 'api') {
                array_shift($segments);
            }
            $resourceKey = $segments[0] ?? '';
            $second = $segments[1] ?? '';
            // Si hay sub-recurso no numérico, usarlo (p.ej. doctors/rooms)
            if ($second !== '' && !ctype_digit($second)) {
                // Intentar labels específicos para sub-recurso
                $compound = $resourceKey . '/' . $second;
                $labels = self::resourceLabels();
                if (isset($labels[$compound])) {
                    $label = $labels[$compound];
                    $tpl = self::templateForMethod($method, isset($replacements['subject_id']) && $replacements['subject_id'], $label['plural'], $label['singular']);
                    return self::fill($tpl, $replacements);
                }
            }

            // Caso común: primer segmento como recurso
            $labels = self::resourceLabels();
            $label = $labels[$resourceKey] ?? ['plural' => $resourceKey, 'singular' => rtrim($resourceKey, 's')];
            $tpl = self::templateForMethod($method, isset($replacements["subject_id"]) && $replacements['subject_id'], $label['plural'], $label['singular']);
            return self::fill($tpl, $replacements);
        }

        // 6) Fallback final por método (último recurso)
        $tpl = $cfg['methods'][$method] ?? 'Realizó una acción';
        return self::fill($tpl, $replacements);
    }

    /**
     * Prepara variables de reemplazo para las plantillas de mensaje.
     * - subject_id: se intenta inferir desde el path si termina en un número.
     * - actor: nombre del usuario (si existe relación cargada).
     * - subject_label: etiqueta pre-parsed en payload['subject']['label'] si fue enviada.
     */
    private static function buildReplacements(AuditLog $log): array
    {
        // subject_id desde el path si termina con un número
        $subjectId = null;
        if (preg_match('/\/(\d+)(?:\?.*)?$/', '/'.ltrim((string) $log->path, '/'), $m)) {
            $subjectId = $m[1];
        }

        $actor = optional($log->actor)->name ?: null;

        $subjectLabel = null;
        $payload = is_array($log->payload) ? $log->payload : [];
        if (isset($payload['subject']['label'])) {
            $subjectLabel = (string) $payload['subject']['label'];
        }

        return [
            'subject_id' => $subjectId,
            'actor' => $actor,
            'subject_label' => $subjectLabel,
        ];
    }

    /**
     * Reemplaza tokens {token} por valores; cuando un token no tiene valor,
     * se usa '-' para evitar dejar placeholders crudos.
     */
    private static function fill(string $tpl, array $vars): string
    {
        $out = $tpl;
        foreach ($vars as $k => $v) {
            if ($v !== null && $v !== '') {
                $out = str_replace('{'.$k.'}', (string) $v, $out);
            } else {
                // Quitar tokens vacíos (#id se queda como # si no hay valor)
                $out = str_replace('{'.$k.'}', '-', $out);
            }
        }
        return $out;
    }

    /**
     * Mapa de etiquetas por recurso para generar mensajes más naturales.
     * Se pueden añadir entradas nuevas según evolucione el dominio.
     */
    private static function resourceLabels(): array
    {
        return [
            'appointmet' => ['plural' => 'citas', 'singular' => 'la cita'],
            'patients' => ['plural' => 'pacientes', 'singular' => 'el paciente'],
            'doctors' => ['plural' => 'doctores', 'singular' => 'el doctor'],
            'specialities' => ['plural' => 'especialidades', 'singular' => 'la especialidad'],
            'specialties' => ['plural' => 'especialidades', 'singular' => 'la especialidad'],
            'staffs' => ['plural' => 'personal', 'singular' => 'el miembro del personal'],
            'roles' => ['plural' => 'roles', 'singular' => 'el rol'],
            'permissions' => ['plural' => 'permisos', 'singular' => 'el permiso'],
            'users' => ['plural' => 'usuarios', 'singular' => 'el usuario'],
            'rooms' => ['plural' => 'consultorios', 'singular' => 'el consultorio'],
            'subjects' => ['plural' => 'asignaturas', 'singular' => 'la asignatura'],
            'faculties' => ['plural' => 'facultades', 'singular' => 'la facultad'],
            'degreePrograms' => ['plural' => 'programas académicos', 'singular' => 'el programa académico'],
            // Sub-recursos frecuentes
            'doctors/rooms' => ['plural' => 'consultorios', 'singular' => 'el consultorio'],
        ];
    }

    /**
     * Plantillas por método HTTP, adaptadas a si se identifica o no un ID.
     */
    private static function templateForMethod(string $method, bool $hasId, string $plural, string $singular): string
    {
        switch (strtoupper($method)) {
            case 'GET':
                return $hasId ? "Consultó {$singular} #{subject_id}" : "Listó el conjunto de {$plural}";
            case 'POST':
                return "Creó {$singular}";
            case 'PUT':
            case 'PATCH':
                return $hasId ? "Actualizó {$singular} #{subject_id}" : "Actualizó {$plural}";
            case 'DELETE':
                return $hasId ? "Eliminó {$singular} #{subject_id}" : "Eliminó {$plural}";
            default:
                return "Realizó una acción";
        }
    }
}
