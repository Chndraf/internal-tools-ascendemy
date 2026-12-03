<?php

namespace App\Services;

use Exception;

class EmailVerificationService
{
    private $timeout = 10;
    
    /**
     * Verify single email address
     */
    public function verifyEmail($email)
    {
        $result = [
            'email' => $email,
            'is_valid_format' => false,
            'domain_exists' => false,
            'mx_records_exist' => false,
            'smtp_check' => false,
            'is_disposable' => false,
            'is_role_based' => false,
            'is_free_provider' => false,
            'score' => 0,
            'status' => 'unknown',
            'details' => [],
            'risk_level' => 'high'
        ];

        // 1. Validasi Format Email
        $formatCheck = $this->checkEmailFormat($email);
        $result['is_valid_format'] = $formatCheck['valid'];
        $result['details'][] = $formatCheck['message'];
        
        if (!$formatCheck['valid']) {
            $result['status'] = 'invalid';
            $result['risk_level'] = 'high';
            return $result;
        }
        $result['score'] += 10;

        // Parse email
        list($username, $domain) = explode('@', $email);
        $result['username'] = $username;
        $result['domain'] = $domain;

        // 2. Cek Domain Exists
        $domainCheck = $this->checkDomainExists($domain);
        $result['domain_exists'] = $domainCheck['exists'];
        $result['details'][] = $domainCheck['message'];
        
        if (!$domainCheck['exists']) {
            $result['status'] = 'invalid';
            $result['risk_level'] = 'high';
            return $result;
        }
        $result['score'] += 20;

        // 3. Cek MX Records
        $mxCheck = $this->checkMXRecords($domain);
        $result['mx_records_exist'] = $mxCheck['exists'];
        $result['mx_records'] = $mxCheck['records'] ?? [];
        $result['details'][] = $mxCheck['message'];
        
        if (!$mxCheck['exists']) {
            $result['status'] = 'invalid';
            $result['risk_level'] = 'high';
            return $result;
        }
        $result['score'] += 30;

        // 4. Cek SMTP (Mailbox Exists)
        $smtpCheck = $this->checkSMTP($email, $mxCheck['records'][0] ?? null);
        $result['smtp_check'] = $smtpCheck['valid'];
        $result['details'][] = $smtpCheck['message'];
        
        if ($smtpCheck['valid']) {
            $result['score'] += 40;
        }

        // 5. Cek Disposable Email
        $disposableCheck = $this->checkDisposableEmail($domain);
        $result['is_disposable'] = $disposableCheck['is_disposable'];
        $result['details'][] = $disposableCheck['message'];
        
        if ($disposableCheck['is_disposable']) {
            $result['score'] -= 30;
        }

        // 6. Cek Role-based Email
        $roleCheck = $this->checkRoleBasedEmail($username);
        $result['is_role_based'] = $roleCheck['is_role'];
        $result['details'][] = $roleCheck['message'];

        // 7. Cek Free Email Provider
        $freeCheck = $this->checkFreeEmailProvider($domain);
        $result['is_free_provider'] = $freeCheck['is_free'];
        $result['details'][] = $freeCheck['message'];

        // 8. Determine Final Status
        $result['score'] = max(0, min(100, $result['score']));
        
        if ($result['score'] >= 80) {
            $result['status'] = 'valid';
            $result['risk_level'] = 'low';
        } elseif ($result['score'] >= 50) {
            $result['status'] = 'risky';
            $result['risk_level'] = 'medium';
        } else {
            $result['status'] = 'invalid';
            $result['risk_level'] = 'high';
        }

        return $result;
    }

    /**
     * Bulk verify emails
     */
    public function verifyBulk($emails)
    {
        $results = [];
        $summary = [
            'total' => count($emails),
            'valid' => 0,
            'risky' => 0,
            'invalid' => 0,
            'disposable' => 0,
            'role_based' => 0
        ];

        foreach ($emails as $email) {
            $email = trim($email);
            if (empty($email)) continue;

            $result = $this->verifyEmail($email);
            $results[] = $result;

            // Update summary
            if ($result['status'] === 'valid') $summary['valid']++;
            elseif ($result['status'] === 'risky') $summary['risky']++;
            else $summary['invalid']++;

            if ($result['is_disposable']) $summary['disposable']++;
            if ($result['is_role_based']) $summary['role_based']++;
        }

        return [
            'results' => $results,
            'summary' => $summary
        ];
    }

    /**
     * Check email format
     */
    private function checkEmailFormat($email)
    {
        if (empty($email)) {
            return ['valid' => false, 'message' => '❌ Email kosong'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['valid' => false, 'message' => '❌ Format email tidak valid'];
        }

        // Additional checks
        if (!preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email)) {
            return ['valid' => false, 'message' => '❌ Format email mencurigakan'];
        }

        return ['valid' => true, 'message' => '✅ Format email valid'];
    }

    /**
     * Check if domain exists
     */
    private function checkDomainExists($domain)
    {
        if (checkdnsrr($domain, 'A') || checkdnsrr($domain, 'AAAA')) {
            return ['exists' => true, 'message' => '✅ Domain exists'];
        }

        return ['exists' => false, 'message' => '❌ Domain tidak ditemukan'];
    }

