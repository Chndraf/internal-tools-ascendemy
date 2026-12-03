<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Services\SpamCheckerService;

$service = new SpamCheckerService();

// Test Excessive Links dengan detail
echo "=== Test: Excessive Links (Detail) ===\n";
$subject = 'Check these out';
$body = 'Visit: https://site1.com https://site2.com https://site3.com https://site4.com https://site5.com https://site6.com https://site7.com';

echo "Subject: $subject\n";
echo "Body: $body\n\n";

// Manual check regex
preg_match_all('/https?:\/\/[^\s]+/i', $body, $matches);
echo "Links found by regex: " . count($matches[0]) . "\n";
print_r($matches[0]);
echo "\n";

$result = $service->analyze($subject, $body);
echo "Result:\n";
echo json_encode($result, JSON_PRETTY_PRINT) . "\n";
