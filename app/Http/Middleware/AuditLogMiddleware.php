<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\User;
use Tymon\JWTAuth\Facades\JWTAuth;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Middleware de auditoría.
 *
 * Registra de forma resiliente un resumen de cada request API y su respuesta,
 * incluyendo: método, ruta, path, actor (si lo hay), status HTTP, duración y
 * un pequeño resumen de actividad en BD (conteo de SELECT/INSERT/UPDATE/DELETE
 * y tablas tocadas). Este middleware nunca debe romper el flujo de la request:
 * cualquier error al auditar se ignora y se deja traza en logs.
 */
class AuditLogMiddleware
{
    /**
     * Handle an incoming request.
     * Logs basic request/response info for audit purposes.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    /**
     * Maneja la request y crea un log de auditoría después de obtener la respuesta.
     *
     * Notas de diseño:
     * - Se excluye la propia ruta de auditoría para evitar bucles (auditar la auditoría).
     * - Se calcula un request_id único para correlación (útil para debugging y exportación).
     * - Se escuchan los queries para generar un conteo heurístico de operaciones de BD.
     * - Se identifica al actor desde auth('api') o, en caso de login, por el email enviado.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $requestId = (string) Str::uuid();
        $start = microtime(true);

        // Agregar contador de queries por tipo durante la request
        $queryStats = [
            'selects' => 0,
            'inserts' => 0,
            'updates' => 0,
            'deletes' => 0,
            'tables'  => [],
        ];

        // Heurística simple para clasificar queries por tipo y extraer tabla principal.
        // No pretende ser exhaustiva; solo aporta contexto en los reportes.
        DB::listen(function ($event) use (&$queryStats) {
            $sql = strtolower($event->sql ?? '');
            $table = null;
            if (preg_match('/\binsert\s+into\s+`?([a-z0-9_]+)`?/i', $event->sql, $m)) {
                $queryStats['inserts']++;
                $table = $m[1];
            } elseif (preg_match('/\bupdate\s+`?([a-z0-9_]+)`?/i', $event->sql, $m)) {
                $queryStats['updates']++;
                $table = $m[1];
            } elseif (preg_match('/\bdelete\s+from\s+`?([a-z0-9_]+)`?/i', $event->sql, $m)) {
                $queryStats['deletes']++;
                $table = $m[1];
            } elseif (preg_match('/\bfrom\s+`?([a-z0-9_]+)`?/i', $event->sql, $m)) {
                // Heurística para SELECTs
                $queryStats['selects']++;
                $table = $m[1];
            }
            if ($table) {
                $queryStats['tables'][$table] = true;
            }
        });

        /** @var Response $response */
        // Se llama al siguiente middleware/controlador primero; luego se registra el log
        $response = $next($request);
        $durationMs = (int) round((microtime(true) - $start) * 1000);

        try {
            $method = strtoupper($request->method());
            
            //fin codigo nuevo
            // Event especial solo para auth; para el resto, dejar null y usar 'method' como acción en UI
            $event = null;

            // Etiquetar login/logout explícitos por path
            $path = '/' . ltrim($request->path(), '/');
            // Solo auditar prefijo API; si no, salir
            if (!Str::startsWith(ltrim($path, '/'), 'api/')) {
                return $response;
            }
            $status = (int) $response->getStatusCode();
            // Excluir auditoría de auditoría
            if (Str::startsWith($path, '/api/analytics/audit') || Str::startsWith(ltrim($path, '/'), 'api/analytics/audit')) {
                return $response;
            }
            if (Str::contains($path, '/api/auth/login') || Str::contains(ltrim($path, '/'), 'api/auth/login')) {
                $event = $status >= 200 && $status < 300 ? 'LOGIN' : 'LOGIN_FAILED';
            } elseif (Str::contains($path, '/api/auth/logout') || Str::contains(ltrim($path, '/'), 'api/auth/logout')) {
                $event = $status >= 200 && $status < 300 ? 'LOGOUT' : 'LOGOUT_FAILED';
            }

            // Resolver actor_id: autenticado (JWT api) o, en login exitoso, por email
            $actor = auth('api')->user() ?: auth()->user();
            $actorId = optional($actor)->id;
            // Si la ruta es pública pero viene token, intentar autenticarlo manualmente
            if (!$actorId && $request->bearerToken()) {
                try {
                    $userFromToken = JWTAuth::setToken($request->bearerToken())->authenticate();
                    $actorId = optional($userFromToken)->id;
                } catch (\Throwable $e) {
                    // Ignorar: puede no haber token válido
                }
            }
            if (!$actorId && $event === 'LOGIN' && $request->has('email')) {
                $user = User::where('email', $request->input('email'))->first();
                $actorId = $user?->id;
            }
            //codigo nuevo
            //$eventFinal = $event ?: $method;
            // Si es login/logout, siempre auditar
            // Si es un evento explícito (login / logout), siempre auditar
            if ($event) {
             $eventFinal = $event;
            } else {
                // Auditar únicamente DELETE
            if ($method !== 'DELETE') {
                return $response;
                }
            $eventFinal = 'DELETE';
            }

            //fin codigo nuevo
            AuditLog::create([
                'request_id' => $requestId,
                'actor_id'   => $actorId,
                'event'      => $eventFinal,
                'subject_type' => null,
                'subject_id' => null,
                'method'     => $method,
                'route'      => optional($request->route())->getName(),
                'path'       => ltrim($request->path(), '/'),
                'ip'         => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status_code' => $status,
                'duration_ms' => $durationMs,
                // Payload permite anexar metadatos que no ameritan columnas propias
                'payload'    => [
                    'db' => [
                        'selects' => $queryStats['selects'],
                        'inserts' => $queryStats['inserts'],
                        'updates' => $queryStats['updates'],
                        'deletes' => $queryStats['deletes'],
                        'tables'  => array_keys($queryStats['tables']),
                    ],
                ],
            ]);
        } catch (\Throwable $e) {
            // Nunca romper la request por fallo de auditoría; dejar traza para diagnóstico
            try { Log::error('audit_log_failed', ['error' => $e->getMessage()]);} catch (\Throwable $e2) {
            }
        }

        return $response;
    }
}
