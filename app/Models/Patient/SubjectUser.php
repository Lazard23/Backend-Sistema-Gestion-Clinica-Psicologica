<?php

namespace App\Models\patient;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;
use App\Models\Patient\Subject;
class SubjectUser extends Model
{
    use HasFactory;

    protected $table = 'subjects_users';

    protected $fillable = [
        'group_id',
        'subject_id',
        'user_id'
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

    public function subject()
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }
}
