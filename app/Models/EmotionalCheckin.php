<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmotionalCheckin extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'chat_history',
        'conversation_summary',
        'risk_level',
        'main_emotion',
        'key_topics',
        'ai_analysis',
        'ai_provider',
        'ai_model',
        'analysis_status',
        'analysis_error',
        'notified_at',
    ];

    protected $casts = [
        'chat_history' => 'array',
        'key_topics' => 'array',
        'ai_analysis' => 'array',
        'notified_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopePendingAnalysis($query)
    {
        return $query->where('analysis_status', 'pending');
    }

    public function scopeHighRisk($query)
    {
        return $query->where('risk_level', 'high');
    }

    public function scopeForPsychologists($query)
    {
        return $query->with('user')->orderBy('created_at', 'desc');
    }
}
