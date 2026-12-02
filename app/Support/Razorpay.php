<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Razorpay Orders API, payment signature checks and refunds.
 * Keys come from .env (RAZORPAY_KEY_ID / _KEY_SECRET / _WEBHOOK_SECRET).
 *
 * @see https://razorpay.com/docs/payments/server-integration/
 */
class Razorpay
{
    private const API = 'https://api.razorpay.com/v1';

    public static function enabled(): bool
    {
        return filled(config('services.razorpay.key_id')) && filled(config('services.razorpay.key_secret'));
    }

    public static function keyId(): ?string
    {
        return config('services.razorpay.key_id');
    }

    /** Create a Razorpay order for an amount in rupees; returns the Razorpay order id. */
    public static function createOrder(int $amountRupees, string $receipt, array $notes = []): string
    {
        $response = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
            ->acceptJson()->timeout(20)
            ->post(self::API.'/orders', [
                'amount' => $amountRupees * 100,
                'currency' => 'INR',
                'receipt' => $receipt,
                'notes' => $notes,
            ]);

        if (! $response->successful() || ! $response->json('id')) {
            throw new RuntimeException('Razorpay order could not be created: '.$response->json('error.description', $response->status()));
        }

        return $response->json('id');
    }

    /** Signature returned to the browser after checkout: HMAC-SHA256(order_id|payment_id, key secret). */
    public static function validPaymentSignature(string $orderId, string $paymentId, string $signature): bool
    {
        $secret = (string) config('services.razorpay.key_secret');

        return $secret !== '' && hash_equals(hash_hmac('sha256', $orderId.'|'.$paymentId, $secret), $signature);
    }

    /** Webhook signature: HMAC-SHA256(raw body, webhook secret). */
    public static function validWebhookSignature(string $body, ?string $signature): bool
    {
        $secret = (string) config('services.razorpay.webhook_secret');

        return $secret !== '' && $signature && hash_equals(hash_hmac('sha256', $body, $secret), $signature);
    }

    /** Full refund of a captured payment; returns the refund id. */
    public static function refund(string $paymentId, int $amountRupees, array $notes = []): string
    {
        $response = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
            ->acceptJson()->timeout(20)
            ->post(self::API."/payments/{$paymentId}/refund", ['amount' => $amountRupees * 100, 'notes' => $notes]);

        if (! $response->successful() || ! $response->json('id')) {
            throw new RuntimeException('Razorpay refund failed: '.$response->json('error.description', $response->status()));
        }

        return $response->json('id');
    }

    /** Full payment details (method, card/UPI/bank, email, phone, fee…). */
    public static function fetchPayment(string $paymentId): array
    {
        return self::get("/payments/{$paymentId}");
    }

    /**
     * Create a payment link; Razorpay can also send it to the customer by SMS / email.
     *
     * @see https://razorpay.com/docs/api/payments/payment-links/create-standard/
     */
    public static function createPaymentLink(array $data): array
    {
        $response = self::client()->post(self::API.'/payment_links', $data);
        if (! $response->successful() || ! $response->json('id')) {
            throw new RuntimeException('Razorpay payment link could not be created: '.$response->json('error.description', $response->status()));
        }

        return $response->json();
    }

    public static function fetchPaymentLink(string $linkId): array
    {
        return self::get("/payment_links/{$linkId}");
    }

    public static function cancelPaymentLink(string $linkId): array
    {
        $response = self::client()->post(self::API."/payment_links/{$linkId}/cancel");
        if (! $response->successful()) {
            throw new RuntimeException('Razorpay could not cancel the link: '.$response->json('error.description', $response->status()));
        }

        return $response->json();
    }

    private static function get(string $path): array
    {
        $response = self::client()->get(self::API.$path);
        if (! $response->successful()) {
            throw new RuntimeException('Razorpay request failed: '.$response->json('error.description', $response->status()));
        }

        return $response->json();
    }

    private static function client(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::withBasicAuth((string) config('services.razorpay.key_id'), (string) config('services.razorpay.key_secret'))->acceptJson()->timeout(20);
    }
}
