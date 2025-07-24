<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SubjectAppointment extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'subjects_appointments';

    protected $fillable = [
        'subject_id',
        'appointment_id',
    ];

    protected $dates = ['deleted_at'];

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

    // Relaciones inversas (opcional)
    public function subject()
    {
        return $this->belongsTo(\App\Models\Patient\Subject::class);
    }

    public function appointment()
    {
        return $this->belongsTo(\App\Models\Appointment\Appointment::class);
    }
}
