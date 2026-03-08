<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Admin\Rol\RolesController;
use App\Http\Controllers\Patient\PatientController;
use App\Http\Controllers\Admin\Staff\StaffsController;
use App\Http\Controllers\Admin\Doctor\DoctorsController;
use App\Http\Controllers\Dashboard\DashboardKpiController;
use App\Http\Controllers\Admin\Doctor\SpecialityController;
use App\Http\Controllers\Appointment\AppointmentController;
use App\Http\Controllers\Appointment\AppointmentAttentioncontroller;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\Admin\Doctor\AcademicCycleController;
use App\Http\Controllers\Admin\Analytics\Reportes\UsuariosRegistradosController;
use App\Http\Controllers\Admin\Analytics\Audit\AuditLogController;
use App\Http\Controllers\Admin\Analytics\Reportes\AppointmentsReportsController;


/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::group([
    'prefix' => 'auth',
], function ($router) {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::post('/refresh', [AuthController::class, 'refresh'])->name('refresh');
    Route::post('/me', [AuthController::class, 'me'])->name('me');
    Route::post('/list', [AuthController::class, 'list']);
    Route::post('/reg', [AuthController::class, 'reg']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtp'])->name('verify-otp');
    Route::post('/resend-otp', [AuthController::class, 'resendOtp'])->name('resend-otp');
});

Route::group([
    'middleware' => ['auth:api'],
], function ($router) {
    Route::post("roles/assign-missing", [RolesController::class, "assignMissingRoles"]);
    Route::resource("roles", RolesController::class);

    Route::get("staffs/config", [StaffsController::class, "config"]);
    Route::post("staffs/{id}", [StaffsController::class, "update"]);
    Route::resource("staffs", StaffsController::class);
    //
    Route::resource("specialities", SpecialityController::class);
    //
    Route::get("doctors/profile/{id}", [DoctorsController::class, "profile"]);
    Route::get("doctors/config", [DoctorsController::class, "config"]);
    Route::post("doctors/{id}", [DoctorsController::class, "update"]);
    Route::post("doctors/attention-hours/{id}", [DoctorsController::class, "updateAttentionHours"]);
    Route::resource("doctors", DoctorsController::class);
    //
    Route::get("doctors/rooms/view", [DoctorsController::class, "viewRooms"]);
    Route::get("doctors/rooms/view-all", [DoctorsController::class, "viewAllRooms"]);
    Route::post("doctors/rooms/store", [DoctorsController::class, "storeRoom"]);
    Route::post("doctors/rooms/{id}/activate", [DoctorsController::class, "activateRoom"]);
    Route::post("doctors/rooms/{id}/deactivate", [DoctorsController::class, "deactivateRoom"]);
    Route::put("doctors/rooms/{id}", [DoctorsController::class, "updateRoom"]);
    Route::get('doctors/rooms/{id}', [DoctorsController::class, 'viewRoomById']);

    //
    Route::get("patients/profile/{id}", [PatientController::class, "profile"]);
    Route::post("patients/{id}", [PatientController::class, ""]);
    Route::resource("patients", PatientController::class);
    //

    Route::get("appointmet/config", [AppointmentController::class, "config"]);
    Route::get("appointmet/patient", [AppointmentController::class, "query_patient"]);
    Route::post("appointmet/filter", [AppointmentController::class, "filter"]);
    Route::post("appointmet/calendar", [AppointmentController::class, "calendar"]);
    Route::resource("appointmet", AppointmentController::class)->middleware(\App\Http\Middleware\AuditLogMiddleware::class);
    Route::resource("appointmet", AppointmentController::class);
    Route::post('appointmet/filter-day', [AppointmentController::class, 'filterDay']);
    Route::get("appointmet/patient/{patient_id}", [AppointmentController::class, "viewAppointmentByPatientId"]);

    Route::get('subjects/degree-program/{degree_program_id}', [AppointmentController::class, 'viewSubjectsByDegreeProgram']);
    Route::get('subjects/{patient_id}', [AppointmentController::class, 'viewSubjects']);

    Route::post("students/subjects", [AppointmentController::class, "storeSubjects"]);

    Route::resource("appointmet-attention", AppointmentAttentioncontroller::class);
    Route::get('appointment-attention/patient-history/{patient_id}', [AppointmentAttentioncontroller::class, 'getPatientHistory']);
    //
    Route::get("faculties", [AppointmentController::class, "viewFaculties"]);
    Route::get("degreePrograms", [AppointmentController::class, "viewDegreePrograms"]);

    Route::post("dashboard/admin", [DashboardKpiController::class, "dashboard_admin"]);
    Route::post("dashboard/admin-year", [DashboardKpiController::class, "dashboard_admin_year"]);

    Route::post("dashboard/doctor", [DashboardKpiController::class, "dashboard_doctor"]);
    Route::get("dashboard/config", [DashboardKpiController::class, "config"]);
    Route::post("dashboard/doctor-year", [DashboardKpiController::class, "dashboard_doctor_year"]);

    // Reports - Appointments
    Route::get('analytics/reports/appointments', [AppointmentsReportsController::class, 'index']);
    Route::get('analytics/reports/appointments/summary', [AppointmentsReportsController::class, 'summary']);
    Route::get('analytics/reports/appointments/confirmed-vs-cancelled', [AppointmentsReportsController::class, 'confirmedVsCancelled']);
    Route::get('analytics/reports/appointments/productivity/by-doctor', [AppointmentsReportsController::class, 'productivityByDoctor']);
    Route::get('analytics/reports/appointments/by-modality', [AppointmentsReportsController::class, 'byModality']);
    Route::get('analytics/reports/appointments/by-hour', [AppointmentsReportsController::class, 'byHour']);


    //Route::get("dashboard/doctor",[DashboardKpiController::class,"dashboard_doctor"]);
    //Route::post('dashboard/doctor', [DashboardController::class, 'dashboard_doctor']);
    Route::match(['get', 'post'], 'dashboard/doctor', [DashboardKpiController::class, 'dashboard_doctor']);
    Route::get("dashboard/config", [DashboardKpiController::class, "config"]);
    Route::post("dashboard/doctor-year", [DashboardKpiController::class, "dashboard_doctor_year"]);

    // NUEVA RUTA PARA PACIENTE - ESTUDIANTE
    Route::get("dashboard/paciente", [DashboardKpiController::class, "dashboard_paciente"]);

    //notificaciones
    Route::get('/notificaciones', function () {
        return response()->json(auth()->user()->notifications);
    });

    Route::get('/notificaciones/no-leidas', function () {
        return response()->json(auth()->user()->unreadNotifications);
    });

    Route::put("notification/{notification_id}", [AppointmentController::class, "editNotificaction"]);

    Route::post("students/upload-enrollment-receipt", [AppointmentController::class, "uploadEnrollmentReceipt"]);

    // NUEVA RUTA PARA FUNCIONARIO - ADMINISTRATIVO citas y atenciones
    Route::get("dashboard/funcionario", [DashboardKpiController::class, "dashboard_funcionario"]);

    //RUTA PARA REPORTE DE CICLOS
    Route::get('/export-excel', [ReporteController::class, 'exportar']);

    // Ciclos académicos
    Route::get('academic-cycles/active', [AcademicCycleController::class, 'getActiveCycle']); // Obtener ciclo activo
    Route::post('academic-cycles', [AcademicCycleController::class, 'store']);                // Crear ciclo
    Route::get('academic-cycles', [AcademicCycleController::class, 'index']);                 // Listar ciclos
    Route::put('academic-cycles/{id}', [AcademicCycleController::class, 'update']); // Actualizar ciclo
    Route::delete('academic-cycles/{id}', [AcademicCycleController::class, 'destroy']); // Eliminar ciclo
});
// Ruta de usuarios registrados (ahora protegida)

// Auditoría (solo lectura de logs) - protegida con auth:api
Route::group([
    'middleware' => ['auth:api'],
], function () {
    Route::get('analytics/audit', [AuditLogController::class, 'index']);
    Route::get('analytics/audit/export/csv', [AuditLogController::class, 'exportCsv']);
    Route::get('analytics/audit/export/xls', [AuditLogController::class, 'exportXls']);
    Route::get('analytics/audit/export/xlsx', [AuditLogController::class, 'exportXlsx']);
    // Users management (inactivate/restore)
    Route::delete('users/{id}', [UsuariosRegistradosController::class, 'inactivate']);
    Route::patch('users/{id}/restore', [UsuariosRegistradosController::class, 'restore']);
    // Usuarios registrados (listado) — accesible solo para Super-Admin
    Route::get('usuarios-registrados', [UsuariosRegistradosController::class, 'index'])->middleware('role:Super-Admin');
    Route::get('usuarios-registrados/export/csv', [UsuariosRegistradosController::class, 'exportCsv'])->middleware('role:Super-Admin');
    Route::get('usuarios-registrados/export/xlsx', [UsuariosRegistradosController::class, 'exportXlsx'])->middleware('role:Super-Admin');
    Route::get('appointment/productivity/export-xlsx', [AppointmentsReportsController::class, 'exportProductivityXlsx'])->middleware('role:Super-Admin');
    Route::get('appointment/exportSpecialityXlsx', [AppointmentsReportsController::class, 'exportSpecialityXlsx'])->middleware('role:Super-Admin');
    Route::get('appointment/exportFranjaXlsx', [AppointmentsReportsController::class, 'exportFranjaXlsx'])->middleware('role:Super-Admin');
    Route::get('appointment/modality', [AppointmentsReportsController::class, 'exportModalityXlsx'])->middleware('role:Super-Admin');
    Route::get('appointment/confirmed-cancelled/export-xlsx', [AppointmentsReportsController::class, 'exportConfirmedVsCancelledXlsx'])->middleware('role:Super-Admin');
});

use App\Http\Controllers\EmotionalCheckinController;
use App\Http\Controllers\Admin\EmotionalCheckinAdminController;

// Rutas para usuarios autenticados (cualquier rol)
Route::middleware(['auth:api'])->group(function () {
    // Emotional Check-ins
    Route::post('/emotional-checkins', [EmotionalCheckinController::class, 'store']);
    Route::get('/emotional-checkins/my-history', [EmotionalCheckinController::class, 'myHistory']);
    Route::get('/emotional-checkins/{id}', [EmotionalCheckinController::class, 'show']);
});

// Rutas administrativas (Psicologas y Super-Admin)
Route::middleware(['auth:api', 'role:Super-Admin|Psicologa'])->group(function () {
    Route::get('/admin/emotional-checkins', [EmotionalCheckinAdminController::class, 'index']);
    Route::get('/admin/emotional-checkins/dashboard', [EmotionalCheckinAdminController::class, 'dashboardStats']);
    Route::get('/admin/emotional-checkins/{id}', [EmotionalCheckinAdminController::class, 'show']);
    Route::post('/admin/emotional-checkins/{id}/reanalyze', [EmotionalCheckinAdminController::class, 'reanalyze']);
});