<?php

namespace App\Http\Controllers\Appointment;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Appointment\Appointment;
use App\Models\Appointment\AppointmentAttention;

class AppointmentAttentioncontroller extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $appointment = Appointment::findOrFail($request->appointment_id);

        $appointment_attention = $appointment->attention;

        $request->request->add(["receta_medica" => json_encode($request->medical)]);
        if($appointment_attention){
            $this->authorize('view',$appointment_attention);
            if(!$appointment->date_attention){
                $appointment->update([
                    "status" => 2,
                    "date_attention" => now()
                ]);
            }

            $appointment_attention->update($request->all());
        }else{
            $this->authorize('view',$appointment);
            AppointmentAttention::create($request->all());
            date_default_timezone_set('America/El_Salvador');
            $appointment->update([
                "status" => 2,
                "date_attention" => now()
            ]);
        }

        // Actualizar el estado de la cita siempre
        $appointment->update([
                "status" => 2
            ]);

        return response()->json([
            "message" => 200,
        ]);
    }

    /**
 * Get patient's medical attention history
 */
    public function getPatientHistory(string $patient_id)
    {
        $attentions = AppointmentAttention::where('patient_id', $patient_id)
            ->with(['appointment.doctor', 'appointment.specialitie'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            "attentions" => $attentions->map(function($attention) {
                $doctor_name = 'N/A';
                if ($attention->appointment && $attention->appointment->doctor) {
                    $doctor_name = $attention->appointment->doctor->name . ' ' . 
                               $attention->appointment->doctor->surname;
                }
            
            return [
                "id" => $attention->id,
                "appointment_id" => $attention->appointment_id,
                "description" => $attention->description,
                "receta_medica" => $attention->receta_medica ? json_decode($attention->receta_medica) : [],
                "created_at" => $attention->created_at->format("d/m/Y h:i A"),
                "doctor_name" => $doctor_name,
                "speciality_name" => $attention->appointment && $attention->appointment->specialitie 
                    ? $attention->appointment->specialitie->name 
                    : 'N/A',
                "appointment_date" => $attention->appointment 
                    ? $attention->appointment->date_appointment 
                    : 'N/A'
                ];
            })
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $appointment = Appointment::findOrFail($id);

        $appointment_attention = $appointment->attention;

        if($appointment_attention){
            $this->authorize('view',$appointment_attention);
            return response()->json([
                "appointment_attention" => [
                    "id" => $appointment_attention->id,
                    "description" => $appointment_attention->description,
                    "receta_medica" => $appointment_attention->receta_medica ? json_decode($appointment_attention->receta_medica) : [],
                    "created_at" => $appointment_attention->created_at->format("Y-m-d h:i A"),
                ]
            ]);

        }else{
            return response()->json([
                "appointment_attention" => [
                    "id" => NULL,
                    "description" => NULL,
                    "receta_medica" => [],
                    "created_at" => NULL,
                ]
            ]);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
