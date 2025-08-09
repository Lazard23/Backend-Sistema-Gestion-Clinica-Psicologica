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
        //$simulet_hour_number = date("2025-08-08 22:30:00");//strtotime(date("2023-10-24 09:35:35"));
        $appointments = Appointment::whereDate("date_appointment", now()->format("Y-m-d")) //now()->format("Y-m-d"))
                                    ->where("status",1)
                                    //->where("cron_state",1)
                                    ->get();
        $now_time_number = strtotime(now()->format("Y-m-d h:i:s"));//(now()->format("Y-m-d h:i:s"));
        $users = collect([]);
        foreach ($appointments as $key => $appointment) {
            $hour_start = $appointment->doctor_schedule_join_hour->doctor_schedule_hour->hour_start;
            $hour_end = $appointment->doctor_schedule_join_hour->doctor_schedule_hour->hour_end;

            // 2023-10-25 08:30:00 -> 2023-10-25 07:30:00
            $hour_start = strtotime(Carbon::parse(date("Y-m-d")." ".$hour_start)->subHour());
            $hour_end = strtotime(Carbon::parse(date("Y-m-d")." ".$hour_end)->subHour());
            //error_log($hour_start.' ---- '.$hour_end.' ---- '.$simulet_hour_number);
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
                    //"n_document" => $appointment->patient->n_document,
                    "hour_start_format" => Carbon::parse(date("Y-m-d")." ".$appointment->doctor_schedule_join_hour->doctor_schedule_hour->hour_start)->format("h:i A"),
                    "hour_end_format" => Carbon::parse(date("Y-m-d")." ".$appointment->doctor_schedule_join_hour->doctor_schedule_hour->hour_end)->format("h:i A"),
                ]);
            }
            //$appointment->update(["cron_state" => 2]);
        }
        dd($users);
        foreach ($users as $key => $user) {
            Mail::to($user["email"])->send(new NotificationAppoint($user));
        }       
    }
}
