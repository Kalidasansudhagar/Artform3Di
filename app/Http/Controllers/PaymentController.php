<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\PaymentLink;
use App\Support\Payments;
use App\Support\Notify;
use App\Support\Razorpay;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

/**
 * Razorpay payment flow:
 *  1. pay()     — creates (or reuses) a Razorpay order and opens Razorpay Checkout.
 *  2. verify()  — the browser posts the payment ids; the signature is checked on the server.
 *  3. failed()  — records a failed attempt (the customer can retry from the order page).
 *  4. webhook() — Razorpay's server-to-server events; verified, de-duplicated and idempotent,
 *                 so the order is marked paid even if the browser never returns.
 */
class PaymentController extends Controller
{
    public function pay(Request $request, Order $order): View|RedirectResponse
    {
        $this->authorizeOwner($request, $order);
        if (! $order->needsPayment()) {
            return redirect()->route('account.orders.show', $order);
        }
        if (! Razorpay::enabled()) {
            return redirect()->route('account.orders.show', $order)->with('payment_error', 'Online payment is not available right now. Please contact us to complete your order.');
        }

        if (! $order->razorpay_order_id) {
            try {
                $order->update(['razorpay_order_id' => Razorpay::createOrder($order->total, $order->number, ['order_id' => (string) $order->id])]);
            } catch (Throwable $e) {
                report($e);

                return redirect()->route('account.orders.show', $order)->with('payment_error', 'We could not start the payment. Please try again in a moment.');
            }
        }

        return view('frontend.pay', ['order' => $order->load('items'), 'keyId' => Razorpay::keyId()]);
    }

    public function verify(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOwner($request, $order);
        $data = $request->validate([
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:200'],
        ]);

        $valid = $data['razorpay_order_id'] === $order->razorpay_order_id
            && Razorpay::validPaymentSignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature']);

        if (! $valid) {
            if ($order->payment_status === 'unpaid') {
                $order->update(['payment_status' => 'failed']);
            }

            return redirect()->route('account.orders.show', $order)->with('payment_error', 'We could not verify this payment. If money was deducted, it will be confirmed automatically or refunded — please contact us.');
        }

        if ($order->markPaid($data['razorpay_payment_id'])) {
            Notify::orderPlaced($order);
        }
        Payments::recordRazorpayById($data['razorpay_payment_id'], $order);

        return redirect()->route('account.orders.show', $order)->with('placed', true);
    }

    public function failed(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOwner($request, $order);
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:300'],
            'payment_id' => ['nullable', 'string', 'max:100', 'regex:/^pay_[A-Za-z0-9]+$/'],
        ]);
        $reason = trim(strip_tags((string) ($data['reason'] ?? '')));

        if ($order->payment_status === 'unpaid') {
            $order->update(['payment_status' => 'failed']);
            Notify::paymentFailed($order);
        }

        // Keep the failed attempt in Admin → Payments with Razorpay's reason (details are filled in from Razorpay when available).
        // Only when Razorpay confirms that payment belongs to this order (the browser's payment id is not trusted).
        if (! empty($data['payment_id']) && $order->razorpay_order_id && Razorpay::enabled()) {
            try {
                $entity = Razorpay::fetchPayment($data['payment_id']);
                if (($entity['order_id'] ?? null) === $order->razorpay_order_id) {
                    Payments::recordRazorpay($entity, $order);
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        $message = $reason !== ''
            ? "The payment was not completed: {$reason} You can try again below, or use another card, UPI or bank."
            : 'The payment was not completed. You can try again below.';

        return redirect()->route('account.orders.show', $order)->with('payment_error', $message);
    }

    public function webhook(Request $request): JsonResponse
    {
        $body = $request->getContent();
        if (! Razorpay::validWebhookSignature($body, $request->header('X-Razorpay-Signature'))) {
            return response()->json(['status' => 'invalid signature'], 400);
        }

        $payload = json_decode($body, true) ?: [];
        $event = (string) ($payload['event'] ?? '');
        $eventId = $request->header('X-Razorpay-Event-Id') ?: hash('sha256', $body);

        // Razorpay may deliver the same event more than once: handle each event id only once.
        // The event is saved and processed in one transaction, so if processing fails the event is
        // not marked as handled and Razorpay's retry is processed properly.
        try {
            return DB::transaction(function () use ($eventId, $event, $body, $payload) {
                DB::table('payment_events')->insert([
                    'event_id' => $eventId, 'type' => $event, 'payload' => $body, 'created_at' => now(), 'updated_at' => now(),
                ]);

                return $this->handleEvent($event, $payload);
            });
        } catch (UniqueConstraintViolationException) {
            return response()->json(['status' => 'duplicate']);
        }
    }

    private function handleEvent(string $event, array $payload): JsonResponse
    {
        $payment = $payload['payload']['payment']['entity'] ?? [];
        $razorpayOrderId = $payment['order_id'] ?? ($payload['payload']['order']['entity']['id'] ?? null);
        $order = $razorpayOrderId ? Order::query()->where('razorpay_order_id', $razorpayOrderId)->first() : null;

        // Never accept a payment whose amount differs from the order total.
        if ($order && in_array($event, ['payment.captured', 'order.paid'], true) && isset($payment['amount']) && (int) $payment['amount'] !== $order->total * 100) {
            report(new \RuntimeException("Razorpay amount mismatch for order {$order->number}: paid {$payment['amount']}, expected ".($order->total * 100)));

            return response()->json(['status' => 'amount mismatch']);
        }

        if ($order) {
            match ($event) {
                'payment.captured', 'order.paid' => $order->markPaid($payment['id'] ?? null) && Notify::orderPlaced($order),
                'payment.failed' => $order->payment_status === 'unpaid' ? $order->update(['payment_status' => 'failed']) && Notify::paymentFailed($order) : null,
                default => null,
            };
        }

        // Payment links sent from Admin → Payment links.
        $linkEntity = $payload['payload']['payment_link']['entity'] ?? null;
        $link = $linkEntity ? PaymentLink::query()->where('razorpay_link_id', $linkEntity['id'] ?? '-')->first() : null;
        if ($link) {
            $status = ['paid' => 'paid', 'cancelled' => 'cancelled', 'expired' => 'expired'][$linkEntity['status'] ?? ''] ?? null;
            if ($status && $link->status !== 'paid') {
                $link->update(['status' => $status, 'paid_at' => $status === 'paid' ? now() : $link->paid_at]);
            }
        }

        // Every payment event is kept for Admin → Payments.
        if (in_array($event, ['payment.captured', 'payment.failed', 'order.paid', 'payment_link.paid'], true) && $payment) {
            Payments::recordRazorpay($payment, $order, $link);
        }

        if ($event === 'refund.processed') {
            $refund = $payload['payload']['refund']['entity'] ?? [];
            Order::query()->where('razorpay_payment_id', $refund['payment_id'] ?? '-')->update(['payment_status' => 'refunded', 'refund_id' => $refund['id'] ?? null]);
            Payments::markRefunded($refund['payment_id'] ?? '-', $refund['id'] ?? null, intdiv((int) ($refund['amount'] ?? 0), 100));
        }

        return response()->json(['status' => 'ok']);
    }

    private function authorizeOwner(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
