<?php

namespace App\Http\Controllers;

use App\Services\PaymentService;
use App\Services\WithdrawalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use MarzPay\Laravel\Facades\MarzPay; // Your MarzPay SDK facade

class PaymentWebhookController extends Controller
{
    public function __construct(
        private PaymentService $payments,
        private WithdrawalService $withdrawals
    ) {}

    public function handle(Request $request)
    {
        // 1. Extract the reference from the webhook payload.
        //    MarzPay's payload structure is typically:
        //    { "event_type": "collection.completed", "transaction": { "reference": "..." } }
        //    or the payload may be wrapped in "data".
        $payload = $request->all();
        $inner = $payload['data'] ?? $payload;
        $reference = $inner['transaction']['reference'] ?? null;

        if (! $reference) {
            Log::warning('MarzPay webhook: missing reference', ['payload' => $payload]);
            return response()->json(['message' => 'Missing reference'], 400);
        }

        // 2. SERVER-SIDE RE-VERIFICATION (the secure approach for MarzPay).
        //    Do NOT trust the payload. Query MarzPay to get the real status.
        try {
            $transaction = MarzPay::transactions()->get($reference);

            // The SDK response might be wrapped in 'data'. Adjust if your SDK differs.
            $status = $transaction['status'] ?? $transaction['data']['status'] ?? null;

            if ($status === null) {
                Log::warning('MarzPay re-verification: no status returned', [
                    'reference' => $reference,
                    'response' => $transaction,
                ]);
                return response()->json(['message' => 'Verification failed'], 500);
            }

            // Re-build a normalized payload that PaymentService expects.
            $verifiedPayload = [
                'transaction' => [
                    'reference' => $reference,
                    'status'    => $status, // e.g., 'successful', 'completed', 'failed'
                ],
                'event_type' => $status === 'successful' || $status === 'completed'
                    ? 'collection.completed'
                    : 'collection.failed',
            ];

            // 3. Pass the verified data to your existing PaymentService.
            $this->payments->handleWebhook($verifiedPayload);
            $this->withdrawals->handleWebhook($verifiedPayload);

            Log::info('MarzPay webhook processed', [
                'reference' => $reference,
                'verified_status' => $status,
            ]);

            return response()->json(['message' => 'Received']);
        } catch (\Throwable $e) {
            // If the re-query fails, do NOT mark anything as paid.
            Log::error('MarzPay webhook re-verification failed', [
                'reference' => $reference,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['message' => 'Verification error'], 500);
        }
    }
}
