<?php

namespace App\Jobs;

use App\Models\ScrapeJob;
use App\Services\ScraperService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Throwable;

class RunScrapeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 720;
    public int $tries = 1;

    public function __construct(public int $scrapeJobId)
    {
    }

    public function handle(ScraperService $scraperService): void
    {
        $scrapeJob = ScrapeJob::findOrFail($this->scrapeJobId);

        if ($scrapeJob->status === 'cancelled') {
            return;
        }

        $scrapeJob->update([
            'status' => 'processing',
            'started_at' => now(),
            'error_message' => null,
        ]);

        try {
            $response = $scraperService->scrape([
                'provider' => $scrapeJob->provider,
                'keyword' => $scrapeJob->keyword,
                'target_articles' => $scrapeJob->target_articles,
                'start_date' => $scrapeJob->start_date?->toDateString(),
                'end_date' => $scrapeJob->end_date?->toDateString(),
                'include_without_email' => $scrapeJob->include_without_email,
                'scan_pdf' => $scrapeJob->scan_pdf,
                'unpaywall_email' => config('services.scraper.unpaywall_email'),
            ]);

            DB::transaction(function () use ($scrapeJob, $response): void {
                $scrapeJob->results()->delete();

                foreach ($response['results'] ?? [] as $article) {
                    $emails = $article['emails'] ?: [null];

                    foreach ($emails as $email) {
                        $scrapeJob->results()->create([
                            'title' => $article['title'] ?? 'Tidak ada judul',
                            'authors' => implode(', ', $article['authors'] ?? []),
                            'country' => implode(', ', $article['countries'] ?? []),
                            'email' => $email,
                            'doi' => $article['doi'] ?? null,
                            'publication_date' => $article['publication_date'] ?? null,
                            'source_url' => $article['source_url'] ?? null,
                            'source_provider' => $article['source_provider'] ?? $scrapeJob->provider,
                        ]);
                    }
                }

                $scrapeJob->update([
                    'status' => 'completed',
                    'checked_articles' => $response['checked_articles'] ?? 0,
                    'found_articles' => $response['found_articles'] ?? 0,
                    'completed_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            report($exception);

            $scrapeJob->update([
                'status' => 'failed',
                'error_message' => 'Live scraping gagal diproses. Silakan coba kembali.',
                'completed_at' => now(),
            ]);
        }
    }
}
