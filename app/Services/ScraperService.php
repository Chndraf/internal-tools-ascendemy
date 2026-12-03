<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ScraperService
{
    public function scrape(array $payload): array
    {
        $response = $this->client()
            ->post('/scrape', $payload);

        if ($response->failed()) {
            $message = $response->json('detail')
                ?? $response->json('error')
                ?? 'Scraper service tidak dapat memproses permintaan.';

            throw new RuntimeException($message);
        }

        $data = $response->json();

        if (($data['status'] ?? null) !== 'completed') {
            throw new RuntimeException($data['error'] ?? 'Scraper service gagal menyelesaikan pekerjaan.');
        }

        return $data;
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('services.scraper.base_url'), '/'))
            ->withHeaders([
                'X-Scraper-Token' => config('services.scraper.token'),
            ])
            ->acceptJson()
            ->connectTimeout(10)
            ->timeout(600);
    }
}
