<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PatentLlmDraft extends Model
{
    protected $fillable = [
        'session_id',
        'idea',
        'model',
        'patent_type',
        'target_pages',
        'status',
        'task_id',
        'patent_data',
        'image_paths',
        'prior_art',
        'run_summary',
        'figures_count',
        'error',
    ];

    protected $casts = [
        'patent_data'   => 'array',
        'image_paths'   => 'array',
        'prior_art'     => 'array',
        'target_pages'  => 'integer',
        'figures_count' => 'integer',
    ];

    public function scopeForSession(Builder $query, string $sessionId): Builder
    {
        return $query->where('session_id', $sessionId);
    }
}
