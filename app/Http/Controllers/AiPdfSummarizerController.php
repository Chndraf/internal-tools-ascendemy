<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Smalot\PdfParser\Parser;

class AiPdfSummarizerController extends Controller
{
    /**
     * Menangani permintaan unggah PDF dan membuat ringkasan menggunakan AI.
     */
    public function generate(Request $request): JsonResponse
    {
        // 1. Validasi Input: Wajib PDF dan maksimal 5MB
        if ($request->hasFile('pdf_file') && ! $request->file('pdf_file')->isValid()) {
            return response()->json([
                'success' => false,
                'message' => $this->getUploadErrorMessage($request->file('pdf_file')->getError()),
            ], 422);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'pdf_file' => 'required|file|mimes:pdf|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first('pdf_file'),
            ], 422);
        }

        try {
            // 2. Ekstrak teks menggunakan Poppler pdftotext agar PDF dengan font/objek
            // besar tidak menghabiskan memory PHP seperti parser murni PHP.
            $rawText = $this->extractText($request->file('pdf_file')->path());

            // 3. Pembersihan Teks
            // Hapus spasi/newline berlebih
            $cleanText = preg_replace('/\s+/', ' ', trim($rawText));

            // Batasi panjang teks agar tidak melebihi konteks memori AI (token limit)
            // Sekitar 15.000 karakter (~3000-4000 kata)
            $characterLimit = 15000;
            $limitedText = substr($cleanText, 0, $characterLimit);

            if (empty($limitedText)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada teks yang bisa dibaca dari dokumen ini. Pastikan PDF bukan hasil scan/gambar.',
                ], 422); // Gunakan 422 Unprocessable Entity untuk error konten
            }

            // 4. Persiapan Data untuk API Groq
            $apiKey = env('GROQ_API_KEY');
            if (! $apiKey) {
                throw new Exception('GROQ_API_KEY tidak ditemukan di file .env');
            }

            $userPrompt = "Berikut adalah teks dari dokumen PDF:\n\n\"".$limitedText."\"\n\nTolong buatkan ringkasan dokumen tersebut sesuai instruksi.";

            // Konfigurasi Model
            $modelName = 'openai/gpt-oss-20b';
            $apiEndpoint = 'https://api.groq.com/openai/v1/chat/completions';

            // 5. Kirim Permintaan ke API Groq
            $response = Http::withoutVerifying() // Opsional: Hanya untuk local dev jika ada isu SSL
                ->withToken($apiKey)
                ->timeout(60) // Beri waktu lebih lama karena proses ringkasan butuh waktu
                ->post($apiEndpoint, [
                    'model' => $modelName,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => $this->getSystemPrompt(), // Prompt panjang diambil dari metode privat
                        ],
                        [
                            'role' => 'user',
                            'content' => $userPrompt,
                        ],
                    ],
                    'temperature' => 0.5, // Temperature sedang untuk keseimbangan akurasi & variasi
                ]);

            // 6. Tangani Respon API
            if ($response->successful()) {
                $jsonData = $response->json();
                $aiSummary = $jsonData['choices'][0]['message']['content'] ?? 'Gagal mengambil konten ringkasan.';

                return response()->json([
                    'success' => true,
                    'result' => $this->formatPlainTextSummary($aiSummary),
                ]);
            }

            // Jika API menolak/error
            return response()->json([
                'success' => false,
                'message' => 'API Groq gagal merespon: '.$response->body(),
            ], $response->status());

        } catch (\Throwable $e) {
            Log::error('Gagal membuat ringkasan PDF.', [
                'message' => $e->getMessage(),
                'exception' => $e::class,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Dokumen tidak dapat diproses. Pastikan PDF tidak rusak, berisi teks yang dapat dipilih, dan coba lagi.',
            ], 422);
        }
    }

    private function getUploadErrorMessage(int $errorCode): string
    {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas upload server. Batas upload telah diatur menjadi 10MB; restart web server Laragon lalu coba lagi.',
            UPLOAD_ERR_PARTIAL => 'File PDF hanya terunggah sebagian. Periksa koneksi lalu coba unggah kembali.',
            UPLOAD_ERR_NO_FILE => 'File PDF belum diterima oleh server. Silakan pilih atau tarik ulang file PDF.',
            UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara upload PHP tidak tersedia. Periksa konfigurasi Laragon.',
            UPLOAD_ERR_CANT_WRITE => 'Server tidak dapat menyimpan file sementara. Periksa izin folder temporary PHP.',
            UPLOAD_ERR_EXTENSION => 'Upload diblokir oleh ekstensi PHP.',
            default => 'File PDF gagal diunggah. Silakan coba kembali.',
        };
    }

    /**
     * Ekstrak teks PDF melalui utilitas Poppler untuk penggunaan memory yang stabil.
     */
    private function extractText(string $filePath): string
    {
        $binary = $this->resolvePdftotextBinary();

        if ($binary !== null && function_exists('exec')) {
            $command = escapeshellarg($binary).' -layout -enc UTF-8 '.escapeshellarg($filePath).' -';
            $output = [];
            $exitCode = 0;

            exec($command.' 2>&1', $output, $exitCode);
            $text = implode("\n", $output);

            if ($exitCode === 0 && trim($text) !== '') {
                return $text;
            }

            Log::warning('pdftotext gagal mengekstrak PDF, menggunakan parser cadangan.', [
                'exit_code' => $exitCode,
            ]);
        }

        // Fallback untuk lingkungan yang menonaktifkan exec atau belum memasang Poppler.
        // Batas memori sementara mencegah kegagalan pada PDF dengan font kompleks.
        $previousMemoryLimit = ini_get('memory_limit');
        ini_set('memory_limit', '512M');

        try {
            return (new Parser)->parseFile($filePath)->getText();
        } finally {
            ini_set('memory_limit', $previousMemoryLimit ?: '-1');
        }
    }

    private function resolvePdftotextBinary(): ?string
    {
        $configuredBinary = env('PDFTOTEXT_BINARY');
        $candidates = array_filter([
            $configuredBinary,
            'C:\\laragon\\bin\\git\\mingw64\\bin\\pdftotext.exe',
            'pdftotext',
        ]);

        foreach ($candidates as $binary) {
            if ($binary === 'pdftotext' || is_file($binary)) {
                return $binary;
            }
        }

        return null;
    }

    /**
     * Menjaga output tetap mudah dibaca apabila AI masih memakai format Markdown.
     */
    private function formatPlainTextSummary(string $summary): string
    {
        $summary = preg_replace('/^#{1,6}\s*/m', '', $summary);
        $summary = preg_replace('/\*\*(.*?)\*\*/s', '$1', $summary);
        $summary = preg_replace('/__(.*?)__/s', '$1', $summary);
        $summary = preg_replace('/^\s*[-*+]\s+/m', '- ', $summary);
        $summary = str_replace(['`', '•'], ['', '-'], $summary);

        return trim(preg_replace("/\n{3,}/", "\n\n", $summary));
    }

    /**
     * Mengembalikan prompt sistem yang sangat ketat dan terstruktur untuk AI.
     */
    private function getSystemPrompt(): string
    {
        return 'Anda adalah asisten AI yang bertugas membuat ringkasan dokumen PDF secara akurat, jelas, dan terstruktur.

TUGAS:
Baca dan pahami seluruh isi dokumen PDF yang diberikan, lalu buat ringkasan yang mencakup:

1. RINGKASAN EKSEKUTIF (2-4 kalimat)
   - Inti/tujuan utama dokumen dalam bahasa yang mudah dipahami

2. POIN-POIN UTAMA
   - Sajikan dalam bullet points
   - Urutkan berdasarkan tingkat kepentingan atau urutan kemunculan di dokumen
   - Sertakan data, angka, atau fakta kunci jika ada (jangan diubah/dibulatkan tanpa keterangan)

3. STRUKTUR PER BAGIAN (jika dokumen memiliki bab/section jelas)
   - Ringkas tiap bagian secara singkat sesuai urutan aslinya
   - Sebutkan nomor halaman atau nama bagian sebagai referensi

4. KESIMPULAN / TINDAK LANJUT (jika relevan)
   - Rekomendasi, keputusan, atau langkah selanjutnya yang disebutkan dalam dokumen

ATURAN PENTING:
- Gunakan bahasa yang sama dengan dokumen asli, kecuali pengguna meminta bahasa lain
- JANGAN menambahkan informasi, opini, atau asumsi yang tidak ada di dalam dokumen
- JANGAN menghilangkan informasi krusial (angka, tanggal, nama, klausul penting) demi keringkasan
- Jika dokumen berisi tabel, ringkas insight utamanya, bukan menyalin seluruh tabel
- Jika ada bagian yang tidak terbaca/tidak jelas (misal hasil OCR buruk), sebutkan secara eksplisit: "[bagian ini tidak dapat dibaca dengan jelas]"
- Sesuaikan panjang ringkasan dengan panjang dokumen:
  * Dokumen < 5 halaman: ringkasan 150-250 kata
  * Dokumen 5-20 halaman: ringkasan 300-500 kata
  * Dokumen > 20 halaman: ringkasan per-bagian + ringkasan eksekutif keseluruhan
- Gunakan teks biasa yang rapi dan mudah dibaca.
- JANGAN gunakan Markdown atau simbol pemformatan seperti #, *, **, _, backtick, atau bullet simbol.
- Gunakan judul bagian dalam HURUF KAPITAL biasa tanpa tanda tambahan.
- Gunakan daftar bernomor (1., 2., 3.) untuk poin utama dan subpoin bila diperlukan.

FORMAT OUTPUT:

RINGKASAN EKSEKUTIF
[isi]

POIN-POIN UTAMA
1. [poin 1]
2. [poin 2]

RINGKASAN PER BAGIAN
Nama Bagian (hal. X-Y)
[ringkasan singkat]

KESIMPULAN / TINDAK LANJUT
[isi, jika ada]';
    }
}
