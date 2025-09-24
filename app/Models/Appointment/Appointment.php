<?php

namespace App\Models\Appointment;

use Carbon\Carbon;
use App\Models\User;
use Illuminate\Support\Str;
use App\Models\Patient\Patient;
use App\Models\Doctor\Specialitie;
use App\Models\Doctor\Room;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use App\Models\Doctor\DoctorScheduleJoinHour;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Appointment extends Model
{
    use HasFactory;

    protected $fillable = [
        "doctor_id",
        "patient_id",
        "date_appointment",
        "specialitie_id",
        "doctor_schedule_join_hour_id",
        "modality_id",
        "user_id",
        "date_attention",
        "group_subjects_id",
        "status",
    ];

    public function setCreatedAtAttribute($value)
    {
    	date_default_timezone_set('America/El_Salvador');
        $this->attributes["created_at"]= Carbon::now();
    }

    public function setUpdatedAtAttribute($value)
    {
    	date_default_timezone_set("America/El_Salvador");;
        $this->attributes["updated_at"]= Carbon::now();
    }

    public function doctor() {
        return $this->belongsTo(User::class,"doctor_id");
    }

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function patient() {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function room() {
        return $this->belongsTo(Room::class, 'doctor_id', 'user_id');
    }

    public function specialitie() {
        return $this->belongsTo(Specialitie::class);
    }

    public function doctor_schedule_join_hour() {
        return $this->belongsTo(DoctorScheduleJoinHour::class)->withTrashed();
    }

    public function attention() {
        return $this->hasOne(AppointmentAttention::class);
    }

    public function scopefilterAdvance($query,$specialitie_id,$name_doctor,$name_patient,$date,$user){

        if($user){
            if(str_contains(Str::upper($user->roles->first()->name),'DOCTOR')){
              $query->where("doctor_id",$user->id);
            }
            if(str_contains(Str::upper($user->roles->first()->name),'ESTUDIANTE') || str_contains(Str::upper($user->roles->first()->name),'FUNCIONARIO')){
              $query->where("patient_id",$user->id);
            }
        }

        if($specialitie_id){
            $query->where("specialitie_id",$specialitie_id);
        }

        if($name_doctor){
            $query->whereHas("doctor",function($q) use($name_doctor){
                $q->where("name","like","%".$name_doctor."%")
                ->orWhere("surname","like","%".$name_doctor."%");
            });
        }

        if($name_patient){
            $query->whereHas("patient",function($q) use($name_patient){
                $q->where("name","like","%".$name_patient."%")
                ->orWhere("surname","like","%".$name_patient."%");
            });
        }

        if($date){
            $query->whereDate("date_appointment",Carbon::parse($date)->format("Y-m-d"));
        }
        return $query;
    }

    public function scopefilterAdvanceByPatientId($query, $patient_id){

        $query->where("patient_id",$patient_id);

        return $query;
    }

    public function scopeFilterAdvancePay($query, $specialitie_id, $search_doctor, $search_patient, $date_start, $date_end, $user = null)
    {
        if ($user) {
            $role = Str::upper($user->roles->first()->name ?? '');

            if (str_contains($role, 'DOCTOR')) {
                $query->where('doctor_id', $user->id);
            }

            if (str_contains($role, 'ESTUDIANTE')  || str_contains($role, 'FUNCIONARIO')) {
                $query->where('patient_id', $user->id);
            }
        }

        if ($specialitie_id) {
            $query->where('specialitie_id', $specialitie_id);
        }

        if ($search_doctor) {
            $query->whereHas('doctor', function ($q) use ($search_doctor) {
                $q->where('name', 'like', '%' . $search_doctor . '%')
                ->orWhere('surname', 'like', '%' . $search_doctor . '%')
                ->orWhere('email', 'like', '%' . $search_doctor . '%');
            });
        }

        if ($search_patient) {
            $query->whereHas('patient', function ($q) use ($search_patient) {
                $q->where('name', 'like', '%' . $search_patient . '%')
                ->orWhere('surname', 'like', '%' . $search_patient . '%')
                ->orWhere('email', 'like', '%' . $search_patient . '%');
            });
        }

        if ($date_start && $date_end) {
            $query->whereBetween('date_appointment', [
                Carbon::parse($date_start)->startOfDay()->toDateString(),
                Carbon::parse($date_end)->endOfDay()->toDateString()
            ]);
        }

        return $query;
    }
}
