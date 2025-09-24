<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use App\Mail\NotificationAppoint;
use Illuminate\Support\Facades\Mail;
use App\Models\Appointment\Appointment;

class NotificationAppointments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:notification-appointments';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Notificar al paciente 1 hora antes de su cita medica, por medio de correo';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        //
        date_default_timezone_set("America/El_Salvador");
        // Obtenemos la fecha actual (ejemplo: 2025-08-20)
    $today = Carbon::now()->format("Y-m-d");

    // Obtenemos la hora actual en timestamp
    $now_time_number = strtotime(Carbon::now()->format("Y-m-d H:i:s"));

    // Consultamos solo las citas de HOY
    $appointments = Appointment::whereDate("date_appointment", $today)
                                ->where("status",1)
                                ->get();
        $users = collect([]);
        foreach ($appointments as $key => $appointment) {
            $hour_start = $appointment->doctor_schedule_join_hour->doctor_schedule_hour->hour_start;
            $hour_end = $appointment->doctor_schedule_join_hour->doctor_schedule_hour->hour_end;

            // 2023-10-25 08:30:00 -> 2023-10-25 07:30:00
            $hour_start = strtotime(Carbon::parse($today." ".$hour_start)->subHour());
            $hour_end = strtotime(Carbon::parse($today." ".$hour_end)->subHour());
            error_log($hour_start.' ---- '.$hour_end.' ---- '.Carbon::now()->format("Y-m-d H:i:s"));
            if($hour_start <= $now_time_number && $hour_end >= $now_time_number){
                $users->push([
                    "name" => $appointment->patient->name,
                    "surname" => $appointment->patient->surname,
                    "avatar" => $appointment->patient->avatar ? env("APP_URL") . "/storage/" . $appointment->patient->avatar : null,
                    "email" => $appointment->patient->email,
                    "mobile" => $appointment->patient->mobile,
                    "gender" => $appointment->patient->gender,
                    "address" => $appointment->patient->address,
                    "carnet" => $appointment->patient->carnet,
                    "specialitie_name" => $appointment->specialitie->name,
                    "date" => $appointment->date_appointment, 
                    "doctor_name" => $appointment->doctor->name . ' ' . $appointment->doctor->surname, 
                    "hour_start_format" => Carbon::parse($today." ".$appointment->doctor_schedule_join_hour->doctor_schedule_hour->hour_start)->format("h:i A"),
                    "hour_end_format" => Carbon::parse($today." ".$appointment->doctor_schedule_join_hour->doctor_schedule_hour->hour_end)->format("h:i A"),
                ]);
            }
            //$appointment->update(["cron_state" => 2]);
        }
        //dd($users);
        foreach ($users as $key => $user) {
            Mail::to($user["email"])->send(new NotificationAppoint($user));
        }
    }
}
