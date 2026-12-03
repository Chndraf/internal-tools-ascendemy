<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SpamCheckerTest extends TestCase
{
    /**
     * Test spam checker route is accessible
     */
    public function test_spam_checker_page_loads()
    {
        $response = $this->get('/spam-checker');
        $response->assertStatus(200);
        $response->assertSee('Email Spam Checker');
    }

    /**
     * Test 1: Clean Professional Email (Should Score HIGH)
     */
    public function test_clean_professional_email()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Monthly Newsletter - October 2026',
            'body' => 'Dear team, here is our monthly update regarding project progress. We have completed several milestones this month and are on track for our Q4 goals. Thank you for your continued dedication.'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        $this->assertGreaterThanOrEqual(80, $result['score']);
        $this->assertLessThanOrEqual(5, $result['total_issues']);
    }

    /**
     * Test 2: Obvious Spam Email (Should Score LOW)
     */
    public function test_obvious_spam_email()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'FREE MONEY!!! CLICK HERE NOW!!!',
            'body' => 'Congratulations! You are a winner! Click http://bit.ly/xxxxx NOW to claim your FREE CASH PRIZE!!! Act now! Limited time! 100% free! Dont miss this once in a lifetime opportunity!!!'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        $this->assertLessThanOrEqual(40, $result['score']);
        $this->assertGreaterThan(5, $result['total_issues']);
        $this->assertNotEmpty($result['spam_words']);
    }

    /**
     * Test 3: Shortened URL Detection
     */
    public function test_shortened_url_detection()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Check this out',
            'body' => 'Visit our website at http://bit.ly/special-offer for more information.'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        // Should detect shortened URL and penalize
        $hasURLShortened = false;
        foreach ($result['spam_words'] as $word) {
            if (stripos($word, 'URL Shortened') !== false || stripos($word, 'bit.ly') !== false) {
                $hasURLShortened = true;
                break;
            }
        }
        $this->assertTrue($hasURLShortened, 'Should detect shortened URL');
        $this->assertLessThan(100, $result['score']);
    }

    /**
     * Test 4: ALL CAPS Subject Detection
     */
    public function test_all_caps_subject()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'URGENT MEETING TODAY',
            'body' => 'Please attend the meeting scheduled for today at 2 PM.'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        $this->assertContains('Subjek Huruf Kapital', $result['spam_words']);
    }

    /**
     * Test 5: Excessive Exclamation Marks
     */
    public function test_excessive_exclamation_marks()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Amazing offer!',
            'body' => 'This is amazing!! Dont miss out!!! Act now!!!! Limited time!!!!!'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        $this->assertContains('Terlalu Banyak Tanda Seru', $result['spam_words']);
    }

    /**
     * Test 6: IP Address URL Detection
     */
    public function test_ip_address_url_detection()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Visit our site',
            'body' => 'Click here http://192.168.1.100/promo to get started.'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        $this->assertContains('Link Menggunakan IP Address', $result['spam_words']);
    }

    /**
     * Test 7: Urgency Tactics Detection
     */
    public function test_urgency_tactics_detection()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Last chance to save',
            'body' => 'Act now! Limited time offer! Hurry! This deal expires today! Urgent action required!'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        // Should detect multiple urgency phrases
        $hasUrgencyIssue = false;
        foreach ($result['spam_words'] as $word) {
            if (stripos($word, 'urgency') !== false || stripos($word, 'mendesak') !== false || stripos($word, 'tekanan') !== false) {
                $hasUrgencyIssue = true;
                break;
            }
        }
        $this->assertTrue($hasUrgencyIssue);
    }

    /**
     * Test 8: Excessive Links Detection
     */
    public function test_excessive_links_detection()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Check these out',
            'body' => 'Visit: https://site1.com https://site2.com https://site3.com https://site4.com https://site5.com https://site6.com https://site7.com'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        // Should detect excessive links (7 links > 5 threshold)
        $hasExcessiveLinks = false;
        foreach ($result['spam_words'] as $word) {
            if (stripos($word, 'Terlalu Banyak Link') !== false || stripos($word, 'Link') !== false) {
                $hasExcessiveLinks = true;
                break;
            }
        }
        $this->assertTrue($hasExcessiveLinks, 'Should detect excessive links (found ' . count($result['spam_words']) . ' issues)');
    }

    /**
     * Test 9: Short Subject Detection
     */
    public function test_short_subject()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Hi',
            'body' => 'This is a legitimate email with good content that should not be marked as spam.'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        $this->assertContains('Subjek Terlalu Pendek', $result['spam_words']);
    }

    /**
     * Test 10: Spam Keywords (Indonesian)
     */
    public function test_indonesian_spam_keywords()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Penawaran Khusus',
            'body' => 'Dapatkan uang gratis sekarang! Bertindak cepat! Waktu terbatas! Klaim hadiah Anda segera!'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        // Should detect Indonesian spam words
        $this->assertGreaterThan(3, count($result['spam_words']));
        $this->assertLessThan(70, $result['score']);
    }

    /**
     * Test 11: Multiple Email Addresses (Suspicious)
     */
    public function test_multiple_email_addresses()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Contact information',
            'body' => 'Contact us at: sales@company.com, support@company.com, info@company.com, admin@company.com, contact@company.com'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        $this->assertContains('Terlalu Banyak Email', $result['spam_words']);
    }

    /**
     * Test 12: Hidden Text Detection
     */
    public function test_hidden_text_detection()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Newsletter',
            'body' => '<p>Visible text here</p><span style="color: #fff; background: #fff;">Hidden spam keywords</span>'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        $this->assertContains('Hidden Text Terdeteksi', $result['spam_words']);
    }

    /**
     * Test 13: Response Structure Validation
     */
    public function test_response_structure()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Test Subject',
            'body' => 'Test body content.'
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'score',
            'spam_words',
            'details',
            'total_issues',
            'recommendation'
        ]);
    }

    /**
     * Test 14: Empty Input Handling
     */
    public function test_empty_input()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => '',
            'body' => ''
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        // Should return a score (probably perfect since no content to check)
        $this->assertArrayHasKey('score', $result);
    }

    /**
     * Test 15: Marketing Email (Borderline)
     */
    public function test_marketing_email_borderline()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Special Offer - Limited Time Discount',
            'body' => 'Get 50% off today! Visit our website for exclusive deals. This promotion ends soon. Thank you for being a valued customer.'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        // Should be in the "warning" range (40-79)
        $this->assertGreaterThanOrEqual(40, $result['score']);
        $this->assertLessThan(80, $result['score']);
    }

    /**
     * Test 16: Detail Results Validation
     */
    public function test_detail_results_present()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'FREE CASH!!!',
            'body' => 'Get free money now! Click http://bit.ly/xxx'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        $this->assertArrayHasKey('details', $result);
        $this->assertIsArray($result['details']);
        
        // Each detail should have required fields
        if (count($result['details']) > 0) {
            $this->assertArrayHasKey('category', $result['details'][0]);
            $this->assertArrayHasKey('found', $result['details'][0]);
            $this->assertArrayHasKey('penalty', $result['details'][0]);
            $this->assertArrayHasKey('status', $result['details'][0]);
        }
    }

    /**
     * Test 17: Recommendation Text Validation
     */
    public function test_recommendation_text()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Test',
            'body' => 'Test content'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        $this->assertArrayHasKey('recommendation', $result);
        $this->assertNotEmpty($result['recommendation']);
        $this->assertIsString($result['recommendation']);
    }

    /**
     * Test 18: Very Long Email
     */
    public function test_very_long_email()
    {
        $longBody = str_repeat('This is a very long email content. ', 500); // ~15,000 characters
        
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Long email test',
            'body' => $longBody
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        $this->assertContains('Email Terlalu Panjang', $result['spam_words']);
    }

    /**
     * Test 19: Very Short Email
     */
    public function test_very_short_email()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => 'Hi there',
            'body' => 'OK'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        $this->assertContains('Email Terlalu Pendek', $result['spam_words']);
    }

    /**
     * Test 20: Excessive Special Characters
     */
    public function test_excessive_special_characters()
    {
        $response = $this->postJson('/spam-checker/analyze', [
            'subject' => '$$$ MONEY $$$',
            'body' => '$$$ Make money fast $$$ @#@# 100% guaranteed @#@# ***SPECIAL*** %%% DISCOUNT %%%'
        ]);

        $response->assertStatus(200);
        $result = $response->json();

        // Should detect excessive special characters
        $hasExcessiveSymbols = false;
        foreach ($result['spam_words'] as $word) {
            if (stripos($word, 'Simbol') !== false || stripos($word, 'Symbol') !== false) {
                $hasExcessiveSymbols = true;
                break;
            }
        }
        $this->assertTrue($hasExcessiveSymbols, 'Should detect excessive special characters');
    }
}
