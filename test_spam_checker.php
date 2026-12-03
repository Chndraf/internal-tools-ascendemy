<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Services\SpamCheckerService;

$service = new SpamCheckerService();

// Test 1: Shortened URL
echo "=== Test 1: Shortened URL ===\n";
$result = $service->analyze('Check this out', 'Visit our website at http://bit.ly/special-offer for more information.');
echo json_encode($result, JSON_PRETTY_PRINT) . "\n\n";

// Test 2: Excessive Links
echo "=== Test 2: Excessive Links ===\n";
$result2 = $service->analyze('Check these out', 'Visit: https://site1.com https://site2.com https://site3.com https://site4.com https://site5.com https://site6.com https://site7.com');
echo json_encode($result2, JSON_PRETTY_PRINT) . "\n\n";

// Test 3: Special Characters
echo "=== Test 3: Special Characters ===\n";
$result3 = $service->analyze('$$$ MONEY $$$', '$$$ Make money fast $$$ @#@# 100% guaranteed @#@# ***SPECIAL*** %%% DISCOUNT %%%');
echo json_encode($result3, JSON_PRETTY_PRINT) . "\n\n";
