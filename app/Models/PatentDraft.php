<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PatentDraft extends Model
{
    protected $fillable = [
        'session_id',
        'idea',
        'prior_art',
        'status',
        'manus_task_id',
        'patent_data',
        'image_paths',
        'credits_note',
        'error',
    ];

    protected $casts = [
        'patent_data' => 'array',
        'image_paths' => 'array',
    ];

    public function scopeForSession(Builder $query, string $sessionId): Builder
    {
        return $query->where('session_id', $sessionId);
    }
}