    /**
     * Check MX records
     */
    private function checkMXRecords($domain)
    {
        $mxRecords = [];
        
        if (getmxrr($domain, $mxRecords)) {
            return [
                'exists' => true, 
                'records' => $mxRecords,
                'message' => '✅ MX records ditemukan (' . count($mxRecords) . ' server)'
            ];
        }

        return ['exists' => false, 'message' => '❌ MX records tidak ditemukan'];
    }

    /**
     * Check SMTP mailbox exists (advanced)
     */
    private function checkSMTP($email, $mxHost)
    {
        // Note: SMTP verification bisa di-block oleh banyak mail server
        // Ini adalah simplified version
        
        if (empty($mxHost)) {
            return ['valid' => false, 'message' => '⚠️ Tidak dapat verifikasi SMTP'];
        }

        try {
            // Attempt to connect to MX server
            $socket = @fsockopen($mxHost, 25, $errno, $errstr, $this->timeout);
            
            if (!$socket) {
                return ['valid' => false, 'message' => '⚠️ SMTP server tidak dapat dihubungi'];
            }

            // Read greeting
            $greeting = fgets($socket, 1024);
            
            // Send HELO
            fputs($socket, "HELO " . gethostname() . "\r\n");
            $response = fgets($socket, 1024);

            // Send MAIL FROM
            fputs($socket, "MAIL FROM: <verify@" . gethostname() . ">\r\n");
            $response = fgets($socket, 1024);

            // Send RCPT TO
            fputs($socket, "RCPT TO: <{$email}>\r\n");
            $response = fgets($socket, 1024);

            // Close connection
            fputs($socket, "QUIT\r\n");
            fclose($socket);

            // Check response code
            if (strpos($response, '250') !== false || strpos($response, '251') !== false) {
                return ['valid' => true, 'message' => '✅ Mailbox terverifikasi (SMTP)'];
            } elseif (strpos($response, '550') !== false || strpos($response, '551') !== false) {
                return ['valid' => false, 'message' => '❌ Mailbox tidak ditemukan (SMTP)'];
            } else {
                return ['valid' => false, 'message' => '⚠️ SMTP verification tidak conclusive'];
            }

        } catch (Exception $e) {
            return ['valid' => false, 'message' => '⚠️ SMTP check gagal: ' . $e->getMessage()];
        }
    }

    /**
     * Check if domain is disposable/temporary email
     */
    private function checkDisposableEmail($domain)
    {
        // List of known disposable email domains
        $disposableDomains = [
            '10minutemail.com', 'guerrillamail.com', 'mailinator.com', 'tempmail.com',
            'throwaway.email', 'temp-mail.org', 'fakeinbox.com', 'trashmail.com',
            'maildrop.cc', 'yopmail.com', 'getairmail.com', 'getnada.com',
            'mohmal.com', 'sharklasers.com', 'guerrillamail.info', 'grr.la',
            'guerrillamail.biz', 'guerrillamail.de', 'spam4.me', 'tmpeml.info',
            'emkei.cf', 'armyspy.com', 'teleworm.us', 'dayrep.com', 'cuvox.de',
            'einrot.com', 'fleckens.hu', 'rhyta.com', 'superrito.com', 'mt2015.com'
        ];

        $domain = strtolower($domain);
        
        if (in_array($domain, $disposableDomains)) {
            return ['is_disposable' => true, 'message' => '⚠️ Email disposable/temporary terdeteksi'];
        }

        return ['is_disposable' => false, 'message' => '✅ Bukan email disposable'];
    }

    /**
     * Check if email is role-based (info@, admin@, support@, etc)
     */
    private function checkRoleBasedEmail($username)
    {
        $roleBased = [
            'admin', 'administrator', 'support', 'info', 'contact', 'sales', 'marketing',
            'help', 'service', 'office', 'webmaster', 'postmaster', 'hostmaster',
            'noreply', 'no-reply', 'donotreply', 'do-not-reply', 'abuse', 'billing',
            'enquiry', 'enquiries', 'feedback', 'hello', 'team', 'mail', 'hr',
            'jobs', 'career', 'careers', 'press', 'media', 'legal', 'privacy'
        ];

        $username = strtolower($username);

        if (in_array($username, $roleBased)) {
            return ['is_role' => true, 'message' => 'ℹ️ Role-based email (generic)'];
        }

        return ['is_role' => false, 'message' => '✅ Personal email'];
    }

    /**
     * Check if domain is free email provider
     */
    private function checkFreeEmailProvider($domain)
    {
        $freeProviders = [
            'gmail.com', 'yahoo.com', 'hotmail.com', 'outlook.com', 'live.com',
            'aol.com', 'icloud.com', 'mail.com', 'protonmail.com', 'zoho.com',
            'yandex.com', 'gmx.com', 'mail.ru', 'inbox.com', 'tutanota.com'
        ];

        $domain = strtolower($domain);

        if (in_array($domain, $freeProviders)) {
            return ['is_free' => true, 'message' => 'ℹ️ Free email provider'];
        }

        return ['is_free' => false, 'message' => '✅ Custom domain'];
    }

    /**
     * Get recommendation based on verification result
     */
    public function getRecommendation($result)
    {
        if ($result['status'] === 'valid') {
            return 'Email ini valid dan aman untuk digunakan dalam campaign.';
        } elseif ($result['status'] === 'risky') {
            return 'Email ini valid tapi berisiko. Pertimbangkan untuk double-opt-in.';
        } else {
            return 'Email ini tidak valid atau tidak aktif. Hapus dari list Anda.';
        }
    }
}
