<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Simulate the checkSuspiciousUrls method
function checkSuspiciousUrls($text)
{
    $penalty = 0;
    $issues = [];
    $count = 0;

    echo "Input text: $text\n\n";

    // Deteksi shortened URLs
    $shorteners = ['bit.ly', 'goo.gl', 'tinyurl.com', 'ow.ly', 't.co', 'is.gd', 'buff.ly', 'adf.ly'];
    foreach ($shorteners as $shortener) {
        if (stripos($text, $shortener) !== false) {
            $penalty += 15;
            $issues[] = 'URL Shortened (' . $shortener . ')';
            $count++;
            echo "Found shortened URL: $shortener\n";
        }
    }

    // Hitung jumlah link
    preg_match_all('/https?:\/\/[^\s]+/i', $text, $matches);
    $linkCount = count($matches[0]);
    
    echo "Link count detected: $linkCount\n";
    echo "Links: " . implode(', ', $matches[0]) . "\n\n";
    
    if ($linkCount > 5) {
        $penalty += 10;
        $issues[] = 'Terlalu Banyak Link (' . $linkCount . ')';
        $count++;
        echo "Excessive links detected!\n";
    }

    // Deteksi IP address sebagai URL
    if (preg_match('/https?:\/\/\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}/', $text)) {
        $penalty += 20;
        $issues[] = 'Link Menggunakan IP Address';
        $count++;
        echo "IP address URL detected!\n";
    }

    echo "\nFinal penalty: $penalty\n";
    echo "Final count: $count\n";
    echo "Issues: " . implode(', ', $issues) . "\n\n";

    return ['penalty' => $penalty, 'issues' => $issues, 'count' => $count];
}

$body = 'Visit: https://site1.com https://site2.com https://site3.com https://site4.com https://site5.com https://site6.com https://site7.com';

$result = checkSuspiciousUrls($body);
print_r($result);
