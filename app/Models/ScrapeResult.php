<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScrapeResult extends Model
{
    protected $fillable = [
        'scrape_job_id',
        'title',
        'authors',
        'country',
        'email',
        'doi',
        'publication_date',
        'source_url',
        'source_provider',
    ];

    public function scrapeJob(): BelongsTo
    {
        return $this->belongsTo(ScrapeJob::class);
    }
}
