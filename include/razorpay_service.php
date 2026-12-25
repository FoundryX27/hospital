<?php
// foundryX — Razorpay Server-Side Order Creation & Signature Verification (Zero External SDK)
require_once __DIR__ . '/mail_service.php'; // reuses fx_env()

function rzp_key_id(): string {
    return fx_env('RAZORPAY_KEY_ID', '');
}

function rzp_key_secret(): string {
    return fx_env('RAZORPAY_KEY_SECRET', '');
}

function rzp_is_configured(): bool {
    return rzp_key_id() !== '' && rzp_key_secret() !== '';
}

function rzp_create_order(int $amountPaise, string $receipt, array $notes = []): array {
    if (!rzp_is_configured()) {
        throw new RuntimeException('Razorpay credentials are not configured in .env.');
    }
    if ($amountPaise < 100) {
        throw new RuntimeException('Amount must be at least ₹1.00 (100 paise).');
    }

    $payload = json_encode([
        'amount' => $amountPaise,
        'currency' => 'INR',
        'receipt' => substr($receipt, 0, 40),
        'notes' => $notes,
    ]);

    $ch = curl_init('https://api.razorpay.com/v1/orders');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_USERPWD => rzp_key_id() . ':' . rzp_key_secret(),
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT => 20,
    ]);

    $body = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err) {
        throw new RuntimeException('Razorpay network error: ' . $err);
    }

    $data = json_decode((string)$body, true);
    if ($httpCode < 200 || $httpCode >= 300 || empty($data['id'])) {
        $msg = $data['error']['description'] ?? ('HTTP ' . $httpCode);
        throw new RuntimeException('Razorpay order creation failed: ' . $msg);
    }

    return $data;
}

function rzp_verify_signature(string $orderId, string $paymentId, string $signature): bool {
    if (!rzp_is_configured() || $orderId === '' || $paymentId === '' || $signature === '') {
        return false;
    }
    $expected = hash_hmac('sha256', $orderId . '|' . $paymentId, rzp_key_secret());
    return hash_equals($expected, $signature);
}
