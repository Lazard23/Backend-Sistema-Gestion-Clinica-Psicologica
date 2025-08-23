<?php

namespace App\Http\Controllers\Admin\Analytics\Audit;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Support\AuditMessage;

/**
 * Endpoints de consulta/export de auditoría.
 *
 * Consideraciones:
 * - Aplica un "windowing" por defecto a los últimos N ids para evitar escanear
 *   toda la tabla si no se envían filtros (configurable vía AUDIT_DEFAULT_LIMIT).
 * - Limita el rango de fechas (AUDIT_MAX_RANGE_DAYS) cuando se usan `from` y `to`.
 * - Enriquecer cada fila con un `message` legible para la UI a través de
 *   App\Support\AuditMessage.
 */
class AuditLogController extends Controller
{
    /**
     * Lista paginada de logs con filtros y metadatos resumidos (conteo por status,
     * anclas de ventana, etc.).
     */
    public function index(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'actor_id' => ['nullable', 'integer'],
            'actor_email' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:50'], // alias de event
            'method' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable'], // puede ser int exacto o grupo 2xx/4xx
            'q' => ['nullable', 'string', 'max:255'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'before_id' => ['nullable', 'integer', 'min:1'],
            'after_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $from = $request->input('from') ? Carbon::parse($request->input('from'))->startOfDay() : null;
        $to = $request->input('to') ? Carbon::parse($request->input('to'))->endOfDay() : null;
        // Límite de rango para proteger la BD
        $maxDays = (int) (env('AUDIT_MAX_RANGE_DAYS', 3));
        // Datos de actor para filtros por usuario
        $actorId = $request->input('actor_id');
        $actorEmail = $request->input('actor_email');
        if ($from && $to && $to->gt((clone $from)->addDays($maxDays))) {
            return response()->json([
                'message' => "El rango máximo permitido es de {$maxDays} días. Ajuste las fechas."
            ], 422);
        }
        // $actorId y $actorEmail ya definidos arriba
        $perPage = $request->integer('per_page', 20);

        // Query de datos (con ventana/cursor si aplica)
        $query = $this->buildFilteredQuery($request);
        // Query completa (sin ventana/cursor) para totales/contadores globales del conjunto filtrado
        $queryFull = $this->buildFilteredQuery($request, false);

        // Señalizar si se aplicó ventana por defecto (últimos N ids)
        $fromProvided = (bool) $request->input('from');
        $toProvided = (bool) $request->input('to');
        $actorIdProvided = (bool) $request->input('actor_id');
        $actorEmailProvided = (bool) $request->input('actor_email');
        $beforeIdProvided = (bool) $request->input('before_id');
        $afterIdProvided = (bool) $request->input('after_id');
        $defaultLimit = (int) env('AUDIT_DEFAULT_LIMIT', 30000);
        $maxId = AuditLog::max('id');
        $minIdForDefault = $maxId ? max(0, $maxId - $defaultLimit) : null;
        $windowed = !$fromProvided && !$toProvided && !$actorIdProvided && !$actorEmailProvided && !$beforeIdProvided && !$afterIdProvided;

        // Evitar conteos pesados si solo hay filtros ligeros con ventana por defecto
        $methodProvided = (bool) $request->input('method');
        $statusProvided = (bool) $request->input('status');
        $typeProvided = (bool) $request->input('type');
        $qProvided = (bool) $request->input('q');
        $avoidHeavyCounts = $windowed && ($methodProvided || $statusProvided || $typeProvided || $qProvided);

        if ($avoidHeavyCounts) {
            $success2xx = $errors4xx = $errors5xx = null;
        } else {
            // Contadores de errores sobre el conjunto filtrado completo (sin ventana)
            $success2xx = (clone $queryFull)->whereBetween('status_code', [200, 299])->count();
            $errors4xx = (clone $queryFull)->whereBetween('status_code', [400, 499])->count();
            $errors5xx = (clone $queryFull)->whereBetween('status_code', [500, 599])->count();
        }

        $paginator = $query->paginate($perPage)->appends($request->query());

        // Enriquecer con mensaje representativo para el usuario (mensaje amigable)
        $items = collect($paginator->items())->map(function ($row) {
            try {
                if ($row instanceof \App\Models\AuditLog) {
                    $arr = $row->toArray();
                    $arr['message'] = AuditMessage::build($row);
                    return $arr;
                }
            } catch (\Throwable $e) {}
            return $row;
        })->all();

        return response()->json([
            'data' => $items,
            'meta' => [
                'total' => $paginator->total(),
                // Evitar conteo total filtrado completo si hay riesgo de escaneo costoso
                'total_filtered' => $avoidHeavyCounts ? null : (clone $queryFull)->count(),
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'status_counts' => ($avoidHeavyCounts ? null : [ '2xx' => $success2xx, '4xx' => $errors4xx, '5xx' => $errors5xx ]),
                'windowed' => (bool) $windowed,
                'default_limit' => $defaultLimit,
                'anchors' => [
                    'max_id' => $maxId,
                    'min_id_default' => $minIdForDefault,
                ],
            ],
        ]);

    }

    /**
     * Exporta un archivo Excel XLSX usando PhpSpreadsheet.
     * Requiere dependencia: phpoffice/phpspreadsheet.
     */
    public function exportXlsx(Request $request): StreamedResponse
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        // Límite de rango si se proveen fechas
        if ($request->filled('from') && $request->filled('to')) {
            $from = Carbon::parse($request->input('from'))->startOfDay();
            $to = Carbon::parse($request->input('to'))->endOfDay();
            $maxDays = (int) (env('AUDIT_MAX_RANGE_DAYS', 3));
            if ($to->gt((clone $from)->addDays($maxDays))) {
                return response()->json([
                    'message' => "El rango máximo permitido es de {$maxDays} días. Ajuste las fechas."
                ], 422);
            }
        }

        $query = $this->buildFilteredQuery($request);
        $filename = 'audit_logs_' . now()->format('Ymd_His') . '.xlsx';
        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->streamDownload(function () use ($query) {
            // Asegúrese de instalar la dependencia: composer require phpoffice/phpspreadsheet
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();

            // Encabezados
            $headers = ['Fecha', 'Accion', 'Status', 'Usuario', 'Email', 'Ruta', 'Path', 'IP', 'UserAgent', 'Duración(ms)', 'RequestID'];
            $sheet->fromArray($headers, null, 'A1');

            $rowNum = 2;
            $query->limit(1000)->chunk(500, function($rows) use ($sheet, &$rowNum) {
                foreach ($rows as $row) {
                    $action = $row->event ?: $row->method;
                    $data = [
                        optional($row->created_at)->toDateTimeString(),
                        $action,
                        $row->status_code,
                        optional($row->actor)->name,
                        optional($row->actor)->email,
                        $row->route,
                        $row->path,
                        $row->ip,
                        $row->user_agent,
                        $row->duration_ms,
                        $row->request_id,
                    ];
                    $sheet->fromArray($data, null, 'A' . $rowNum);
                    $rowNum++;
                }
            });

            // Autosize columnas
            foreach (range('A', $sheet->getHighestColumn()) as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);
        }, $filename, $headers);
    }

