<?php

namespace App\Http\Controllers\Admin\Analytics\Reportes;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AppointmentsReportsController extends Controller
{
public function exportSpecialityXlsx(Request $request): StreamedResponse {
        $from = $request->input('from');
        $to = $request->input('to');

        $query = DB::table('appointments as a')->whereNull('a.deleted_at');

        if ($from) {
            $query->whereDate('date_appointment', '>=', $from);
        }
        if ($to) {
            $query->whereDate('date_appointment', '<=', $to);
        }

        \Log::info('Consulta SQL Generada:', [$query->toSql(), $query->getBindings()]);
        
        // Unir con especialidades
        $rows = $query->leftJoin('specialities as s', 's.id', '=', 'a.specialitie_id')
                       ->select('s.name as speciality', DB::raw('COUNT(*) as total'))
                       ->groupBy('s.name')
                       ->get();

        \Log::info('Resultados obtenidos:', [$rows->toArray()]);

        if ($rows->isEmpty()) {
            return response()->json(['message' => 'No se encontraron datos'], 404);
        }

        $filename = 'citas_por_especialidad_' . now()->format('Ymd_His') . '.xlsx';
        $headers = [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->streamDownload(function () use ($rows) {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->fromArray(['Especialidad', 'Total'], null, 'A1');

            $rowNum = 2;
            foreach ($rows as $r) {
                $sheet->setCellValue("A{$rowNum}", $r->speciality);
                $sheet->setCellValue("B{$rowNum}", $r->total);
                $rowNum++;
            }

            foreach (range('A', $sheet->getHighestColumn()) as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, $headers);
    }

public function exportFranjaXlsx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse {
    $from = $request->input('from');
    $to = $request->input('to');

    $query = DB::table('appointments as a')->whereNull('a.deleted_at');

    if ($from) {
        $query->whereDate('date_appointment', '>=', $from);
    }
    if ($to) {
        $query->whereDate('date_appointment', '<=', $to);
    }

    \Log::info('Consulta SQL Generada:', [$query->toSql(), $query->getBindings()]);
    $rows = $query->select([
        DB::raw("LPAD(HOUR(date_appointment), 2, '0') as hour"),
        DB::raw('COUNT(*) as total'),
    ])->groupBy('hour')->get();

    \Log::info('Resultados obtenidos:', [$rows->toArray()]);

    if ($rows->isEmpty()) {
        return response()->json(['message' => 'No se encontraron datos'], 404);
    }

    $filename = 'citas_por_franja_horaria_' . now()->format('Ymd_His') . '.xlsx';
    $headers = [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
    ];

    return response()->streamDownload(function () use ($rows) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['Hora', 'Total'], null, 'A1');

        $rowNum = 2;
        foreach ($rows as $r) {
            $sheet->setCellValue("A{$rowNum}", $r->hour);
            $sheet->setCellValue("B{$rowNum}", $r->total);
            $rowNum++;
        }

        foreach (range('A', $sheet->getHighestColumn()) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output'); // Importante, esto genera el archivo correctamente
    }, $filename, $headers);
}

private function baseProductivityByDoctor($from, $to, $limit)
{
    $q = DB::table('appointments as a')
        ->join('users as d', 'd.id', '=', 'a.doctor_id')
        ->where('a.status', 2)
        ->whereNull('a.deleted_at');

    if ($from) $q->whereDate('a.date_appointment', '>=', $from);
    if ($to) $q->whereDate('a.date_appointment', '<=', $to);

    return $q->select([
            DB::raw("CONCAT(COALESCE(d.name,''),' ',COALESCE(d.surname,'')) as doctor"),
            DB::raw('COUNT(*) as total_attended'),
        ])
        ->groupBy('d.id','d.name','d.surname')
        ->orderByDesc('total_attended')
        ->limit($limit);
}

public function productivityByDoctor(Request $request)
{
    $from = $request->input('from');
    $to = $request->input('to');
    $limit = (int)($request->input('top', 10));

    $rows = $this->baseProductivityByDoctor($from, $to, $limit)->get();

    return response()->json([
        'data' => $rows,
        'total' => $rows->sum('total_attended'),
    ]);
}

public function exportModalityXlsx(Request $request): StreamedResponse {
    $from = $request->input('from') ? date('Y-m-d', strtotime($request->input('from'))) : null;
    $to = $request->input('to') ? date('Y-m-d', strtotime($request->input('to'))) : null;

    $query = DB::table('appointments as a')->whereNull('a.deleted_at');

    if ($from) {
        $query->whereDate('date_appointment', '>=', $from);
    }
    if ($to) {
        $query->whereDate('date_appointment', '<=', $to);
    }

    \Log::info('Consulta SQL Generada:', [$query->toSql(), $query->getBindings()]);

    $rows = $query->leftJoin('modality as m', 'm.id', '=', 'a.modality_id')
                   ->select(DB::raw("COALESCE(m.type, 'desconocida') as modality"), DB::raw('COUNT(*) as total'))
                   ->groupBy('modality')
                   ->get();

    \Log::info('Resultados obtenidos:', [$rows->toArray()]);

    if ($rows->isEmpty()) {
        return response()->json(['message' => 'No se encontraron datos'], 404);
    }

    $filename = 'citas_por_modalidad_' . now()->format('Ymd_His') . '.xlsx';
    $headers = [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'Content-Disposition' => "attachment; filename=\"{$filename}\""
    ];

    return response()->streamDownload(function () use ($rows) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['Modalidad', 'Total'], null, 'A1');

        $rowNum = 2;
        foreach ($rows as $r) {
            // Aquí accedemos a las propiedades del objeto
            $sheet->setCellValue("A{$rowNum}", $r->modality); // Acceso directo
            $sheet->setCellValue("B{$rowNum}", $r->total); // Acceso directo
            $rowNum++;
        }

        foreach (range('A', $sheet->getHighestColumn()) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
    }, $filename, $headers);
}

public function exportConfirmedVsCancelledXlsx(Request $request): StreamedResponse {
    $from = $request->input('from');
    $to = $request->input('to');
    $doctorId = $request->input('doctor_id');
    $patientId = $request->input('patient_id');
    $specialityId = $request->input('speciality_id');

    $applyCommonFilters = function ($q) use ($from, $to, $doctorId, $patientId, $specialityId) {
        if ($from) {
            $q->whereDate('date_appointment', '>=', $from);
        }
        if ($to) {
            $q->whereDate('date_appointment', '<=', $to);
        }
        if ($doctorId) {
            $q->where('doctor_id', $doctorId);
        }
        if ($patientId) {
            $q->where('patient_id', $patientId);
        }
        if ($specialityId) {
            $q->where('specialitie_id', $specialityId);
        }
    };

    // Confirmed appointments
    $confirmedByMonth = DB::table('appointments')
        ->select([
            DB::raw("DATE_FORMAT(date_appointment, '%Y-%m') as ym"),
            DB::raw('COUNT(*) as total'),
        ])
        ->whereNull('deleted_at')
        ->where('status', 2)
        ->when(true, $applyCommonFilters)
        ->groupBy('ym')
        ->orderBy('ym')
        ->get();

    // Cancelled appointments
    $cancelledByMonth = DB::table('appointments')
        ->select([
            DB::raw("DATE_FORMAT(date_appointment, '%Y-%m') as ym"),
            DB::raw('COUNT(*) as total'),
        ])
        ->whereNotNull('deleted_at')
        ->when(true, $applyCommonFilters)
        ->groupBy('ym')
        ->orderBy('ym')
        ->get();

    // Merge months
    $months = collect($confirmedByMonth)->pluck('ym')->merge(collect($cancelledByMonth)->pluck('ym'))->unique()->sort()->values();

    $by_month = $months->map(function ($ym) use ($confirmedByMonth, $cancelledByMonth) {
        $c = collect($confirmedByMonth)->firstWhere('ym', $ym);
        $x = collect($cancelledByMonth)->firstWhere('ym', $ym);
        return [
            'month' => $ym,
            'confirmed' => $c->total ?? 0,
            'cancelled' => $x->total ?? 0,
        ];
    });

    // Prepare XLSX
    $filename = 'confirmadas_vs_canceladas_' . now()->format('Ymd_His') . '.xlsx';
    $headers = [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
    ];

    return response()->streamDownload(function () use ($by_month) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['Mes', 'Confirmadas', 'Canceladas'], null, 'A1');

        $rowNum = 2;
        foreach ($by_month as $r) {
            $sheet->setCellValue("A{$rowNum}", $r['month']);
            $sheet->setCellValue("B{$rowNum}", $r['confirmed']);
            $sheet->setCellValue("C{$rowNum}", $r['cancelled']);
            $rowNum++;
        }

        foreach (range('A', $sheet->getHighestColumn()) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
    }, $filename, $headers);
}

public function exportProductivityXlsx(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
{
    $from = $request->input('from');
    $to = $request->input('to');
    $limit = (int)($request->input('top', 10));

    // normalizar fechas
    $from = $from ? date('Y-m-d', strtotime($from)) : null;
    $to   = $to   ? date('Y-m-d', strtotime($to))   : null;

    $rows = $this->baseProductivityByDoctor($from, $to, $limit)->get();

    if ($rows->isEmpty()) {
        \Log::warning('⚠ ExportProductivityXlsx no encontró datos con filtros:', $request->all());
    }

    $filename = 'citas_atendidas_por_doctor_' . now()->format('Ymd_His') . '.xlsx';
    $headers = [
        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'Content-Disposition' => "attachment; filename=\"{$filename}\"",
    ];

    return response()->streamDownload(function () use ($rows) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['Doctor', 'Atendidas'], null, 'A1');

        $rowNum = 2;
        foreach ($rows as $r) {
            $sheet->setCellValue("A{$rowNum}", $r->doctor);
            $sheet->setCellValue("B{$rowNum}", $r->total_attended);
            $rowNum++;
        }

        foreach (range('A', $sheet->getHighestColumn()) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
    }, $filename, $headers);
}

