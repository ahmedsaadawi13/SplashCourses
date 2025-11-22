// FILE: /app/helpers/PaymentHelper.php
<?php

class PaymentHelper
{
    private $logFile;

    public function __construct()
    {
        $this->logFile = __DIR__ . '/../../storage/logs/payments_log.txt';

        $logDir = dirname($this->logFile);
        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
    }

    public function processPayment($amount, $currency, $method, $cardDetails = [])
    {
        // In a real application, integrate with payment gateways like:
        // - Stripe
        // - PayPal
        // - Braintree
        // - Square

        // Simulate payment processing
        $transactionId = 'TXN-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 10));

        // Log payment
        $logEntry = [
            'timestamp' => date('Y-m-d H:i:s'),
            'transaction_id' => $transactionId,
            'amount' => $amount,
            'currency' => $currency,
            'method' => $method,
            'status' => 'success'
        ];

        $logText = "\n" . str_repeat('=', 80) . "\n";
        $logText .= "Payment Log Entry - " . $logEntry['timestamp'] . "\n";
        $logText .= str_repeat('-', 80) . "\n";
        $logText .= "Transaction ID: " . $logEntry['transaction_id'] . "\n";
        $logText .= "Amount: {$logEntry['amount']} {$logEntry['currency']}\n";
        $logText .= "Method: {$logEntry['method']}\n";
        $logText .= "Status: {$logEntry['status']}\n";
        $logText .= str_repeat('=', 80) . "\n";

        file_put_contents($this->logFile, $logText, FILE_APPEND);

        // Simulate 95% success rate
        if (rand(1, 100) <= 95) {
            return [
                'success' => true,
                'transaction_id' => $transactionId,
                'message' => 'Payment processed successfully'
            ];
        } else {
            return [
                'success' => false,
                'message' => 'Payment declined. Please try again or use a different payment method.'
            ];
        }
    }

    public function createCheckoutSession($items, $studentEmail, $successUrl, $cancelUrl)
    {
        // In a real application, create a checkout session with Stripe or similar
        // For now, return a simulated session

        $sessionId = 'CS-' . uniqid();

        return [
            'success' => true,
            'session_id' => $sessionId,
            'checkout_url' => '/checkout/' . $sessionId
        ];
    }

    public function refund($transactionId, $amount, $reason = '')
    {
        // Simulate refund processing

        $logText = "\n" . str_repeat('=', 80) . "\n";
        $logText .= "Refund Log Entry - " . date('Y-m-d H:i:s') . "\n";
        $logText .= str_repeat('-', 80) . "\n";
        $logText .= "Original Transaction ID: {$transactionId}\n";
        $logText .= "Refund Amount: {$amount}\n";
        $logText .= "Reason: {$reason}\n";
        $logText .= "Status: success\n";
        $logText .= str_repeat('=', 80) . "\n";

        file_put_contents($this->logFile, $logText, FILE_APPEND);

        return [
            'success' => true,
            'refund_id' => 'RFD-' . uniqid(),
            'message' => 'Refund processed successfully'
        ];
    }

    public function calculateAffiliateCommission($amount, $affiliate)
    {
        if ($affiliate['commission_type'] === 'percent') {
            return round($amount * ($affiliate['commission_value'] / 100), 2);
        } else {
            return $affiliate['commission_value'];
        }
    }
}
