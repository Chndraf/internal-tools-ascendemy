<?php

namespace App\Console\Commands;

use App\Services\SpamCheckerService;
use Illuminate\Console\Command;

class TestSpamChecker extends Command
{
    protected $signature = 'test:spam-checker';
    protected $description = 'Test Spam Checker Service';

    public function handle()
    {
        $service = new SpamCheckerService();

        $this->info('=== Test 1: Shortened URL ===');
        $result1 = $service->analyze('Check this out', 'Visit our website at http://bit.ly/special-offer for more information.');
        $this->line('Score: ' . $result1['score']);
        $this->line('Spam Words: ' . implode(', ', $result1['spam_words']));
        $this->line('Total Issues: ' . $result1['total_issues']);
        $this->newLine();

        $this->info('=== Test 2: Excessive Links ===');
        $body2 = 'Visit: https://site1.com https://site2.com https://site3.com https://site4.com https://site5.com https://site6.com https://site7.com';
        
        // Manual check
        preg_match_all('/https?:\/\/[^\s]+/i', $body2, $matches);
        $this->line('Manual regex check found: ' . count($matches[0]) . ' links');
        
        $result2 = $service->analyze('Check these out', $body2);
        $this->line('Score: ' . $result2['score']);
        $this->line('Spam Words: ' . implode(', ', $result2['spam_words']));
        $this->line('Total Issues: ' . $result2['total_issues']);
        $this->line('Details: ' . json_encode($result2['details'], JSON_PRETTY_PRINT));
        $this->newLine();

        $this->info('=== Test 3: Special Characters ===');
        $result3 = $service->analyze('$$$ MONEY $$$', '$$$ Make money fast $$$ @#@# 100% guaranteed @#@# ***SPECIAL*** %%% DISCOUNT %%%');
        $this->line('Score: ' . $result3['score']);
        $this->line('Spam Words: ' . implode(', ', $result3['spam_words']));
        $this->line('Total Issues: ' . $result3['total_issues']);
    }
}
