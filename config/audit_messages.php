<?php

return [
    // Eventos explícitos
    'events' => [
        'LOGIN' => 'Inició sesión',
        'LOGIN_FAILED' => 'Intento de inicio de sesión fallido',
        'LOGOUT' => 'Cerró sesión',
        'LOGOUT_FAILED' => 'Intento de cierre de sesión fallido',
    ],

    // Mensajes por nombre de ruta + método
    'routes' => [
        // Citas
        'appointmet.index' => [ 'GET' => 'Visualizó la lista de citas' ],
        'appointmet.show' => [ 'GET' => 'Visualizó la cita #{subject_id}' ],
        'appointmet.store' => [ 'POST' => 'Creó una cita' ],
        'appointmet.update' => [ 'PUT' => 'Actualizó la cita #{subject_id}', 'PATCH' => 'Actualizó la cita #{subject_id}' ],
        'appointmet.destroy' => [ 'DELETE' => 'Eliminó la cita #{subject_id}' ],

        // Pacientes
        'patients.index' => [ 'GET' => 'Visualizó la lista de pacientes' ],
        'patients.show' => [ 'GET' => 'Visualizó un paciente' ],
        'patients.store' => [ 'POST' => 'Registró un paciente' ],
        'patients.update' => [ 'PUT' => 'Actualizó un paciente', 'PATCH' => 'Actualizó un paciente' ],
        'patients.destroy' => [ 'DELETE' => 'Eliminó un paciente' ],

        // Doctores
        'doctors.index' => [ 'GET' => 'Visualizó la lista de doctores' ],
        'doctors.show' => [ 'GET' => 'Visualizó un doctor' ],
        'doctors.store' => [ 'POST' => 'Registró un doctor' ],
        'doctors.update' => [ 'PUT' => 'Actualizó un doctor', 'PATCH' => 'Actualizó un doctor' ],
        'doctors.destroy' => [ 'DELETE' => 'Eliminó un doctor' ],

        // Especialidades
        'specialities.index' => [ 'GET' => 'Visualizó la lista de especialidades' ],
        'specialities.store' => [ 'POST' => 'Creó una especialidad' ],
        'specialities.update' => [ 'PUT' => 'Actualizó una especialidad', 'PATCH' => 'Actualizó una especialidad' ],
        'specialities.destroy' => [ 'DELETE' => 'Eliminó una especialidad' ],

        // Staff
        'staffs.index' => [ 'GET' => 'Visualizó el personal' ],
        'staffs.store' => [ 'POST' => 'Registró personal' ],
        'staffs.update' => [ 'PUT' => 'Actualizó personal', 'PATCH' => 'Actualizó personal' ],
        'staffs.destroy' => [ 'DELETE' => 'Eliminó personal' ],

        // Dashboard / Analítica
        'dashboard.admin' => [ 'POST' => 'Consultó indicadores del administrador' ],
        'dashboard.admin-year' => [ 'POST' => 'Consultó indicadores anuales del administrador' ],
        'dashboard.doctor' => [ 'POST' => 'Consultó indicadores del doctor' ],
        'dashboard.doctor-year' => [ 'POST' => 'Consultó indicadores anuales del doctor' ],
    ],

    // Mensajes por path si no hay nombre de ruta
    'paths' => [
        // Citas (prefijo genérico)
        'api/appointmet' => [
            'GET' => 'Listó el conjunto de citas',
            'POST' => 'Creó una cita',
            'PUT' => 'Actualizó la cita #{subject_id}',
            'PATCH' => 'Actualizó la cita #{subject_id}',
            'DELETE' => 'Eliminó la cita #{subject_id}',
        ],
        'api/appointmet/config' => [ 'GET' => 'Consultó configuración de citas' ],
        'api/appointmet/patient' => [ 'GET' => 'Consultó datos de un paciente para cita' ],
        'api/appointmet/filter' => [ 'POST' => 'Filtró disponibilidad de citas' ],
        'api/appointmet/calendar' => [ 'POST' => 'Consultó calendario de citas' ],

        // Pacientes
        'api/patients' => [
            'GET' => 'Listó el conjunto de pacientes',
            'POST' => 'Registró un paciente',
            'PUT' => 'Actualizó el paciente #{subject_id}',
            'PATCH' => 'Actualizó el paciente #{subject_id}',
            'DELETE' => 'Eliminó el paciente #{subject_id}',
        ],

        // Doctores
        'api/doctors' => [
            'GET' => 'Listó el conjunto de doctores',
            'POST' => 'Registró un doctor',
            'PUT' => 'Actualizó el doctor #{subject_id}',
            'PATCH' => 'Actualizó el doctor #{subject_id}',
            'DELETE' => 'Eliminó el doctor #{subject_id}',
        ],
        'api/doctors/rooms' => [
            'GET' => 'Consultó consultorios del doctor',
            'POST' => 'Registró un consultorio',
            'PUT' => 'Actualizó el consultorio #{subject_id}',
            'DELETE' => 'Eliminó el consultorio #{subject_id}',
        ],

        // Especialidades
        'api/specialities' => [
            'GET' => 'Listó el conjunto de especialidades',
            'POST' => 'Registró una especialidad',
            'PUT' => 'Actualizó la especialidad #{subject_id}',
            'PATCH' => 'Actualizó la especialidad #{subject_id}',
            'DELETE' => 'Eliminó la especialidad #{subject_id}',
        ],

        // Analítica y reportes
        'api/analytics/reports/appointments/summary' => [ 'GET' => 'Consultó resumen de citas por fecha y especialidad' ],
        'api/analytics/reports/appointments/confirmed-vs-cancelled' => [ 'GET' => 'Consultó reporte de citas confirmadas vs canceladas' ],
        'api/analytics/reports/appointments/productivity/by-doctor' => [ 'GET' => 'Consultó productividad de citas por doctor' ],
        'api/analytics/reports/appointments/income/by-month' => [ 'GET' => 'Consultó ingresos por citas por mes' ],
        'api/analytics/reports/appointments/by-modality' => [ 'GET' => 'Consultó distribución de citas por modalidad' ],
        'api/analytics/reports/appointments/by-hour' => [ 'GET' => 'Consultó distribución de citas por franja horaria' ],
        'api/analytics/audit' => [ 'GET' => 'Consultó registros de auditoría' ],

        // Usuarios
        'api/usuarios-registrados' => [ 'GET' => 'Consultó lista de usuarios registrados' ],
    ],

    // Fallback por método
    'methods' => [
        'GET' => 'Consultó información',
        'POST' => 'Creó o registró información',
        'PUT' => 'Actualizó información',
        'PATCH' => 'Actualizó información',
        'DELETE' => 'Eliminó información',
    ],
];
