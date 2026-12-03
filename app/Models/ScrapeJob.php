<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScrapeJob extends Model
{
    protected $fillable = [
        'provider',
        'keyword',
        'start_date',
        'end_date',
        'target_articles',
        'include_without_email',
        'scan_pdf',
        'status',
        'checked_articles',
        'found_articles',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'include_without_email' => 'boolean',
            'scan_pdf' => 'boolean',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function results(): HasMany
    {
        return $this->hasMany(ScrapeResult::class);
    }
}
