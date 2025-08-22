<?php

namespace App\Http\Controllers\Admin\Analytics\Reportes;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AppointmentsReportsController extends Controller
{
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

    public function productivityByDoctor(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');
        $limit = (int)($request->input('top', 10));

        $q = DB::table('appointments as a')
            ->join('users as d', 'd.id', '=', 'a.doctor_id')
            ->whereNull('a.deleted_at')
            ->where('a.status', 2); // atendidas

        if ($from) $q->whereDate('a.date_appointment', '>=', $from);
        if ($to) $q->whereDate('a.date_appointment', '<=', $to);

        $rows = $q->select([
                DB::raw("CONCAT(COALESCE(d.name,''),' ',COALESCE(d.surname,'')) as doctor"),
                DB::raw('COUNT(*) as total_attended'),
            ])
            ->groupBy('doctor')
            ->orderByDesc('total_attended')
            ->limit($limit)
            ->get();

        return response()->json([
            'data' => $rows,
            'total' => $rows->sum('total_attended'),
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

    public function incomeByMonth(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');
        $doctorId = $request->input('doctor_id');
        $patientId = $request->input('patient_id');

        $specialtyCol = \Schema::hasColumn('appointments', 'specialty_id') ? 'specialty_id'
            : (\Schema::hasColumn('appointments', 'specialitie_id') ? 'specialitie_id' : null);
        $specialityId = $request->input('speciality_id');

        $q = DB::table('appointments')
            ->whereNull('deleted_at');

        if ($from) $q->whereDate('date_appointment', '>=', $from);
        if ($to) $q->whereDate('date_appointment', '<=', $to);
        if ($doctorId) $q->where('doctor_id', $doctorId);
        if ($patientId) $q->where('patient_id', $patientId);
        if ($specialtyCol && $specialityId) $q->where($specialtyCol, $specialityId);

        $rows = $q->select([
                DB::raw("DATE_FORMAT(date_appointment, '%Y-%m') as ym"),
                DB::raw('SUM(COALESCE(amount,0)) as income'),
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as attended"),
            ])
            ->groupBy('ym')
            ->orderBy('ym')
            ->get();

        return response()->json([
            'total_income' => $rows->sum('income'),
            'by_month' => $rows,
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

    public function leadTime(Request $request)
    {
        $from = $request->input('from');
        $to = $request->input('to');
        $doctorId = $request->input('doctor_id');
        $patientId = $request->input('patient_id');
        $specialityId = $request->input('speciality_id');

        $base = DB::table('appointments as a')
            ->join('appointment_attentions as aa', function($join){
                $join->on('aa.appointment_id', '=', 'a.id')
                     ->whereNull('aa.deleted_at');
            })
            ->whereNull('a.deleted_at');

        if ($from) $base->whereDate('aa.created_at', '>=', $from);
        if ($to) $base->whereDate('aa.created_at', '<=', $to);
        if ($doctorId) $base->where('a.doctor_id', $doctorId);
        if ($patientId) $base->where('a.patient_id', $patientId);
        if (\Schema::hasColumn('appointments', 'specialty_id') && $specialityId) {
            $base->where('a.specialty_id', $specialityId);
        }

        $overall = (clone $base)
            ->select([ DB::raw('AVG(TIMESTAMPDIFF(HOUR, a.created_at, aa.created_at)) as avg_hours'), DB::raw('COUNT(*) as cnt') ])
            ->first();

        $avgHours = (float) ($overall->avg_hours ?? 0);
        $count = (int) ($overall->cnt ?? 0);

        $byDay = (clone $base)
            ->select([
                DB::raw('DATE(aa.created_at) as day'),
                DB::raw('AVG(TIMESTAMPDIFF(HOUR, a.created_at, aa.created_at)) as avg_hours'),
                DB::raw('COUNT(*) as total'),
            ])
            ->groupBy('day')
            ->orderBy('day')
            ->get();

        return response()->json([
            'overall' => [
                'avg_hours' => round($avgHours, 2),
                'avg_days' => round($avgHours / 24, 2),
                'count' => $count,
            ],
            'by_day' => $byDay,
        ]);
    }
}
