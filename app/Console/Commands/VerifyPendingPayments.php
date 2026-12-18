<?php

namespace App\Console\Commands;

use App\Helpers\SafeLogger;
use App\Http\Controllers\PaymentController;
use Illuminate\Console\Command;
use Illuminate\Http\Request;

class VerifyPendingPayments extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'payments:verify-pending
                            {--order_id= : Verify one pending payment by order ID}
                            {--limit= : Maximum number of pending payments to process}';

    /**
     * The console command description.
     */
    protected $description = 'Verify pending pharmacy payments with SBI and save their latest status';

    /**
     * Execute the console command.
     */
    public function handle(PaymentController $paymentController): int
    {
        $parameters = array_filter([
            'order_id' => $this->option('order_id'),
            'limit' => $this->option('limit'),
        ], static fn ($value) => $value !== null && $value !== '');

        try {
            $response = $paymentController->getPendingPaymentDetails(
                Request::create('/api/payment/pending-payment-details', 'GET', $parameters)
            );
        } catch (\Throwable $e) {
            SafeLogger::log('error', '[Payment Cron] Pending payment verification threw exception', [
                'parameters' => $parameters,
                'message' => $e->getMessage(),
                'exception_class' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            $this->error($e->getMessage() ?: 'Pending payment verification failed.');

            return self::FAILURE;
        }

        $rawPayload = $response->getData(true);
        $payload = is_array($rawPayload) ? $rawPayload : [];
        $context = [
            'status_code' => $response->getStatusCode(),
            'total_pending' => $payload['total_pending'] ?? null,
            'processed' => $payload['processed'] ?? 0,
            'updated' => $payload['updated'] ?? 0,
            'failed' => $payload['failed'] ?? 0,
            'not_found' => $payload['not_found'] ?? 0,
            'remaining' => $payload['remaining'] ?? null,
            'message' => $payload['message'] ?? null,
        ];

        $hasError = $response->getStatusCode() >= 400
            || ! isset($payload['error'])
            || (bool) $payload['error'];

        if ($hasError) {
            SafeLogger::log('error', '[Payment Cron] Pending payment verification failed', $context);
            $this->error($payload['message'] ?? 'Pending payment verification failed.');

            return self::FAILURE;
        }

        SafeLogger::log('info', '[Payment Cron] Pending payment verification completed', $context);

        $this->info(sprintf(
            'Processed: %d, updated: %d, failed: %d, not found: %d.',
            $context['processed'],
            $context['updated'],
            $context['failed'],
            $context['not_found']
        ));

        return $context['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