    /**
     * Exporta CSV (hasta 10k filas por stream en chunks de 1000 para memoria).
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        // Límite de rango si se proveen fechas
        if ($request->filled('from') && $request->filled('to')) {
            $from = Carbon::parse($request->input('from'))->startOfDay();
            $to = Carbon::parse($request->input('to'))->endOfDay();
            $maxDays = (int) (env('AUDIT_MAX_RANGE_DAYS', 3));
            if ($to->gt((clone $from)->addDays($maxDays))) {
                return response()->json([
                    'message' => "El rango máximo permitido es de {$maxDays} días. Ajuste las fechas."
                ], 422);
            }
        }

        $query = $this->buildFilteredQuery($request);
        $filename = 'audit_logs_' . now()->format('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Fecha', 'Accion', 'Status', 'Usuario', 'Email', 'Ruta', 'Path', 'IP', 'UserAgent', 'Duración(ms)', 'RequestID']);
            $query->limit(1000)->chunk(500, function($rows) use ($out) {
                foreach ($rows as $row) {
                    $action = $row->event ?: $row->method;
                    fputcsv($out, [
                        optional($row->created_at)->toDateTimeString(),
                        $action,
                        $row->status_code,
                        optional($row->actor)->name,
                        optional($row->actor)->email,
                        $row->route,
                        $row->path,
                        $row->ip,
                        $row->user_agent,
                        $row->duration_ms,
                        $row->request_id,
                    ]);
                }
            });
            fclose($out);
        }, $filename, $headers);
    }

    /**
     * Exporta un archivo compatible con Excel (texto tabulado con extensión .xls)
     * para abrilo fácilmente sin advertencias en algunos entornos.
     */
    public function exportXls(Request $request): StreamedResponse
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);
        // Límite de rango si se proveen fechas
        if ($request->filled('from') && $request->filled('to')) {
            $from = Carbon::parse($request->input('from'))->startOfDay();
            $to = Carbon::parse($request->input('to'))->endOfDay();
            $maxDays = (int) (env('AUDIT_MAX_RANGE_DAYS', 3));
            if ($to->gt((clone $from)->addDays($maxDays))) {
                return response()->json([
                    'message' => "El rango máximo permitido es de {$maxDays} días. Ajuste las fechas."
                ], 422);
            }
        }

        $query = $this->buildFilteredQuery($request);
        $filename = 'audit_logs_' . now()->format('Ymd_His') . '.xls';
        $headers = [
            'Content-Type' => 'application/vnd.ms-excel',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];
        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            // Separador por tabulaciones para mejor compatibilidad
            $head = ['Fecha', 'Accion', 'Status', 'Usuario', 'Email', 'Ruta', 'Path', 'IP', 'UserAgent', 'Duración(ms)', 'RequestID'];
            fwrite($out, implode("\t", $head) . "\n");
            $query->limit(1000)->chunk(500, function($rows) use ($out) {
                foreach ($rows as $row) {
                    $action = $row->event ?: $row->method;
                    $line = [
                        optional($row->created_at)->toDateTimeString(),
                        $action,
                        $row->status_code,
                        optional($row->actor)->name,
                        optional($row->actor)->email,
                        $row->route,
                        $row->path,
                        $row->ip,
                        $row->user_agent,
                        $row->duration_ms,
                        $row->request_id,
                    ];
                    fwrite($out, implode("\t", array_map(function($v){
                        return str_replace(["\t", "\n", "\r"], ' ', (string) $v);
                    }, $line)) . "\n");
                }
            });
            fclose($out);
        }, $filename, $headers);
    }

    /**
     * Construye la consulta base aplicando los filtros recibidos.
     *
     * Si $applyWindowing es true y no hay filtros de fecha/actor, limita la
     * búsqueda a los últimos N IDs para evitar escaneos completos.
     */
    private function buildFilteredQuery(Request $request, bool $applyWindowing = true)
    {
        $from = $request->input('from') ? Carbon::parse($request->input('from'))->startOfDay() : null;
        $to = $request->input('to') ? Carbon::parse($request->input('to'))->endOfDay() : null;
        $actorId = $request->input('actor_id');
        $actorEmail = $request->input('actor_email');
        $type = $request->input('type');
        $methodFilter = $request->input('method');
        $statusFilter = $request->input('status');
        $q = $request->input('q');
        $beforeId = $request->input('before_id');
        $afterId = $request->input('after_id');

        $defaultWindow = $applyWindowing && !$from && !$to && !$actorId && !$actorEmail;
        $defaultLimit = (int) env('AUDIT_DEFAULT_LIMIT', 30000);
        $minIdForDefault = null;
        if ($defaultWindow) {
            $maxId = AuditLog::max('id');
            if ($maxId) {
                $minIdForDefault = max(0, $maxId - $defaultLimit);
            }
        }

        return AuditLog::with(['actor:id,name,email'])
            ->when($defaultWindow && $minIdForDefault !== null, function ($q2) use ($minIdForDefault) {
                $q2->where('id', '>', $minIdForDefault);
            })
            ->when($applyWindowing && $beforeId, fn($q2) => $q2->where('id', '<', (int) $beforeId))
            ->when($applyWindowing && $afterId, fn($q2) => $q2->where('id', '>', (int) $afterId))
            ->when($from, fn($q2) => $q2->where('created_at', '>=', $from))
            ->when($to, fn($q2) => $q2->where('created_at', '<=', $to))
            ->when($actorId, fn($q2) => $q2->where('actor_id', $actorId))
            ->when($actorEmail, fn($q2) => $q2->whereHas('actor', function($qq) use ($actorEmail) {
                $like = "%" . str_replace(['%','_'], ['\\%','\\_'], $actorEmail) . "%";
                $qq->where('email', 'like', $like);
            }))
            ->when($type, fn($q2) => $q2->where('event', $type))
            ->when($methodFilter, fn($q2) => $q2->where('method', strtoupper($methodFilter)))
            ->when($statusFilter, function ($q2) use ($statusFilter) {
                if (is_numeric($statusFilter)) {
                    $q2->where('status_code', (int) $statusFilter);
                } elseif (is_string($statusFilter) && preg_match('/^[2345]xx$/', $statusFilter)) {
                    $hundreds = (int) $statusFilter[0];
                    $q2->whereBetween('status_code', [$hundreds * 100, $hundreds * 100 + 99]);
                }
            })
            ->when($q, function ($q2) use ($q) {
                $like = "%" . str_replace(['%','_'], ['\\%','\\_'], $q) . "%";
                $q2->where(function ($inner) use ($like) {
                    $inner->where('route', 'like', $like)
                          ->orWhere('path', 'like', $like)
                          ->orWhere('ip', 'like', $like)
                          ->orWhere('user_agent', 'like', $like);
                });
            })
            ->orderByDesc('created_at');
    }
}
