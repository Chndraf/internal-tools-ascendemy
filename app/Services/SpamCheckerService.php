<?php

namespace App\Services;

use Illuminate\Support\Facades\File;

class SpamCheckerService
{
    private $detailResults = [];

    public function analyze($subject, $body)
    {
        $score = 100;
        $foundSpamWords = [];
        $this->detailResults = [];
        $fullText = strtolower($subject.' '.$body);

        // 1. Baca Database JSON dari folder Storage
        $jsonPath = storage_path('app/spam_words.json');
        $spamDictionary = [];

        if (File::exists($jsonPath)) {
            $spamDictionary = json_decode(File::get($jsonPath), true);
        }

        // 2. Cek Kata Pemicu Spam
        if (! empty($spamDictionary)) {
            $spamWordCount = 0;
            foreach ($spamDictionary as $word => $penalty) {
                // \b memastikan sistem hanya mencari kata utuh (Whole Word Match)
                if (preg_match('/\b'.preg_quote($word, '/').'\b/i', $fullText)) {
                    $score -= $penalty;
                    $foundSpamWords[] = ucwords($word);
                    $spamWordCount++;
                }
            }
            if ($spamWordCount > 0) {
                $this->detailResults[] = [
                    'category' => 'Kata Spam',
                    'found' => $spamWordCount,
                    'penalty' => $spamWordCount * 10,
                    'status' => 'warning'
                ];
            }
        }

        // 3. Cek Format (Subjek Kapital Semua)
        $cleanSubject = preg_replace('/[^a-zA-Z]/', '', $subject);
        if (strlen($cleanSubject) > 0 && $cleanSubject === strtoupper($cleanSubject)) {
            $score -= 15;
            $foundSpamWords[] = 'Subjek Huruf Kapital';
            $this->detailResults[] = [
                'category' => 'Format Subjek',
                'found' => 'ALL CAPS',
                'penalty' => 15,
                'status' => 'danger'
            ];
        }

        // 4. Cek Tanda Seru Berlebihan
        $exclamationCount = substr_count($fullText, '!');
        if ($exclamationCount > 3) {
            $score -= 10;
            $foundSpamWords[] = 'Terlalu Banyak Tanda Seru';
            $this->detailResults[] = [
                'category' => 'Tanda Baca',
                'found' => $exclamationCount . ' tanda seru',
                'penalty' => 10,
                'status' => 'warning'
            ];
        }

        // 5. Cek Panjang Subjek
        $subjectLength = strlen(trim($subject));
        if ($subjectLength > 0 && $subjectLength < 10) {
            $score -= 5;
            $foundSpamWords[] = 'Subjek Terlalu Pendek';
            $this->detailResults[] = [
                'category' => 'Panjang Subjek',
                'found' => $subjectLength . ' karakter',
                'penalty' => 5,
                'status' => 'info'
            ];
        }

        // 6. Cek URL Suspicious (Shortened URLs & Excessive Links)
        $urlCheck = $this->checkSuspiciousUrls($body);
        if ($urlCheck['penalty'] > 0) {
            $score -= $urlCheck['penalty'];
            $foundSpamWords = array_merge($foundSpamWords, $urlCheck['issues']);
            $this->detailResults[] = [
                'category' => 'URL & Link',
                'found' => $urlCheck['count'] . ' link mencurigakan',
                'penalty' => $urlCheck['penalty'],
                'status' => 'danger'
            ];
        }

        // 7. Cek Karakter Khusus Berlebihan
        $specialCharCheck = $this->checkExcessiveSpecialChars($fullText);
        if ($specialCharCheck['penalty'] > 0) {
            $score -= $specialCharCheck['penalty'];
            $foundSpamWords = array_merge($foundSpamWords, $specialCharCheck['issues']);
            $this->detailResults[] = [
                'category' => 'Karakter Khusus',
                'found' => $specialCharCheck['message'],
                'penalty' => $specialCharCheck['penalty'],
                'status' => 'warning'
            ];
        }

        // 8. Cek Angka dan Symbol Berlebihan
        $numberSymbolCheck = $this->checkExcessiveNumbers($fullText);
        if ($numberSymbolCheck['penalty'] > 0) {
            $score -= $numberSymbolCheck['penalty'];
            $foundSpamWords = array_merge($foundSpamWords, $numberSymbolCheck['issues']);
            $this->detailResults[] = [
                'category' => 'Angka & Simbol',
                'found' => $numberSymbolCheck['message'],
                'penalty' => $numberSymbolCheck['penalty'],
                'status' => 'warning'
            ];
        }

        // 9. Cek Penggunaan CAPS di Body
        $capsCheck = $this->checkExcessiveCaps($body);
        if ($capsCheck['penalty'] > 0) {
            $score -= $capsCheck['penalty'];
            $foundSpamWords = array_merge($foundSpamWords, $capsCheck['issues']);
            $this->detailResults[] = [
                'category' => 'Huruf Kapital',
                'found' => $capsCheck['message'],
                'penalty' => $capsCheck['penalty'],
                'status' => 'warning'
            ];
        }

        // 10. Cek Email/Phone Pattern (Phishing Indicator)
        $contactCheck = $this->checkSuspiciousContactInfo($body);
        if ($contactCheck['penalty'] > 0) {
            $score -= $contactCheck['penalty'];
            $foundSpamWords = array_merge($foundSpamWords, $contactCheck['issues']);
            $this->detailResults[] = [
                'category' => 'Informasi Kontak',
                'found' => $contactCheck['message'],
                'penalty' => $contactCheck['penalty'],
                'status' => 'danger'
            ];
        }

        // 11. Cek HTML/Formatting Issues
        $htmlCheck = $this->checkSuspiciousHtml($body);
        if ($htmlCheck['penalty'] > 0) {
            $score -= $htmlCheck['penalty'];
            $foundSpamWords = array_merge($foundSpamWords, $htmlCheck['issues']);
            $this->detailResults[] = [
                'category' => 'Format HTML',
                'found' => $htmlCheck['message'],
                'penalty' => $htmlCheck['penalty'],
                'status' => 'warning'
            ];
        }

        // 12. Cek Panjang Email (Too Short or Too Long)
        $lengthCheck = $this->checkEmailLength($subject, $body);
        if ($lengthCheck['penalty'] > 0) {
            $score -= $lengthCheck['penalty'];
            $foundSpamWords = array_merge($foundSpamWords, $lengthCheck['issues']);
            $this->detailResults[] = [
                'category' => 'Panjang Email',
                'found' => $lengthCheck['message'],
                'penalty' => $lengthCheck['penalty'],
                'status' => 'info'
            ];
        }

        // 13. Cek Repetitive Words/Phrases
        $repetitionCheck = $this->checkRepetitiveContent($fullText);
        if ($repetitionCheck['penalty'] > 0) {
            $score -= $repetitionCheck['penalty'];
            $foundSpamWords = array_merge($foundSpamWords, $repetitionCheck['issues']);
            $this->detailResults[] = [
                'category' => 'Pengulangan Kata',
                'found' => $repetitionCheck['message'],
                'penalty' => $repetitionCheck['penalty'],
                'status' => 'warning'
            ];
        }

        // 14. Cek Urgency & Pressure Tactics
        $urgencyCheck = $this->checkUrgencyTactics($fullText);
        if ($urgencyCheck['penalty'] > 0) {
            $score -= $urgencyCheck['penalty'];
            $foundSpamWords = array_merge($foundSpamWords, $urgencyCheck['issues']);
            $this->detailResults[] = [
                'category' => 'Tekanan Waktu',
                'found' => $urgencyCheck['count'] . ' frasa mendesak',
                'penalty' => $urgencyCheck['penalty'],
                'status' => 'danger'
            ];
        }

        $score = max(0, $score);

        return [
            'score' => $score,
            'spam_words' => array_unique($foundSpamWords),
            'details' => $this->detailResults,
            'total_issues' => count($foundSpamWords),
            'recommendation' => $this->getRecommendation($score)
        ];
    }

