<?php

namespace App\Http\Controllers;

use App\Jobs\RunScrapeJob;
use App\Models\ScrapeJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LiveScrapeController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'keyword' => ['required', 'string', 'max:200'],
            'target_articles' => ['required', 'integer', 'min:1', 'max:20'],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'include_without_email' => ['nullable', 'boolean'],
            'scan_pdf' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Input live scraping tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $scrapeJob = ScrapeJob::create([
            'provider' => 'crossref',
            'keyword' => $data['keyword'],
            'start_date' => $data['start_date'] ?? null,
            'end_date' => $data['end_date'] ?? null,
            'target_articles' => $data['target_articles'],
            'include_without_email' => $request->boolean('include_without_email'),
            'scan_pdf' => $request->boolean('scan_pdf', true),
            'status' => 'queued',
        ]);

        RunScrapeJob::dispatch($scrapeJob->id);

        return response()->json([
            'id' => $scrapeJob->id,
            'status' => $scrapeJob->status,
            'status_url' => route('live-scraping.show', $scrapeJob),
        ], 202);
    }

    public function show(ScrapeJob $scrapeJob): JsonResponse
    {
        return response()->json([
            'id' => $scrapeJob->id,
            'status' => $scrapeJob->status,
            'keyword' => $scrapeJob->keyword,
            'checked_articles' => $scrapeJob->checked_articles,
            'found_articles' => $scrapeJob->found_articles,
            'error_message' => $scrapeJob->error_message,
            'results' => $scrapeJob->status === 'completed'
                ? $scrapeJob->results()->orderBy('id')->get([
                    'id', 'email', 'title', 'country', 'authors', 'doi', 'publication_date', 'source_url', 'source_provider',
                ])
                : [],
        ]);
    }

    public function export(ScrapeJob $scrapeJob): StreamedResponse
    {
        abort_unless($scrapeJob->status === 'completed', 409, 'Hasil belum siap diekspor.');

        $filename = 'live_scraping_'.$scrapeJob->id.'.csv';

        return response()->streamDownload(function () use ($scrapeJob): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Email', 'Judul', 'Penulis', 'Negara', 'DOI', 'Tanggal Publikasi', 'URL Sumber']);

            $scrapeJob->results()->orderBy('id')->each(function ($result) use ($output): void {
                fputcsv($output, [
                    $result->email,
                    $result->title,
                    $result->authors,
                    $result->country,
                    $result->doi,
                    $result->publication_date,
                    $result->source_url,
                ]);
            });

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