    public function index(Request $request)
    {
        $query = DB::table('appointments as a')
            ->join('users as d', 'd.id', '=', 'a.doctor_id')
            ->join('users as p', 'p.id', '=', 'a.patient_id')
            ->leftJoin('specialities as s', 's.id', '=', 'a.specialitie_id')
            ->whereNull('a.deleted_at')
            ->select([
                'a.id',
                DB::raw("CONCAT(COALESCE(p.name,''),' ',COALESCE(p.surname,'')) as patient"),
                DB::raw("CONCAT(COALESCE(d.name,''),' ',COALESCE(d.surname,'')) as doctor"),
                DB::raw('COALESCE(s.name, "") as speciality'),
                DB::raw("DATE_FORMAT(a.date_appointment, '%d.%m.%Y') as date"),
                DB::raw("CASE WHEN a.date_attention IS NOT NULL THEN 'Attended' ELSE 'Pending' END as status"),
            ]);

        // filters
        if ($request->filled('from')) {
            $query->whereDate('a.date_appointment', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('a.date_appointment', '<=', $request->input('to'));
        }
        if ($request->filled('doctor_id')) {
            $query->where('a.doctor_id', $request->input('doctor_id'));
        }
        if ($request->filled('patient_id')) {
            $query->where('a.patient_id', $request->input('patient_id'));
        }
        if ($request->filled('speciality_id')) {
            $query->where('a.specialitie_id', $request->input('speciality_id'));
        }

        $rows = $query->orderBy('a.date_appointment', 'desc')->get();
        return response()->json([
            'data' => $rows,
            'totalData' => $rows->count(),
        ]);
    }

    public function summary(Request $request)
    {
        // Base: no joins aquí; los joins se agregan en cada bloque según columnas/tablas detectadas
        $base = DB::table('appointments as a')
            ->whereNull('a.deleted_at');

        if ($request->filled('from')) {
            $base->whereDate('a.date_appointment', '>=', $request->input('from'));
        }
        if ($request->filled('to')) {
            $base->whereDate('a.date_appointment', '<=', $request->input('to'));
        }
        if ($request->filled('doctor_id')) {
            $base->where('a.doctor_id', $request->input('doctor_id'));
        }
        if ($request->filled('patient_id')) {
            $base->where('a.patient_id', $request->input('patient_id'));
        }
        // Filtro por especialidad (acepta parámetro speciality_id y autodetecta columna en BD)
        if ($request->filled('speciality_id')) {
            $specialtyCol = Schema::hasColumn('appointments', 'specialty_id') ? 'specialty_id'
                : (Schema::hasColumn('appointments', 'specialitie_id') ? 'specialitie_id' : null);
            if ($specialtyCol) {
                $base->where('a.' . $specialtyCol, $request->input('speciality_id'));
            }
        }

        // Evolución por fecha (usar DATE() para mayor compatibilidad)
        $byDate = (clone $base)
            ->select([
                DB::raw('DATE(a.date_appointment) as date'),
                DB::raw('COUNT(*) as total'),
            ])
            ->groupBy(DB::raw('DATE(a.date_appointment)'))
            ->orderBy(DB::raw('DATE(a.date_appointment)'))
            ->get();

        // Por estado (usar campo status: 1=Pending, 2=Attended)
        $byStatus = (clone $base)
            ->select([
                DB::raw("CASE WHEN a.status = 2 THEN 'Attended' ELSE 'Pending' END as status"),
                DB::raw('COUNT(*) as total'),
            ])
            ->groupBy('status')
            ->get();

        // Por especialidad: soportar ambas variantes de nombre (specialties/specialities y specialty_id/specialitie_id)
        $specialtyTable = Schema::hasTable('specialties') ? 'specialties' : (Schema::hasTable('specialities') ? 'specialities' : null);
        $specialtyCol = Schema::hasColumn('appointments', 'specialty_id') ? 'specialty_id' : (Schema::hasColumn('appointments', 'specialitie_id') ? 'specialitie_id' : null);

        if ($specialtyTable && $specialtyCol) {
            $bySpeciality = (clone $base)
                ->leftJoin($specialtyTable.' as s', 's.id', '=', 'a.'.$specialtyCol)
                ->select([
                    DB::raw('COALESCE(s.name, "") as speciality'),
                    DB::raw('COUNT(*) as total'),
                ])
                ->groupBy('speciality')
                ->get();
        } else {
            // Fallback: agrupar por ID cuando no se puede resolver el join/nombre
            $bySpeciality = (clone $base)
                ->select([
                    DB::raw('CAST(COALESCE(a.'.($specialtyCol ?: 'specialty_id').', 0) AS CHAR) as speciality'),
                    DB::raw('COUNT(*) as total'),
                ])
                ->groupBy('speciality')
                ->get();
        }

        return response()->json([
            'by_date' => $byDate,
            'by_status' => $byStatus,
            'by_speciality' => $bySpeciality,
        ]);
    }

    public function confirmedVsCancelled(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');
        $doctorId = $request->input('doctor_id');
        $patientId = $request->input('patient_id');
        $specialityId = $request->input('speciality_id');

        $applyCommonFilters = function ($q) use ($from, $to, $doctorId, $patientId, $specialityId) {
            if ($from) {
                $q->whereDate('date_appointment', '>=', $from);
            }
            if ($to) {
                $q->whereDate('date_appointment', '<=', $to);
            }
            if ($doctorId) {
                $q->where('doctor_id', $doctorId);
            }
            if ($patientId) {
                $q->where('patient_id', $patientId);
            }
            if ($specialityId) {
                $q->where('specialitie_id', $specialityId);
            }
        };

        // Confirmed: status = 2 and not deleted
        $confirmedByMonth = DB::table('appointments')
            ->select([
                DB::raw("DATE_FORMAT(date_appointment, '%Y-%m') as ym"),
                DB::raw('COUNT(*) as total'),
            ])
            ->whereNull('deleted_at')
            ->where('status', 2)
            ->when(true, $applyCommonFilters)
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        // Cancelled: consider soft-deleted
        $cancelledByMonth = DB::table('appointments')
            ->select([
                DB::raw("DATE_FORMAT(date_appointment, '%Y-%m') as ym"),
                DB::raw('COUNT(*) as total'),
            ])
            ->whereNotNull('deleted_at')
            ->when(true, $applyCommonFilters)
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        // Merge months
        $months = collect($confirmedByMonth)->pluck('ym')->merge(collect($cancelledByMonth)->pluck('ym'))->unique()->sort()->values();

        $by_month = $months->map(function ($ym) use ($confirmedByMonth, $cancelledByMonth) {
            $c = collect($confirmedByMonth)->firstWhere('ym', $ym);
            $x = collect($cancelledByMonth)->firstWhere('ym', $ym);
            return [
                'month' => $ym,
                'confirmed' => $c->total ?? 0,
                'cancelled' => $x->total ?? 0,
            ];
        });

        return response()->json([
            'totals' => [
                'confirmed' => $confirmedByMonth->sum('total'),
                'cancelled' => $cancelledByMonth->sum('total'),
            ],
            'by_month' => $by_month,
        ]);
    }

    public function byModality(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');

        $q = DB::table('appointments as a')
            ->leftJoin('modality as m', 'm.id', '=', 'a.modality_id')
            ->whereNull('a.deleted_at');

        if ($from) $q->whereDate('a.date_appointment', '>=', $from);
        if ($to) $q->whereDate('a.date_appointment', '<=', $to);

        $rows = $q->select([
                DB::raw("COALESCE(m.type, 'desconocida') as modality"),
                DB::raw('COUNT(*) as total'),
            ])
            ->groupBy('modality')
            ->orderBy('modality')
            ->get();

        return response()->json([
            'by_modality' => $rows,
            'total' => $rows->sum('total'),
        ]);
    }

    public function newVsReturning(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');

        // Subconsulta: primera cita de cada paciente
        $firstAppt = DB::table('appointments')
            ->select('patient_id', DB::raw('MIN(date_appointment) as first_at'))
            ->whereNull('deleted_at')
            ->groupBy('patient_id');

        // Pacientes con al menos una cita en el periodo
        $patientsInRange = DB::table('appointments')
            ->select('patient_id')
            ->whereNull('deleted_at')
            ->when($from, fn($q) => $q->whereDate('date_appointment', '>=', $from))
            ->when($to, fn($q) => $q->whereDate('date_appointment', '<=', $to))
            ->groupBy('patient_id');

        $joined = DB::query()
            ->fromSub($patientsInRange, 'p')
            ->joinSub($firstAppt, 'f', 'f.patient_id', '=', 'p.patient_id')
            ->select([
                DB::raw("SUM(CASE WHEN DATE(f.first_at) >= ? AND DATE(f.first_at) <= ? THEN 1 ELSE 0 END) as new_patients"),
                DB::raw('COUNT(*) as total_patients'),
            ])
            ->setBindings([$from ?: '1000-01-01', $to ?: '9999-12-31']);

        $row = $joined->first();
        $new = (int) ($row->new_patients ?? 0);
        $total = (int) ($row->total_patients ?? 0);
        $returning = max(0, $total - $new);

        return response()->json([
            'totals' => [
                'new' => $new,
                'returning' => $returning,
                'total' => $total,
            ],
        ]);
    }

    public function byHour(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');
        $doctorId = $request->input('doctor_id');
        $patientId = $request->input('patient_id');
        $specialityId = $request->input('speciality_id');

        $q = DB::table('appointments')
            ->whereNull('deleted_at');

        if ($from) $q->whereDate('date_appointment', '>=', $from);
        if ($to) $q->whereDate('date_appointment', '<=', $to);
        if ($doctorId) $q->where('doctor_id', $doctorId);
        if ($patientId) $q->where('patient_id', $patientId);
        if (\Schema::hasColumn('appointments', 'specialty_id') && $specialityId) {
            $q->where('specialty_id', $specialityId);
        }

        $rows = $q->select([
                DB::raw("LPAD(HOUR(date_appointment), 2, '0') as hour"),
                DB::raw('COUNT(*) as total'),
            ])
            ->groupBy('hour')
            ->orderBy('hour')
            ->get();

        return response()->json([
            'by_hour' => $rows,
            'total' => $rows->sum('total'),
        ]);
    }
}