    // Metode tambahan untuk pengecekan URL
    private function checkSuspiciousUrls($text)
    {
        $penalty = 0;
        $issues = [];
        $count = 0;

        // Deteksi shortened URLs
        $shorteners = ['bit.ly', 'goo.gl', 'tinyurl.com', 'ow.ly', 't.co', 'is.gd', 'buff.ly', 'adf.ly'];
        foreach ($shorteners as $shortener) {
            if (stripos($text, $shortener) !== false) {
                $penalty += 15;
                $issues[] = 'URL Shortened (' . $shortener . ')';
                $count++;
            }
        }

        // Hitung jumlah link
        preg_match_all('/https?:\/\/[^\s]+/i', $text, $matches);
        $linkCount = count($matches[0]);
        
        if ($linkCount > 5) {
            $penalty += 10;
            $issues[] = 'Terlalu Banyak Link (' . $linkCount . ')';
            $count++;
        }

        // Deteksi IP address sebagai URL
        if (preg_match('/https?:\/\/\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}/', $text)) {
            $penalty += 20;
            $issues[] = 'Link Menggunakan IP Address';
            $count++;
        }

        return ['penalty' => $penalty, 'issues' => $issues, 'count' => $count];
    }

    // Cek karakter khusus berlebihan
    private function checkExcessiveSpecialChars($text)
    {
        $penalty = 0;
        $issues = [];

        $specialChars = preg_match_all('/[$%^&*@#]/', $text, $matches);
        if ($specialChars > 10) {
            $penalty += 8;
            $issues[] = 'Terlalu Banyak Simbol (' . $specialChars . ')';
        }

        return ['penalty' => $penalty, 'issues' => $issues, 'message' => $specialChars . ' simbol khusus'];
    }

