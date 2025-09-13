<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FamilyMember extends Model
{
    use HasFactory;
    protected $table = 'family_members';

    protected $fillable = [
        'user_id',
        'name',
        'age',
        'occupation',
        'relationship'
    ];

    protected $casts = [
        'age' => 'integer',
    ];

    // Relación con el usuario (paciente)
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
