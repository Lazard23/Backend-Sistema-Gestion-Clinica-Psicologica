<?php

namespace App\Models\Appointment;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class DegreeProgram extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'faculty_id'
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

    // Relación con la facultad
    public function faculty()
    {
        return $this->belongsTo(\App\Models\Appointment\Faculty::class);
    }
}