    // Cek angka berlebihan
    private function checkExcessiveNumbers($text)
    {
        $penalty = 0;
        $issues = [];

        // Cek persentase kata yang mengandung angka
        $words = str_word_count($text, 1);
        $numberWords = 0;
        foreach ($words as $word) {
            if (preg_match('/\d/', $word)) {
                $numberWords++;
            }
        }

        if (count($words) > 0) {
            $numberPercentage = ($numberWords / count($words)) * 100;
            if ($numberPercentage > 30) {
                $penalty += 10;
                $issues[] = 'Terlalu Banyak Angka';
            }
        }

        return ['penalty' => $penalty, 'issues' => $issues, 'message' => round($numberPercentage ?? 0) . '% kata mengandung angka'];
    }

    // Cek CAPS berlebihan di body
    private function checkExcessiveCaps($text)
    {
        $penalty = 0;
        $issues = [];

        $cleanText = preg_replace('/[^a-zA-Z]/', '', $text);
        if (strlen($cleanText) > 20) {
            $upperCount = 0;
            for ($i = 0; $i < strlen($cleanText); $i++) {
                if (ctype_upper($cleanText[$i])) {
                    $upperCount++;
                }
            }
            $capsPercentage = ($upperCount / strlen($cleanText)) * 100;
            
            if ($capsPercentage > 40) {
                $penalty += 12;
                $issues[] = 'Huruf Kapital Berlebihan';
            }

            return ['penalty' => $penalty, 'issues' => $issues, 'message' => round($capsPercentage) . '% huruf kapital'];
        }

        return ['penalty' => 0, 'issues' => [], 'message' => '0% huruf kapital'];
    }

    // Cek informasi kontak suspicious
    private function checkSuspiciousContactInfo($text)
    {
        $penalty = 0;
        $issues = [];
        $message = '';

        // Cek banyak email berbeda
        preg_match_all('/[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}/', $text, $emails);
        if (count($emails[0]) > 3) {
            $penalty += 10;
            $issues[] = 'Terlalu Banyak Email';
            $message = count($emails[0]) . ' alamat email';
        }

        // Cek banyak nomor telepon
        preg_match_all('/(\+?\d{1,3}[-.\s]?)?\(?\d{3}\)?[-.\s]?\d{3,4}[-.\s]?\d{4}/', $text, $phones);
        if (count($phones[0]) > 2) {
            $penalty += 8;
            $issues[] = 'Terlalu Banyak Nomor Telepon';
            $message .= (strlen($message) > 0 ? ', ' : '') . count($phones[0]) . ' nomor telepon';
        }

        return ['penalty' => $penalty, 'issues' => $issues, 'message' => $message ?: 'Normal'];
    }

