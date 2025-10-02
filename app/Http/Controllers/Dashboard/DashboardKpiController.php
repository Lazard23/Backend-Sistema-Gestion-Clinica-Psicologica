<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Appointment\Appointment;
use App\Http\Resources\Appointment\AppointmentCollection;

class DashboardKpiController extends Controller
{
    
    public function config(){
        $users = User::orderBy("id","desc")
                ->whereHas("roles",function($q){
                    $q->where("name","like","%DOCTOR%");
                })
                // ->where("state",1)
                ->get();

        return response()->json([
            "doctors" => $users->map(function($user){
                return [
                    "id" => $user->id,
                    "full_name" => $user->name.' '.$user->surname,
                ];
            }),
        ]);
    }
    
    public function dashboard_admin(Request $request){
        if(!auth('api')->user()->can('admin_dashboard')){
            return response()->json(["message" => "EL USUARIO NO ESTA AUTORIZADO"],403);
        }
        date_default_timezone_set('America/El_Salvador');
        // MES ACTUAL - APPOINTMENTS

        $now = now();
        /*$num_appointments_current = DB::table("appointments")->where("deleted_at",NULL)
                            ->whereYear("date_appointment",$now->format("Y"))
                            ->whereMonth("date_appointment",$now->format("m"))
                            ->count();*/
        $num_appointments_current = DB::table('appointments as a')
            ->where('a.status', 2)
            ->whereNull('a.deleted_at')
            ->whereBetween(DB::raw('COALESCE(a.date_attention, a.date_appointment)'), [
                $now->copy()->startOfMonth(),
                $now->copy()->startOfMonth()->addMonth()
            ])
            ->count();

        // Nueva consulta para estadísticas por género
        $genderStats = DB::table('users as u')
            ->join('appointments as a', 'u.id', '=', 'a.patient_id')
            ->whereNull('a.deleted_at')
            ->whereYear('a.date_appointment', $now->format('Y'))
            ->whereMonth('a.date_appointment', $now->format('m'))
            ->select(
                'u.gender',
                DB::raw('COUNT(DISTINCT u.id) as user_count'),
                DB::raw("CASE 
                    WHEN u.gender = 1 THEN 'Masculino' 
                    WHEN u.gender = 2 THEN 'Femenino' 
                    ELSE 'Otro' 
                END as gender_name")
            )
            ->groupBy('u.gender')
            ->get();
        
        // TOTAL DE CITAS POR MES (según date_appointment, año actual)
        $appointmentsByMonth = DB::table('appointments')
            ->selectRaw('
                MONTH(date_appointment) AS mes_num,
                MONTHNAME(date_appointment) AS mes_nombre,
                COUNT(*) AS total_citas
            ')
            ->whereNotNull('date_appointment')
            ->whereNull('deleted_at')
            ->whereYear('date_appointment', $now->format('Y'))
            ->groupByRaw('MONTH(date_appointment), MONTHNAME(date_appointment)')
            ->orderByRaw('mes_num')
            ->get();

        // Formatear resultados de género
        $genderData = [
            'male' => 0,
            'female' => 0
        ];
        
        foreach ($genderStats as $stat) {
            if ($stat->gender == 1) {
                $genderData['male'] = $stat->user_count;
            } elseif ($stat->gender == 2) {
                $genderData['female'] = $stat->user_count;
            }
        }

        // Modalidad - MES ACTUAL 05.08.2025
        $modalityStats = DB::table('appointments as a')
            ->join('modality as m', 'a.modality_id', '=', 'm.id')
            ->whereNull('a.deleted_at')
            ->whereYear('a.date_appointment', $now->format('Y'))
            ->whereMonth('a.date_appointment', $now->format('m'))
            ->whereIn('m.type', ['EN_LINEA', 'PRESENCIAL'])
            ->select(
                'm.type as modalidad',
                DB::raw('COUNT(*) as total_citas')
            )
            ->groupBy('m.type')
            ->orderBy('modalidad')
            ->get();

        // Formatear resultados de modalidad (opcional)
        $modalityData = [
            'online' => 0,
            'presencial' => 0
        ];

        foreach ($modalityStats as $mod) {
            if ($mod->modalidad === 'EN_LINEA') {
                $modalityData['online'] = $mod->total_citas;
            } elseif ($mod->modalidad === 'PRESENCIAL') {
                $modalityData['presencial'] = $mod->total_citas;
            }
        }
        
        // TOTAL DE CITAS REGISTRADAS POR MES (según created_at)
        $num_appointments_by_month = DB::table('appointments')
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m') as mes, COUNT(*) as total_citas")
            ->whereNull('deleted_at')
            ->groupByRaw("DATE_FORMAT(created_at, '%Y-%m')")
            ->orderByRaw("mes ASC")
            ->get();
        
        /* Total de citas del mes actual agrupadas por facultad
        $appointmentsByFaculty = DB::table('appointments as a')
            ->join('subjects_users as su', 'su.group_id', '=', 'a.group_subjects_id')
            ->join('subjects as s', 's.id', '=', 'su.subject_id')
            ->join('degree_programs as dp', 'dp.id', '=', 's.degree_programs_id')
            ->join('faculties as f', 'f.id', '=', 'dp.faculty_id')
            ->whereNull('a.deleted_at')
            ->whereDate('a.date_appointment', '>=', now()->copy()->startOfMonth())
            ->whereDate('a.date_appointment', '<', now()->copy()->startOfMonth()->addMonth())
            ->select(
                'f.name as facultad',
                DB::raw('COUNT(DISTINCT a.id) as total_citas')
            )
            ->groupBy('f.name')
            ->orderByDesc('total_citas')
            ->get();*/

        // Por escuela de la facultad (MES/AÑO ACTUAL)
        $start = now()->startOfMonth();
        $end   = (clone $start)->addMonth();

        // Subconsulta: citas únicas (a.id) con su escuela
        $sub = DB::table('degree_programs as dp')
            ->join('faculties as f', 'f.id', '=', 'dp.faculty_id') // opcional si solo tienes una facultad
            ->leftJoin('subjects as s', 's.degree_programs_id', '=', 'dp.id')
            ->leftJoin('subjects_users as su', 'su.subject_id', '=', 's.id')
            ->leftJoin('appointments as a', function ($join) {
                $join->on('a.group_subjects_id', '=', 'su.group_id')
                    ->on('a.patient_id',        '=', 'su.user_id');
            })
            ->where('a.status', 2) // atendidas
            ->whereNull('a.deleted_at')
            ->whereBetween(DB::raw('COALESCE(a.date_attention, a.date_appointment)'), [$start, $end])
            ->selectRaw('DISTINCT a.id, dp.id as dp_id, dp.name AS escuela');

        // Agregado por escuela (cuenta las citas únicas)
        $appointmentsBySchool = DB::query()
            ->fromSub($sub, 'sub')
            ->selectRaw('dp_id as id, escuela, COUNT(*) AS total_citas_atendidas')
            ->groupBy('dp_id', 'escuela')
            ->orderByDesc('total_citas_atendidas')
            ->orderBy('escuela')
            ->get();


        return response()->json([
            "num_appointments_current" => $num_appointments_current,
            "num_appointments_by_month" => $num_appointments_by_month,
            "appointments_by_month_real" => $appointmentsByMonth,
            "gender_stats" => $genderData,
            "modality_stats" => $modalityData,
            //"appointments_by_faculty" => $appointmentsByFaculty,
            //"appointments_by_school" => $appointmentsBySchool,
            "appointments_by_faculty" => $appointmentsBySchool,
            "appointments_by_school"  => $appointmentsBySchool,
        ]);
    }

    public function dashboard_admin_year(Request $request) {

        if(!auth('api')->user()->can('admin_dashboard')){
            return response()->json(["message" => "EL USUARIO NO ESTA AUTORIZADO"],403);
        }
        $year = $request->year;

        $query_patient_by_genders = DB::table("appointments")->where("appointments.deleted_at",NULL)
                        ->whereYear("appointments.date_appointment",$year)
                        ->join("patients","appointments.patient_id", "=", "patients.id")
                        ->select(
                            DB::raw("YEAR(appointments.date_appointment) as year"),
                            DB::raw("MONTH(appointments.date_appointment) as month"),
                            DB::raw("SUM(CASE WHEN patients.gender = 1 THEN 1 ELSE 0 END) as hombre"),
                            DB::raw("SUM(CASE WHEN patients.gender = 2 THEN 1 ELSE 0 END) as mujer")
                        )->groupBy("year",'month')
                        ->orderBy("year")
                        ->orderBy("month")
                        ->get();

        $query_patients_speciality = DB::table("appointments")->where("appointments.deleted_at",NULL)
                                    ->whereYear("appointments.date_appointment",$year)
                                    ->join("specialities","appointments.specialitie_id", "=", "specialities.id")
                                    ->select("specialities.name as name",DB::raw("COUNT(appointments.specialitie_id) as count"))
                                    ->groupBy("specialities.name")
                                    ->get();

        $query_patients_speciality_percentage = collect([]);
        $total_patients_speciality = $query_patients_speciality->sum("count");
        foreach ($query_patients_speciality as $key => $query_specialitity) {
           $count_by_specialitity = $query_specialitity->count;
           // 100
           // 15 -> 15/100 -> 0.15 * 100 = 15 %    
           $percentage = round(($count_by_specialitity/$total_patients_speciality) * 100,2);
           $query_patients_speciality_percentage->push([
            "name" => $query_specialitity->name,
            "percentage" => $percentage,
           ]);
        }

        $query_income_year = DB::table("appointments")->where("appointments.deleted_at",NULL)
                        ->whereYear("appointments.date_appointment",$year)
                        // ->where("appointments.status_pay",2)
                        ->select(
                            DB::raw("YEAR(appointments.date_appointment) as year"),
                            DB::raw("MONTH(appointments.date_appointment) as month"),
                            DB::raw("SUM(appointments.amount) as income")
                        )->groupBy("year",'month')
                        ->orderBy("year")
                        ->orderBy("month")
                        ->get();
        $months_name = array("Enero","Febrero","Marzo","Abril","Mayo","Junio","Julio","Agosto","Septiembre","Octubre","Noviembre","Diciembre");
        return response()->json([
            "months_name" => $months_name,
            "query_income_year" => $query_income_year,
            "query_patients_speciality_percentage" => $query_patients_speciality_percentage,
            "query_patients_speciality" => $query_patients_speciality,
            "query_patient_by_genders" => $query_patient_by_genders,
        ]);

    }

    //DASBOARD OF DOCTOR
    /*public function dashboard_doctor(Request $request){

        
        date_default_timezone_set('America/El_Salvador');
        $user = auth('api')->user(); // usuario logueado

        if (!$user) {
            return response()->json(["message" => "NO AUTENTICADO"], 401);
        }

        date_default_timezone_set('America/El_Salvador');

        // Validar que sea doctor de psicología (specialitie_id = 1)
        if ($user->specialitie_id != 1) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        // === Consulta equivalente a tu SQL ===
        $appointmentsStats = DB::table('appointments as a')
            ->selectRaw("
                MONTH(a.date_appointment) AS mes_num,
                MONTHNAME(a.date_appointment) AS mes_nombre,
                SUM(CASE WHEN a.status = 1 THEN 1 ELSE 0 END) AS citas_pendientes,
                SUM(CASE WHEN a.status = 2 THEN 1 ELSE 0 END) AS citas_atendidas
            ")
            ->where('a.doctor_id', $user->id)
            ->whereNull('a.deleted_at')
            ->whereYear('a.date_appointment', $now->year)
            ->groupByRaw('mes_num, mes_nombre')
            ->orderBy('mes_num')
            ->get();

        /*$doctor_id = $request->doctor_id;
        // MES ACTUAL - APPOINTMENTS
        $now = now();
        $num_appointments_current = DB::table("appointments")->where("deleted_at",NULL)
                            ->where("doctor_id",$doctor_id)
                            ->whereYear("date_appointment",$now->format("Y"))
                            ->whereMonth("date_appointment",$now->format("m"))
                            ->count();
        // MES ANTERIOR - APPOINTMENTS
        $before = now()->subMonth();
        $num_appointments_before = DB::table("appointments")->where("deleted_at",NULL)
                            ->where("doctor_id",$doctor_id)
                            ->whereYear("date_appointment",$before->format("Y"))
                            ->whereMonth("date_appointment",$before->format("m"))
                            ->count();

        // TOTAL POR MES ATENDIDO 2025
        $totalAppointmentsCurrentYear = DB::table("appointments")
                            ->whereNull("deleted_at")
                            ->where("doctor_id", $doctor_id)
                            ->whereYear("date_appointment", now()->format("Y"))
                            ->count();
        // TOTAL DE CITAS POR MES (agrupadas por fecha 'YYYY-MM') 262025
        $totalAppointmentsByMonth = DB::table('appointments')
                            ->select(
                                DB::raw("DATE_FORMAT(date_appointment, '%Y-%m') as mes"),
                                DB::raw("COUNT(*) as total")
                            )
                            ->whereNull("deleted_at")
                            ->where("doctor_id", $doctor_id)
                            ->groupBy("mes")
                            ->orderBy("mes")
                            ->get();

        // VS % - APPOINTMENTS
        $porcentajeD = 0;
        if($num_appointments_before > 0){
            $porcentajeD = (($num_appointments_current - $num_appointments_before) / $num_appointments_before)*100;
        }

        // MES ACTUAL - APPOINTMENTS-ATTENTION
        $now = now();
        $num_appointments_attetion_current = DB::table("appointments")->where("deleted_at",NULL)
                            ->where("doctor_id",$doctor_id)
                            ->whereYear("date_attention",$now->format("Y"))
                            ->whereMonth("date_attention",$now->format("m"))
                            ->count();
        // MES ANTERIOR - APPOINTMENTS-ATTENTION
        $before = now()->subMonth();
        $num_appointments_attetion_before = DB::table("appointments")->where("deleted_at",NULL)
                            ->where("doctor_id",$doctor_id)
                            ->whereYear("date_attention",$before->format("Y"))
                            ->whereMonth("date_attention",$before->format("m"))
                            ->count();

        // VS % - APPOINTMENTS-ATTENTION
        $porcentajeDA = 0;
        if($num_appointments_attetion_before > 0){
            $porcentajeDA = (($num_appointments_attetion_current - $num_appointments_attetion_before) / $num_appointments_attetion_before)*100;
        }


        // MES ACTUAL - APPOINTMENTS-TOTAL / PAGO TOTAL $
        $now = now();
        $num_appointments_total_pay_current = DB::table("appointments")->where("deleted_at",NULL)
                            ->where("doctor_id",$doctor_id)
                            ->whereYear("date_appointment",$now->format("Y"))
                            ->whereMonth("date_appointment",$now->format("m"))
                            ->where("status_pay",1)
                            ->sum("appointments.amount");
        // MES ANTERIOR - APPOINTMENTS-TOTAL / PAGO TOTAL $
        $before = now()->subMonth();
        $num_appointments_total_pay_before = DB::table("appointments")->where("deleted_at",NULL)
                            ->where("doctor_id",$doctor_id)
                            ->whereYear("date_appointment",$before->format("Y"))
                            ->whereMonth("date_appointment",$before->format("m"))
                            ->where("status_pay",1)
                            ->sum("appointments.amount");

        // VS % - APPOINTMENTS-TOTAL $
        $porcentajeDT = 0;
        if($num_appointments_total_pay_before > 0){
            $porcentajeDT = (($num_appointments_total_pay_current - $num_appointments_total_pay_before) / $num_appointments_total_pay_before)*100;
        }

        // MES ACTUAL - APPOINTMENTS-TOTAL / PAGO PENDIENTE $
        $now = now();
        $num_appointments_total_pending_current = DB::table("appointments")->where("deleted_at",NULL)
                            ->where("doctor_id",$doctor_id)
                            ->whereYear("date_appointment",$now->format("Y"))
                            ->whereMonth("date_appointment",$now->format("m"))
                            ->where("status_pay",2)
                            ->sum("appointments.amount");
        // MES ANTERIOR - APPOINTMENTS-TOTAL / PAGO PENDIENTE $
        $before = now()->subMonth();
        $num_appointments_total_pending_before = DB::table("appointments")->where("deleted_at",NULL)
                            ->where("doctor_id",$doctor_id)
                            ->whereYear("date_appointment",$before->format("Y"))
                            ->whereMonth("date_appointment",$before->format("m"))
                            ->where("status_pay",2)
                            ->sum("appointments.amount");

        // VS % - APPOINTMENTS-TOTAL $
        $porcentajeDTP = 0;
        if($num_appointments_total_pending_before > 0){
            $porcentajeDTP = (($num_appointments_total_pending_current - $num_appointments_total_pending_before) / $num_appointments_total_pending_before)*100;
        }

        $apointments = Appointment::whereYear("date_appointment",$now->format("Y"))
                                ->where("doctor_id",$doctor_id)
                                ->whereMonth("date_appointment",$now->format("m"))
                                ->where("status",1)
                                ->orderBy("id","desc")
                                ->take(5)
                                ->get();*/
        /*return response()->json([
            /*"apointments" => AppointmentCollection::make($apointments),
            "num_appointments_current" => $num_appointments_current,
            "num_appointments_before" => $num_appointments_before,
            "porcentaje_d" => round($porcentajeD,2),
            // 
            "num_appointments_attetion_current" => $num_appointments_attetion_current,
            "num_appointments_attetion_before" => $num_appointments_attetion_before,
            "porcentaje_da" => round($porcentajeDA,2),
            // 
            "num_appointments_total_pay_current" => $num_appointments_total_pay_current,
            "num_appointments_total_pay_before" => $num_appointments_total_pay_before,
            "porcentaje_dt" => round($porcentajeDT,2),
            // 
            "num_appointments_total_pending_current" => $num_appointments_total_pending_current,
            "num_appointments_total_pending_before" => $num_appointments_total_pending_before,
            "porcentaje_dtp" => round($porcentajeDTP,2),
            //return the total appointments for the current year 262025
            "totalAppointmentsCurrentYear" => $totalAppointmentsCurrentYear,
            "appointments_by_month" => $totalAppointmentsByMonth,
            'message' => 'Bienvenido al dashboard del doctor psicología',
            'user_id' => $user->id,
            'appointments_stats' => $appointmentsStats,
        ]);
    }*/

    // DASHBOARD OF DOCTOR
    public function dashboard_doctor(Request $request)
    {
        $user = auth('api')->user();
        if (!$user) return response()->json(["message" => "NO AUTENTICADO"], 401);

        if ((int)$user->specialitie_id !== 1) {
            return response()->json(['message' => 'No autorizado'], 403);
        }

        $doctor = DB::table('users')->where('id', $user->id)->first();
        if (!$doctor) return response()->json(['message' => 'No se encontró el perfil del doctor'], 404);

        $year  = (int)($request->input('year')  ?? now()->year);
        $month = (int)($request->input('month') ?? now()->month);

        // Serie canceladas vs atendidas por mes
        $appointmentsStats = DB::table('appointments as a')
            ->selectRaw("
                MONTH(a.date_appointment)  AS mes_num,
                DATE_FORMAT(a.date_appointment, '%M') AS mes_nombre,
                SUM(CASE WHEN a.status = 0 THEN 1 ELSE 0 END) AS citas_canceladas,
                SUM(CASE WHEN a.status = 2 THEN 1 ELSE 0 END) AS citas_atendidas
            ")
            ->where('a.doctor_id', $doctor->id)
            ->whereYear('a.date_appointment', $year)
            ->groupByRaw('mes_num, mes_nombre')
            ->orderBy('mes_num')
            ->get();

        // --- Citas atendidas por escuela (degree_program) en el MES actual ---
        // Subconsulta: cuenta citas atendidas por programa del doctor en mes/año
        $sub = DB::table('appointments as a')
            ->join('subjects_users as su', function ($join) {
                $join->on('su.group_id', '=', 'a.group_subjects_id')
                    ->on('su.user_id',  '=', 'a.patient_id');
            })
            ->join('subjects as s', 's.id', '=', 'su.subject_id')
            ->where('a.status', 2) // atendida
            ->where('a.doctor_id', $doctor->id)
            ->whereNull('a.deleted_at')
            ->whereMonth('a.date_appointment', $month)
            ->whereYear('a.date_appointment',  $year)
            ->selectRaw('s.degree_programs_id AS dp_id, COUNT(DISTINCT a.id) AS total_citas_atendidas')
            ->groupBy('s.degree_programs_id');

        $appointmentsBySchool = DB::table('degree_programs as dp')
            ->join('faculties as f', 'f.id', '=', 'dp.faculty_id')
            ->leftJoinSub($sub, 't', function ($join) {
                $join->on('t.dp_id', '=', 'dp.id');
            })
            ->select(
                'dp.id',
                'dp.name as escuela',
                DB::raw('COALESCE(t.total_citas_atendidas, 0) as total_citas_atendidas')
            )
            ->orderByDesc('total_citas_atendidas')
            ->orderBy('dp.name')
            ->get();
        
        /*CITAS POR MODALIDAD */
        $start = \Carbon\Carbon::create($year, $month, 1)->startOfDay();
        $end   = (clone $start)->addMonth();
        
        $appointmentsByModality = DB::table('modality as m')
        ->leftJoin('appointments as a', 'a.modality_id', '=', 'm.id')
        ->selectRaw('
            m.type AS modalidad,
            SUM(
                CASE WHEN a.status = 2
                    AND a.doctor_id = ?
                    AND COALESCE(a.date_attention, a.date_appointment) >= ?
                    AND COALESCE(a.date_attention, a.date_appointment) <  ?
                THEN 1 ELSE 0 END
            ) AS total_citas,
            COUNT(DISTINCT
                IF(
                    a.status = 2
                    AND a.doctor_id = ?
                    AND COALESCE(a.date_attention, a.date_appointment) >= ?
                    AND COALESCE(a.date_attention, a.date_appointment) <  ?,
                    a.patient_id,
                    NULL
                )
            ) AS pacientes_unicos
        ', [
            $doctor->id, $start, $end,
            $doctor->id, $start, $end,
        ])
        ->groupBy('m.type')
        ->orderBy('modalidad')
        ->get();

        /* --- Citas atendidas por GÉNERO (mes actual) --- */
        $genderRows = DB::table('appointments as a')
            ->join('users as p', 'p.id', '=', 'a.patient_id')
            ->where('a.status', 2) // atendidas
            ->whereNull('a.deleted_at')
            ->where('a.doctor_id', $doctor->id)
            ->whereBetween(DB::raw('COALESCE(a.date_attention, a.date_appointment)'), [$start, $end])
            ->selectRaw("
                CASE p.gender
                    WHEN 1 THEN 'Masculino'
                    WHEN 2 THEN 'Femenino'
                    ELSE 'No especificado'
                END AS genero,
                COUNT(*)                           AS total_citas,
                COUNT(DISTINCT a.patient_id)       AS pacientes_unicos
            ")
            ->groupBy('p.gender')
            ->orderBy('genero')
            ->get();

        // Para tu gráfica actual (usa pacientes únicos)
        $male   = (int) optional($genderRows->firstWhere('genero', 'Masculino'))->pacientes_unicos ?? 0;
        $female = (int) optional($genderRows->firstWhere('genero', 'Femenino'))->pacientes_unicos ?? 0;

        $genderStats = [
            'male'   => $male,
            'female' => $female,
        ];

        // Frecuencia por mes (año actual/seleccionado) para este doctor
        $appointmentsFrequencyYear = DB::select("
            WITH RECURSIVE meses AS (
                SELECT MAKEDATE(?, 1) AS primer_dia            -- 1 de enero del año
                UNION ALL
                SELECT DATE_ADD(primer_dia, INTERVAL 1 MONTH)
                FROM meses
                WHERE primer_dia < DATE_ADD(MAKEDATE(?, 1), INTERVAL 1 YEAR)
            )
            SELECT
                MONTH(m.primer_dia)                       AS mes_num,
                DATE_FORMAT(m.primer_dia, '%b')           AS mes_abrev,
                COUNT(a.id)                                AS total_citas,
                SUM(a.status = 2)                          AS citas_atendidas,
                SUM(a.status = 1)                          AS citas_pendientes
            FROM meses m
            LEFT JOIN appointments a
                ON a.deleted_at IS NULL
            AND a.doctor_id = ?
            AND COALESCE(a.date_attention, a.date_appointment) >= m.primer_dia
            AND COALESCE(a.date_attention, a.date_appointment) <  DATE_ADD(m.primer_dia, INTERVAL 1 MONTH)
            GROUP BY mes_num, mes_abrev
            ORDER BY mes_num
        ", [$year, $year, $doctor->id]);

        return response()->json([
            'message'                     => 'Bienvenido al dashboard del doctor psicología',
            'user_id'                     => $user->id,
            'doctor_id'                   => $doctor->id,
            'year'                        => $year,
            'month'                       => $month,
            'appointments_stats'          => $appointmentsStats,
            //'appointments_by_school_month'=> $appointmentsBySchool, 
            'appointments_by_modality_month'=> $appointmentsByModality,
            'gender_stats'                  => $genderStats,       //male, female} (pacientes únicos)
            'gender_stats_detail'           => $genderRows,  
            'appointments_frequency_year'     => $appointmentsFrequencyYear,
        ]);
    }


    public function dashboard_doctor_year(Request $request) {

        if(!auth('api')->user()->can('doctor_dashboard')){
            return response()->json(["message" => "EL USUARIO NO ESTA AUTORIZADO"],403);
        }
        $year = $request->year;
        $doctor_id = $request->doctor_id;

        $query_patient_by_genders = DB::table("appointments")->where("appointments.deleted_at",NULL)
                        ->whereYear("appointments.date_appointment",$year)
                        ->where("appointments.doctor_id",$doctor_id)
                        ->join("patients","appointments.patient_id", "=", "patients.id")
                        ->select(
                            DB::raw("YEAR(appointments.date_appointment) as year"),
                            DB::raw("SUM(CASE WHEN patients.gender = 1 THEN 1 ELSE 0 END) as hombre"),
                            DB::raw("SUM(CASE WHEN patients.gender = 2 THEN 1 ELSE 0 END) as mujer")
                        )->groupBy("year")
                        ->orderBy("year")
                        ->get();

        $query_income_year = DB::table("appointments")->where("appointments.deleted_at",NULL)
                        ->whereYear("appointments.date_appointment",$year)
                        ->where("appointments.doctor_id",$doctor_id)
                        // ->where("appointments.status_pay",2)
                        ->select(
                            DB::raw("YEAR(appointments.date_appointment) as year"),
                            DB::raw("MONTH(appointments.date_appointment) as month"),
                            DB::raw("SUM(appointments.amount) as income")
                        )->groupBy("year",'month')
                        ->orderBy("year")
                        ->orderBy("month")
                        ->get();


        $query_n_appointment_year = DB::table("appointments")->where("appointments.deleted_at",NULL)
                                    ->whereYear("appointments.date_appointment",$year)
                                    ->where("appointments.doctor_id",$doctor_id)
                                    ->select(
                                        DB::raw("YEAR(appointments.date_appointment) as year"),
                                        DB::raw("MONTH(appointments.date_appointment) as month"),
                                        DB::raw("COUNT(*) as count_appointments")
                                    )->groupBy("year",'month')
                                    ->orderBy("year")
                                    ->orderBy("month")
                                    ->get();

        $query_n_appointment_year_before = DB::table("appointments")->where("appointments.deleted_at",NULL)
                                    ->whereYear("appointments.date_appointment",$year - 1)
                                    ->where("appointments.doctor_id",$doctor_id)
                                    ->select(
                                        DB::raw("YEAR(appointments.date_appointment) as year"),
                                        DB::raw("MONTH(appointments.date_appointment) as month"),
                                        DB::raw("COUNT(*) as count_appointments")
                                    )->groupBy("year",'month')
                                    ->orderBy("year")
                                    ->orderBy("month")
                                    ->get();
         
        $join_n_appointments_years = collect([]);
        $months_name = array("Enero","Febrero","Marzo","Abril","Mayo","Junio","Julio","Agosto","Septiembre","Octubre","Noviembre","Diciembre");

        foreach ($query_n_appointment_year->merge($query_n_appointment_year_before)->groupBy("month") as $key => $month_year) {
            // dd($month_year);
            $join_n_appointments_years->push([
                "month" => $key,
                "month_name" => $months_name[$key - 1],
                "details" => $month_year
            ]);
        }

        return response()->json([
            "months_name" => $months_name,
            "join_n_appointments_years" => $join_n_appointments_years,
            "query_n_appointment_year_before" => $query_n_appointment_year_before,
            "query_n_appointment_year" => $query_n_appointment_year,
            "query_income_year" => $query_income_year,
            "query_patient_by_genders" => $query_patient_by_genders,
        ]);

    }

    /*FUNCIONES PARA EL ESTUDIANTE*/
    public function dashboard_paciente(Request $request)
    {
        $user = auth('api')->user(); // usuario logueado

        if (!$user) {
            return response()->json(["message" => "NO AUTENTICADO"], 401);
        }

        date_default_timezone_set('America/El_Salvador');

        $now = now();

        // Citas del usuario logueado, por mes, año actual, estado pendiente vs atendidas
        $appointmentsStats = DB::table('appointments')
            ->selectRaw('
                MONTH(date_appointment) AS mes,
                MONTHNAME(date_appointment) AS mes_nombre,
                SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) AS citas_pendientes,
                SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) AS citas_atendidas
            ')
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->whereYear('date_appointment', $now->year)
            ->groupByRaw('MONTH(date_appointment), MONTHNAME(date_appointment)')
            ->orderByRaw('mes')
            ->get();

        return response()->json([
            'appointments_stats' => $appointmentsStats,
            'year' => $now->year,
            'user_id' => $user->id,
        ]);
    }
    // Aquí podrías agregar más estadísticas específicas del paciente si es necesario

     /*FUNCIONES PARA EL ESTUDIANTE*/
    public function dashboard_funcionario(Request $request)
    {
        $user = auth('api')->user(); // usuario logueado

        if (!$user) {
            return response()->json(["message" => "NO AUTENTICADO"], 401);
        }

        date_default_timezone_set('America/El_Salvador');

        $now = now();

        // Citas del usuario logueado, por mes, año actual, estado pendiente vs atendidas
        $appointmentsStats = DB::table('appointments')
            ->selectRaw('
                MONTH(date_appointment) AS mes,
                MONTHNAME(date_appointment) AS mes_nombre,
                SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) AS citas_pendientes,
                SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) AS citas_atendidas
            ')
            ->where('user_id', $user->id)
            ->whereNull('deleted_at')
            ->whereYear('date_appointment', $now->year)
            ->groupByRaw('MONTH(date_appointment), MONTHNAME(date_appointment)')
            ->orderByRaw('mes')
            ->get();

        return response()->json([
            'appointments_stats' => $appointmentsStats,
            'year' => $now->year,
            'user_id' => $user->id,
        ]);
    }
    // Aquí podrías agregar más estadísticas específicas del paciente si es necesario
}
