<?php

namespace App\Http\Controllers;

use App\Services\EmailVerificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class EmailVerificationController extends Controller
{
    protected $verificationService;

    public function __construct(EmailVerificationService $verificationService)
    {
        $this->verificationService = $verificationService;
    }

    /**
     * Verify single email
     */
    public function verifySingle(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $email = $request->input('email');
        $result = $this->verificationService->verifyEmail($email);
        $recommendation = $this->verificationService->getRecommendation($result);

        return response()->json([
            'success' => true,
            'result' => $result,
            'recommendation' => $recommendation
        ]);
    }

    /**
     * Verify bulk emails
     */
    public function verifyBulk(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'emails' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Parse emails (newline or comma separated)
        $emailsText = $request->input('emails');
        $emails = preg_split('/[\n,;]+/', $emailsText);
        $emails = array_filter(array_map('trim', $emails));

        // Limit to 50 emails per request
        if (count($emails) > 50) {
            return response()->json([
                'success' => false,
                'message' => 'Maximum 50 emails per batch. Found: ' . count($emails)
            ], 422);
        }

        $bulkResult = $this->verificationService->verifyBulk($emails);

        return response()->json([
            'success' => true,
            'results' => $bulkResult['results'],
            'summary' => $bulkResult['summary']
        ]);
    }

    /**
     * Export results to CSV
     */
    public function exportCSV(Request $request)
    {
        $results = $request->input('results', []);

        if (empty($results)) {
            return response()->json([
                'success' => false,
                'message' => 'No results to export'
            ], 422);
        }

        $filename = 'email_verification_' . date('Y-m-d_His') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($results) {
            $file = fopen('php://output', 'w');
            
            // Header
            fputcsv($file, [
                'Email',
                'Status',
                'Score',
                'Risk Level',
                'Valid Format',
                'Domain Exists',
                'MX Records',
                'SMTP Check',
                'Disposable',
                'Role Based',
                'Free Provider'
            ]);

            // Data
            foreach ($results as $result) {
                fputcsv($file, [
                    $result['email'],
                    $result['status'],
                    $result['score'],
                    $result['risk_level'],
                    $result['is_valid_format'] ? 'Yes' : 'No',
                    $result['domain_exists'] ? 'Yes' : 'No',
                    $result['mx_records_exist'] ? 'Yes' : 'No',
                    $result['smtp_check'] ? 'Yes' : 'No',
                    $result['is_disposable'] ? 'Yes' : 'No',
                    $result['is_role_based'] ? 'Yes' : 'No',
                    $result['is_free_provider'] ? 'Yes' : 'No'
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