    // Cek HTML suspicious
    private function checkSuspiciousHtml($text)
    {
        $penalty = 0;
        $issues = [];
        $message = '';

        // Cek hidden text (warna font sama dengan background)
        if (preg_match('/style\s*=\s*["\'][^"\']*color\s*:\s*#fff/i', $text) || 
            preg_match('/style\s*=\s*["\'][^"\']*display\s*:\s*none/i', $text)) {
            $penalty += 15;
            $issues[] = 'Hidden Text Terdeteksi';
            $message = 'Ada teks tersembunyi';
        }

        // Cek excessive inline styles
        $styleCount = substr_count(strtolower($text), 'style=');
        if ($styleCount > 20) {
            $penalty += 8;
            $issues[] = 'Terlalu Banyak Inline Style';
            $message .= (strlen($message) > 0 ? ', ' : '') . $styleCount . ' inline styles';
        }

        return ['penalty' => $penalty, 'issues' => $issues, 'message' => $message ?: 'Normal'];
    }

    // Cek panjang email
    private function checkEmailLength($subject, $body)
    {
        $penalty = 0;
        $issues = [];
        $bodyLength = strlen(strip_tags($body));

        if ($bodyLength < 50 && $bodyLength > 0) {
            $penalty += 5;
            $issues[] = 'Email Terlalu Pendek';
            $message = $bodyLength . ' karakter (terlalu pendek)';
        } elseif ($bodyLength > 10000) {
            $penalty += 5;
            $issues[] = 'Email Terlalu Panjang';
            $message = $bodyLength . ' karakter (terlalu panjang)';
        } else {
            $message = $bodyLength . ' karakter (normal)';
        }

        return ['penalty' => $penalty, 'issues' => $issues, 'message' => $message];
    }

    // Cek pengulangan kata
    private function checkRepetitiveContent($text)
    {
        $penalty = 0;
        $issues = [];

        $words = str_word_count(strtolower($text), 1);
        if (count($words) > 10) {
            $wordFreq = array_count_values($words);
            arsort($wordFreq);
            $topWords = array_slice($wordFreq, 0, 5, true);
            
            foreach ($topWords as $word => $count) {
                if (strlen($word) > 4 && $count > 10) {
                    $penalty += 5;
                    $issues[] = 'Kata "' . $word . '" Diulang ' . $count . 'x';
                    break;
                }
            }
        }

        return ['penalty' => $penalty, 'issues' => $issues, 'message' => $penalty > 0 ? 'Ada pengulangan berlebihan' : 'Normal'];
    }

    // Cek urgency tactics
    private function checkUrgencyTactics($text)
    {
        $penalty = 0;
        $count = 0;
        $issues = [];

        $urgencyPhrases = [
            'act now', 'limited time', 'hurry', 'urgent', 'expires', 'today only',
            'bertindak sekarang', 'waktu terbatas', 'segera', 'mendesak', 'berakhir',
            'hari ini saja', 'jangan lewatkan', 'kesempatan terakhir'
        ];

        foreach ($urgencyPhrases as $phrase) {
            if (preg_match('/\b' . preg_quote($phrase, '/') . '\b/i', $text)) {
                $count++;
            }
        }

        if ($count >= 3) {
            $penalty += 15;
            $issues[] = 'Tekanan Waktu Berlebihan';
        } elseif ($count > 0) {
            $penalty += 5;
            $issues[] = 'Mengandung Frasa Mendesak';
        }

        return ['penalty' => $penalty, 'issues' => $issues, 'count' => $count];
    }

    // Rekomendasi berdasarkan score
    private function getRecommendation($score)
    {
        if ($score >= 80) {
            return 'Excellent! Email Anda sangat aman dan kemungkinan besar akan masuk inbox.';
        } elseif ($score >= 60) {
            return 'Good. Email cukup aman, tapi ada beberapa hal yang bisa diperbaiki.';
        } elseif ($score >= 40) {
            return 'Warning! Email berisiko masuk spam. Perbaiki beberapa indikator di atas.';
        } else {
            return 'Danger! Email sangat berisiko masuk folder spam. Perbaikan mendesak diperlukan.';
        }
    }
}
