<?php

namespace App\Models\Patient;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'user_id',
        'degree_programs_id',
        'appointment_id',
        'modality_id'
    ];

    public function setCreatedAtAttribute($value)
    {
        date_default_timezone_set('America/El_Salvador');
        $this->attributes['created_at'] = Carbon::now();
    }

    public function setUpdatedAtAttribute($value)
    {
        date_default_timezone_set('America/El_Salvador');
        $this->attributes['updated_at'] = Carbon::now();
    }

    // Relaciones
    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function degreeProgram()
    {
        return $this->belongsTo(\App\Models\Appointment\DegreeProgram::class, 'degree_programs_id');
    }

    public function appointment()
    {
        return $this->belongsTo(\App\Models\Appointment\Appointment::class);
    }
}
