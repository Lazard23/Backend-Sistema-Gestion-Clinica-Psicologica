<?php

namespace App\Http\Controllers\Appointment;

use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\Patient\Patient;
use App\Models\Doctor\Specialitie;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\Patient\PatientPerson;
use App\Models\Appointment\Appointment;
use App\Models\Appointment\Faculty;
use App\Models\Appointment\DegreeProgram;
use App\Models\Patient\Subject;
use App\Models\Patient\SubjectUser;
use App\Models\User;
use \App\Models\Doctor\Room;
use App\Notifications\AppointmentInternNotification;
use App\Models\AcademicCycle;

use App\Models\Doctor\DoctorScheduleDay;
use App\Models\Doctor\DoctorScheduleJoinHour;
use App\Http\Resources\Appointment\AppointmentResource;
use App\Http\Resources\Appointment\AppointmentCollection;
use App\Http\Resources\User\UserResource;

use function PHPSTORM_META\map;

use Smalot\PdfParser\Parser; // Importa la clase Parser

use Illuminate\Support\Facades\Log; // Added for logging

class AppointmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny',Appointment::class);
        $specialitie_id = $request->specialitie_id;
        $name_doctor = $request->searchDoctor;
        $name_patient = $request->searchPatient;

        $date = $request->date;
        $user = auth("api")->user();

        $appointments = Appointment::with(['patient', 'doctor'])
            ->filterAdvance($specialitie_id, $name_doctor, $name_patient, $date, $user)
            ->orderBy("id", "desc")
            ->paginate(20);

        return response()->json([
            "total" => $appointments->total(),
            "appointments" => AppointmentCollection::make($appointments),
        ]);
    }

    public function config(){
        $hours = [
            [
                "id" => "8",
                "name" => "8:00 AM",
            ],
            [
                "id" => "9",
                "name" => "9:00 AM",
            ],
            [
                "id" => "10",
                "name" => "10:00 AM",
            ],
            [
                "id" => "11",
                "name" => "11:00 AM",
            ],
            [
                "id" => "12",
                "name" => "12:00PM",
            ],
            [
                "id" => "13",
                "name" => "01:00 PM",
            ],
            [
                "id" => "14",
                "name" => "02:00 PM",
            ],
            [
                "id" => "15",
                "name" => "03:00 PM",
            ],
            [
                "id" => "16",
                "name" => "04:00 PM",
            ],
            [
                "id" => "17",
                "name" => "05:00 PM",
            ],
        ];
        $specialities = Specialitie::where("state",1)->get();
        return response()->json([
            "specialities" => $specialities,
            "hours" => $hours,
        ]);
    }

    public function filter(Request $request) {
        $this->authorize('filter',Appointment::class);
        $date_appointment = $request->date_appointment;
        $hour = ltrim($request->hour, '0'); //sin 0 iniciales

        $specialitie_id = $request->specialitie_id;

        date_default_timezone_set('America/El_Salvador');
        Carbon::setLocale('es');
        DB::statement("SET lc_time_names = 'es_ES'");

        $name_day = Carbon::parse($date_appointment)->dayName;
        // CONSULTA PARA SABER QUE DOCTOR CUMPLE CON LA DISPONIBILIDAD DE ATENCIÓN TENIENDO EN
        //CUENTA EL DIA , HORA Y ESPECIALIDAD
        $doctor_query = DoctorScheduleDay::where("day","like","%".$name_day."%")
                                          ->whereHas("doctor",function($q) use($specialitie_id){
                                            $q->where("specialitie_id",$specialitie_id);
                                          })->whereHas("schedules_hours",function($q) use($hour) {
                                            $q->whereHas("doctor_schedule_hour",function($qs) use($hour) {
                                                $qs->where("hour",$hour);
                                            });
                                          })->get();
        $doctors = collect([]);
        // ITERAMOS ENTRE LOS DOCTORES QUE RESULTARON DE LA CONSULTA
        foreach ($doctor_query as $doctor_q) {
            // REVISAMOS SU DISPONIBILIDAD PARA ARROJAR LOS SEGMENTOS DE LA
            // HORA , INTERVALO DE 15 MINUTOS
            $segments = DoctorScheduleJoinHour::where("doctor_schedule_day_id",$doctor_q->id)
                                                ->whereHas("doctor_schedule_hour",function($q) use($hour) {
                                                    $q->where("hour",$hour);
                                                })->get();
            //Sala
            $room = Room::where('user_id', $doctor_q->doctor->id)->first();

            // ARMAMOS UNA LISTA DE DOCTORES CON LOS SEGMENTOS DE SU HORA (MARCAMOS CUALES SE ENCUENTRAN OCUPADOS)
            $doctors->push([
                // DATOS DEL DOCTOR
                "doctor" => [
                    "id" => $doctor_q->doctor->id,
                    "full_name" => $doctor_q->doctor->name .' '.$doctor_q->doctor->surname,
                    "specialitie" => [
                        "id" => $doctor_q->doctor->specialitie->id,
                        "name" => $doctor_q->doctor->specialitie->name,
                    ],
                    "room" => [
                        "id" => $room ? $room->id : null,
                        "name" => $room ? $room->name : 'No disponible',
                        "link" => $room ? $room->link : null,
                    ],
                ],
                // DATOS DEL SEGMENTO EN UN FORMATO PARA EL FRONTEND
                "segments" => $segments->map(function($segment) use($date_appointment){
                    // ACA PODEMOS AVERIGUAR SI EL SEGMENTO YA SE ENCUENTRA OCUPADO POR OTRA CITA MEDICA
                    // where("doctor_schedule_join_hour_id",$segment->id)
                    // whereHas("doctor_schedule_join_hour",function($q) use($segment){
                    //     $q->where("doctor_schedule_hour_id",$segment->doctor_schedule_hour->id);
                    //   })
                    $appointment = Appointment::where("doctor_schedule_join_hour_id", $segment->id)
                        ->whereDate("date_appointment", Carbon::parse($date_appointment)->format("Y-m-d"))
                        ->first();
                    return [
                        "id" => $segment->id,
                        "doctor_schedule_day_id" => $segment->doctor_schedule_day_id,
                        "doctor_schedule_hour_id" => $segment->doctor_schedule_hour_id,
                        "is_appointment" => $appointment ? true : false,
                        "format_segment" => [
                            "id" => $segment->doctor_schedule_hour->id,
                            "hour_start" => $segment->doctor_schedule_hour->hour_start,
                            "hour_end" => $segment->doctor_schedule_hour->hour_end,
                            "format_hour_start" => Carbon::parse(date("Y-m-d").' '.$segment->doctor_schedule_hour->hour_start)->format("h:i A"),
                            "format_hour_end" => Carbon::parse(date("Y-m-d").' '.$segment->doctor_schedule_hour->hour_end)->format("h:i A"),
                            "hour" => $segment->doctor_schedule_hour->hour,
                        ]
                    ];
                })
            ]);
        }
        // dd($doctors);

        return response()->json([
            "doctors" => $doctors,
        ]);
    }

    public function calendar(Request $request) {

        $specialitie_id = $request->specialitie_id;
        $search_doctor = $request->search_doctor;
        $search_patient = $request->search_patient;
        $user = auth("api")->user();
        $role = strtoupper(optional($user->roles->first())->name ?? '');

        $appointments = Appointment::filterAdvancePay($specialitie_id,$search_doctor,$search_patient,null,null,$user)
                    ->orderBy("id","desc")
                    ->get();

        return response()->json([
            "appointments" => $appointments->map(function($appointment) use($role) {

                $isDoctorOrSuper = str_contains($role, 'DOCTOR') || str_contains($role, 'SUPERADMIN');
                $patientName = $appointment->patient ? ($appointment->patient->name . ' ' . $appointment->patient->surname) : 'Paciente Eliminado/Desconocido';
                $doctorName = $appointment->doctor ? ($appointment->doctor->name . ' ' . $appointment->doctor->surname) : 'Doctor Eliminado/Desconocido';

                $hourStart = $appointment->doctor_schedule_join_hour->doctor_schedule_hour->hour_start ?? '00:00:00';
                $hourEnd = $appointment->doctor_schedule_join_hour->doctor_schedule_hour->hour_end ?? '00:00:00';

                return [
                    "id" => $appointment->id,
                    "title" => ($isDoctorOrSuper ? $patientName : $doctorName),
                    "start" => Carbon::parse($appointment->date_appointment)->format("Y-m-d") . "T" . $hourStart,
                    "end" => Carbon::parse($appointment->date_appointment)->format("Y-m-d") . "T" . $hourEnd,

                    // Campos adicionales para el modal
                    "patient_name" => $patientName,
                    "doctor_name" => $doctorName,
                    "date_appointment" => $appointment->date_appointment,
                    "hour_start" => $hourStart,
                    "hour_end" => $hourEnd,
                    "status" => $appointment->status ?? 'Pendiente',
                    // Usamos optional para el room también, por si no tiene sala asignada
                    "access_link" => optional($appointment->room)->link ?? 'No disponible',
                ];
            })
        ]);
    }

    public function query_patient(Request $request){
        $n_document = $request->get("n_document");

        $patient = Patient::where("n_document",$n_document)->first();
        if(!$patient){
            return response()->json([
                "message" => 403,
            ]);
        }
        return response()->json([
            "message" => 200,
            "name" => $patient->name,
            "surname" => $patient->surname,
            "mobile" => $patient->mobile,
            "n_document" => $patient->n_document,
        ]);
    }
    /**
     * Store a newly created resource in storage.
     */
   public function store(Request $request)
    {
        $this->authorize('create', Appointment::class);

        DB::beginTransaction();

        try {
            $user = User::findOrFail($request->patient_id);
            $isStudent = $user->hasRole('Estudiante');
            $groupId = null;
            
            if ($isStudent && !$user->subjects_updated_for_cycle) {
                return response()->json([
                    'message' => 'No se puede agendar la cita. El estudiante debe actualizar sus materias para el ciclo activo.'
                ], 400);
            }

            if ($isStudent) {
                $subjects = $request->subjects ?? [];
                $lastGroupId = SubjectUser::where('user_id', $user->id)->max('group_id');

                if (($request->subjects_are_different && count($subjects) > 0) || is_null($lastGroupId)) {
                    $groupId = DB::table('group_sequence')->insertGetId([
                        'created_at' => now(),
                        'modality_id' => $request->modality,
                        'academic_cycle' => $request->academic_cycle
                    ]);

                    foreach ($subjects as $subject) {
                        $subjectId = is_array($subject) ? $subject['id'] : $subject;
                        SubjectUser::create([
                            'group_id' => $groupId,
                            'user_id' => $request->patient_id,
                            'subject_id' => $subjectId,
                        ]);
                    }
                } else {
                    $groupId = $lastGroupId;
                }
            }

            $appointment = Appointment::create([
                "doctor_id" => $request->doctor_id,
                "patient_id" => $request->patient_id,
                "date_appointment" => Carbon::parse($request->date_appointment)->format("Y-m-d H:i:s"),
                "specialitie_id" => $request->specialitie_id,
                "doctor_schedule_join_hour_id" => $request->doctor_schedule_join_hour_id,
                "modality_id" => $request->modality_id,
                "user_id" => auth("api")->user()->id,
                "group_subjects_id" => $groupId,
            ]);

            DB::commit();

            try {
                $psicologa = User::find($request->doctor_id);
                if($psicologa) {
                    $psicologa->notify(new AppointmentInternNotification($appointment));
                    $notification = $psicologa->notifications()->latest()->first();
                    event(new \App\Events\AppointmentEvents($notification, $psicologa->id, 'new'));
                }
            } catch (\Exception $e) {
                \Log::error('Error enviando notificación Pusher: ' . $e->getMessage());
            }

            return response()->json([
                "message" => 200,
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            \Log::error('Error creando cita: ' . $e->getMessage());
            return response()->json([
                'message' => 'Error en base de datos: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Guardar materias para un estudiante
     */
    public function storeSubjects(Request $request)
    {
       $subjects = $request->subjects ?? [];

        if ($request->subjects_are_different && count($subjects) > 0) {
            // Crear nuevo grupo de materias
            $groupId = DB::table('group_sequence')->insertGetId([
                'created_at' => now(),
                'modality_id' => $request->modality,
                'academic_cycle' => $request->academic_cycle
            ]);

            foreach ($subjects as $subject) {
                SubjectUser::create([
                    'group_id' => $groupId,
                    'user_id' => $request->patient_id,
                    'subject_id' => $subject['id'],
                ]);
            }

            // Marcar que el estudiante ya actualizó sus materias
            $user = User::find($request->patient_id);
            $user->subjects_updated_for_cycle = true;
            $user->save();

            return response()->json([
                "message" => "Materias registradas correctamente",
                "group_id" => $groupId,
            ], 201);
        }

        return response()->json([
            "message" => "Materias iguales a las anteriores, no se realizaron cambios",
        ], 403);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
       $appointment = Appointment::findOrFail($id);
    //    dd($appointment);
       $this->authorize('view',$appointment);
       return response()->json([
        "appointment" => AppointmentResource::make($appointment)
       ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {

        $appointment = Appointment::findOrFail($id);
        $this->authorize('edit_appointment',$appointment);

        $appointment->update([
            "doctor_id" => $request->doctor_id,
            "date_appointment" => Carbon::parse($request->date_appointment)->format("Y-m-d h:i:s"),
            "specialitie_id" => $request->specialitie_id,
            "doctor_schedule_join_hour_id" => $request->doctor_schedule_join_hour_id,
            "modality_id" => $request->modality_id,
        ]);

        return response()->json([
            "message" => 200,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $appointment = Appointment::findOrFail($id);
        $this->authorize('delete', $appointment);

        // Cambiamos el status (por ejemplo, 3 = Cancelada)
        $appointment->status = 0; // o el valor que quieras para "eliminada/cancelada"
        $appointment->deleted_at = now(); // fecha de "eliminación" manual

        $appointment->save();

        return response()->json([
            "message" => "Cita cancelada correctamente",
            "status" => $appointment->status,
            "deleted_at" => $appointment->deleted_at
        ]);
    }


    public function viewFaculties()
    {
        $this->authorize('create',Appointment::class);

        // Carga la relación con user
        $faculties = Faculty::get();

        return response()->json([
            "faculties" => $faculties,
        ]);
    }

    public function viewDegreePrograms()
    {
        $this->authorize('create',Appointment::class);

        // Carga la relación con user
        $degreePrograms = DegreeProgram::whereHas('faculty', function ($query) {
            $query->where('id', 1); // 1 es ingeniería
        })->get();

        return response()->json([
            "degreePrograms" => $degreePrograms,
        ]);
    }

    public function viewSubjectsByDegreeProgram(string $degree_program_id)
    {
        $this->authorize('create', Appointment::class);

        $subjects = Subject::where('degree_programs_id', $degree_program_id)
            ->get();

        return response()->json([
            "subjects" => $subjects
        ]);
    }

    public function viewSubjects(string $patient_id)
    {
        $this->authorize('create', Appointment::class);

        $user = User::where('id', strtolower(trim($patient_id)))->firstOrFail();

        $subjects = [];
        $isStudent = $user->hasRole('Estudiante');

        if ($isStudent) {
            $lastGroupId = SubjectUser::where('user_id', $user->id)->max('group_id');

            if ($lastGroupId) {
                $subjectUsers = SubjectUser::where('user_id', $user->id)
                    ->where('group_id', $lastGroupId)
                    ->with('subject:id,name,code,degree_programs_id')
                    ->get();

                $modality_id = DB::table('group_sequence')
                    ->where('id', $lastGroupId)
                    ->value('modality_id');

                $academic_cycle = DB::table('group_sequence')
                    ->where('id', $lastGroupId)
                    ->value('academic_cycle');

                $subjects = $subjectUsers->map(function ($su) use ($modality_id, $academic_cycle) {
                    return [
                        'id' => $su->subject->id,
                        'group_id' => $su->group_id,
                        'name' => $su->subject->name,
                        'code' => $su->subject->code,
                        'degree_programs_id' => $su->subject->degree_programs_id,
                        'modality_id' => $modality_id,
                        'academic_cycle' => $academic_cycle,
                    ];
                });
            }

            
            if (!$user->subjects_updated_for_cycle) {
                return response()->json([
                    'is_student' => true,
                    'subjects' => [],
                    'needs_update' => true,
                    'message' => 'Usuario no puede agendar cita. Debe verificarse como estudiante activo.'
                ]);
            }
        }

        return response()->json([
            "is_student" => $isStudent,
            "subjects" => $subjects,
            "user" => UserResource::make($user),
        ]);
    }

    public function filterDay(Request $request) {
    $this->authorize('filter', Appointment::class);
    $date_appointment = $request->date_appointment;
    $specialitie_id = $request->specialitie_id;

    date_default_timezone_set('America/El_Salvador');
    Carbon::setLocale('es');
    DB::statement("SET lc_time_names = 'es_ES'");

    $name_day = Carbon::parse($date_appointment)->dayName;

    // Buscar todos los doctores de la especialidad que tengan horario en ese día
    $doctor_query = DoctorScheduleDay::where("day", "like", "%".$name_day."%")
                                      ->whereHas("doctor", function($q) use($specialitie_id) {
                                        $q->where("specialitie_id", $specialitie_id);
                                      })->get();

    $doctors = collect([]);

    foreach ($doctor_query as $doctor_q) {
        // Obtener todos los segmentos (horas) de ese día para el doctor
        $segments = DoctorScheduleJoinHour::where("doctor_schedule_day_id", $doctor_q->id)->get();

        $room = Room::where('user_id', $doctor_q->doctor->id)->first();

        $doctors->push([
            "doctor" => [
                "id" => $doctor_q->doctor->id,
                "full_name" => $doctor_q->doctor->name .' '.$doctor_q->doctor->surname,
                "specialitie" => [
                    "id" => $doctor_q->doctor->specialitie->id,
                    "name" => $doctor_q->doctor->specialitie->name,
                ],
                "room" => [
                    "id" => $room ? $room->id : null,
                    "name" => $room ? $room->name : 'No disponible',
                    "link" => $room ? $room->link : null,
                ],
            ],
            "segments" => $segments->map(function($segment) use($date_appointment) {
                $appointment = Appointment::where("doctor_schedule_join_hour_id", $segment->id)
                    ->whereDate("date_appointment", Carbon::parse($date_appointment)->format("Y-m-d"))
                    ->first();
                return [
                    "id" => $segment->id,
                    "doctor_schedule_day_id" => $segment->doctor_schedule_day_id,
                    "doctor_schedule_hour_id" => $segment->doctor_schedule_hour_id,
                    "is_appointment" => $appointment ? true : false,
                    "format_segment" => [
                        "id" => $segment->doctor_schedule_hour->id,
                        "hour_start" => $segment->doctor_schedule_hour->hour_start,
                        "hour_end" => $segment->doctor_schedule_hour->hour_end,
                        "format_hour_start" => Carbon::parse(date("Y-m-d").' '.$segment->doctor_schedule_hour->hour_start)->format("h:i A"),
                        "format_hour_end" => Carbon::parse(date("Y-m-d").' '.$segment->doctor_schedule_hour->hour_end)->format("h:i A"),
                        "hour" => $segment->doctor_schedule_hour->hour,
                    ]
                ];
            })
        ]);
    }

    return response()->json([
        "doctors" => $doctors,
    ]);
}

    public function viewAppointmentByPatientId(string $patient_id)
    {
        $this->authorize('medical_record',Appointment::class);

        $appointments = Appointment::filterAdvanceByPatientId($patient_id)->orderBy("id","desc")
                        ->paginate(20);

        return response()->json([
            "total" => $appointments->total(),
            "appointments" => AppointmentCollection::make($appointments),
        ]);
    }

    public function editNotificaction(string $notification_id)
    {
        $this->authorize('edit_appointment', Appointment::class);

        $notification = auth()->user()->notifications()->find($notification_id);
        if ($notification) {
            $notification->markAsRead();

            // Aquí obtenemos el usuario dueño de la notificación
            $userId = $notification->notifiable_id;

            event(new \App\Events\AppointmentEvents($notification, $userId, 'update'));
        }

        return response()->json(['status' => 'ok']);
    }

    public function uploadEnrollmentReceipt(Request $request)
    {
        $request->validate([
            'enrollment_pdf' => 'required|file|mimes:pdf|max:2048',
        ]);

        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($request->file('enrollment_pdf')->path());
            $text = $pdf->getText();

            $date1 = null;
            $date2 = null;

            // Regex para los dos posibles formatos de fecha
            $regex1 = '/(\d{1,2}) de (\d{1,2}) de (\d{4}) - (\d{1,2}:\d{2}:\d{2})/';
            $regex2 = '/(\d{1,2})\/(\d{1,2})\/(\d{4}),\s*(\d{1,2}:\d{2}:\d{2}\s*[AP]M)/';

            \Log::info("Texto extraído: {$text}");

            // Buscar y formatear las fechas
            if (preg_match($regex1, $text, $matches1)) {
                $dateString = "{$matches1[1]}/{$matches1[2]}/{$matches1[3]} {$matches1[4]}";
                $date1 = Carbon::createFromFormat('d/m/Y G:i:s', $dateString);
            }

            if (preg_match($regex2, $text, $matches2)) {
                $dateString = "{$matches2[1]}/{$matches2[2]}/{$matches2[3]} {$matches2[4]}";
                $date2 = Carbon::createFromFormat('m/d/Y g:i:s A', $dateString);
            }

            if (!$date1 && !$date2) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontraron fechas válidas en el comprobante.',
                    'valid' => false
                ]);
            }

            // Buscar el ciclo activo
            $activeCycle = AcademicCycle::where('is_active', true)->first();

            if (!$activeCycle) {
                return response()->json([
                    'success' => false,
                    'message' => 'No hay ciclo académico activo configurado.',
                    'valid' => false
                ]);
            }

            $start = Carbon::parse($activeCycle->start_date)->startOfDay();
            $end = Carbon::parse($activeCycle->end_date)->endOfDay();

            $validInRange = false;

            if ($date1 && $date1->between($start, $end)) {
                $validInRange = true;
            }

            if ($date2 && $date2->between($start, $end)) {
                $validInRange = true;
            }

            // ✅ EXTRAER INFORMACIÓN ADICIONAL DEL PDF
            $extractedData = $this->extractPdfData($text);

            return response()->json([
                'success' => true,
                'data' => [
                    'success' => true,
                    'isDateValid' => $validInRange,
                    'fecha_emision' => $date1 ? $date1->format('Y-m-d H:i:s') : null,
                    'fecha_consulta' => $date2 ? $date2->format('Y-m-d H:i:s') : null,
                    'ciclo_activo' => [
                        'inicio' => $activeCycle->start_date,
                        'fin' => $activeCycle->end_date,
                    ],
                    // ✅ Datos extraídos del PDF
                    'carrera' => $extractedData['career_name'] ?? null,
                    'modalidad' => $extractedData['modality_name'] ?? null,
                    'materias' => $extractedData['subjects'] ?? [],
                ]
            ]);

        } catch (\Exception $e) {
            \Log::error('Error procesando PDF: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al procesar el archivo PDF.',
                'error' => $e->getMessage(),
                'valid' => false
            ], 500);
        }
    }

    /**
     * Extraer datos del PDF de inscripción
     */
    private function extractPdfData($text)
    {
        $data = [
            'career_name' => null,
            'modality_name' => null,
            'subjects' => []
        ];

        $careerKeywords = [
            // Keyword(s)         => Official Name
            'Sistemas Informáticos' => 'Ingeniería de Sistemas Informáticos',
            'Sistemas Inf'          => 'Ingeniería de Sistemas Informáticos',
            'Eléctrica'             => 'Ingeniería Eléctrica',
            'Industrial'            => 'Ingeniería Industrial',
            'Civil'                 => 'Ingeniería Civil',
            'Arquitectura'          => 'Arquitectura',
            'Mecánica'              => 'Ingeniería Mecánica',
            'Computación'           => 'Ingeniería en Computación',
            'Mecatrónica'           => 'Ingeniería Mecatrónica',
        ];

        // Convert PDF text to lowercase once for case-insensitive comparison
        $lowerText = mb_strtolower($text, 'UTF-8');

        // Buscar carrera por keywords
        foreach ($careerKeywords as $keyword => $careerName) {
            // Use mb_stripos for case-insensitive search that handles accents
            if (mb_stripos($lowerText, mb_strtolower($keyword, 'UTF-8')) !== false) {
                $data['career_name'] = $careerName;
                \Log::info('Career Name Found via Keyword:', ['keyword' => $keyword, 'career' => $careerName]);
                break;
            }
        }

        if (is_null($data['career_name'])) {
            \Log::warning('No Career Keyword matched in the PDF text.');
        }

        // Extraer modalidad
        if (preg_match('/(Distancia|Presencial)/i', $text, $modalityMatch)) {
            $data['modality_name'] = trim($modalityMatch[1]);
        } else {
            \Log::warning('Modality Name Regex did NOT match.');
        }

        // Extraer códigos y nombres de materias
        // Patrón: Código de 6 caracteres seguido de número, nombre (sin números), número Uv, y "Teorico"
        // Adjusting regex slightly to better capture multi-line names before the UV number
         preg_match_all('/([A-Z]{3}\d{3})\s+\d+\s+((?:[^\n\d]+\s*)+?)\s+\d+\s+Teorico/i', $text, $subjectMatches, PREG_SET_ORDER);


        if (empty($subjectMatches)) {
             \Log::warning('Subject Regex did NOT find any matches.');
             if (preg_match_all('/^([A-Z]{3}\d{3})/m', $text, $codeOnlyMatches)) {
                 \Log::info('Fallback: Found subject codes only:', ['codes' => $codeOnlyMatches[1]]);
                 foreach(array_unique($codeOnlyMatches[1]) as $code){
                      $data['subjects'][] = ['code' => $code, 'name' => null]; // No name extracted in fallback
                 }
             }

        } else {
             foreach ($subjectMatches as $match) {
                 $code = trim($match[1]);
                 $name = trim(preg_replace('/\s+/', ' ', $match[2]));
                 $name = preg_replace('/\s+\d+\s*$/', '', $name);


                 // Avoid adding duplicates if the regex somehow matches twice
                 $alreadyAdded = false;
                 foreach ($data['subjects'] as $existingSubject) {
                     if ($existingSubject['code'] === $code) {
                         $alreadyAdded = true;
                         break;
                     }
                 }
                 if (!$alreadyAdded) {
                     $data['subjects'][] = [
                         'code' => $code,
                         'name' => $name
                     ];
                 }
             }
        }


        \Log::info('Final Extracted Data:', $data); // Log the final result

        return $data;
    }
}
