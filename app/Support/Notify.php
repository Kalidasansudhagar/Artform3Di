<?php

namespace App\Support;

use App\Mail\SiteMail;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\User;
use App\Notifications\CustomerUpdate;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends site emails. Mail problems are logged, never shown to the customer —
 * the order or enquiry is already saved in the admin panel.
 */
class Notify
{
    public static function businessAddress(): ?string
    {
        return config('artform.notify.email') ?: config('artform.contact.email');
    }

    /** New order (cash on delivery) or successful online payment. */
    public static function orderPlaced(Order $order): void
    {
        $order->loadMissing('items');
        self::customer($order->user, $order->payment_status === 'paid' ? "Payment received — order {$order->number}" : "Order {$order->number} placed",
            $order->payment_status === 'paid'
                ? 'We’ve received your payment of '.Order::money($order->total).'. We’ll keep you posted as your order is made.'
                : 'Thank you! We’ll confirm your order shortly. Payment: '.$order->payment_label.'.',
            route('account.orders.show', $order), $order->payment_status === 'paid' ? 'credit-card' : 'package');
        self::send($order->customer_email, new SiteMail('order-placed', "Order {$order->number} received — Artform 3Di", ['order' => $order]));
        self::send(self::businessAddress(), new SiteMail('order-alert', "New order {$order->number} — ".Order::money($order->total), ['order' => $order], $order->customer_email));
    }

    /** In-app update for a status change (always) — the email is sent by orderStatus(). */
    public static function orderStatusInApp(Order $order): void
    {
        [$title, $body, $icon] = match (true) {
            $order->payment_status === 'refunded' => ["Refund processed — {$order->number}", 'Your refund of '.Order::money($order->total).' has been sent to the original payment method. It usually arrives in 5–7 working days.', 'rotate-ccw'],
            $order->status === 'confirmed' => ["Order {$order->number} confirmed", 'Your order is confirmed and will go into production soon.', 'circle-check'],
            $order->status === 'printing' => ["Order {$order->number} is being made", 'Your order is now being 3D printed and finished.', 'printer'],
            $order->status === 'shipped' => ["Order {$order->number} shipped", 'Your order is on its way. We’ll share courier details with you.', 'truck'],
            $order->status === 'delivered' => ["Order {$order->number} delivered", 'Your order has been delivered. We hope you love it!', 'package'],
            $order->status === 'cancelled' => ["Order {$order->number} cancelled", 'Your order has been cancelled.'.($order->payment_status === 'paid' ? ' Any refund will be confirmed separately.' : ''), 'circle-x'],
            default => ["Order {$order->number} updated", "Your order status is now {$order->status_label}.", 'package'],
        };
        self::customer($order->user, $title, $body, route('account.orders.show', $order), $icon);
    }

    public static function paymentFailed(Order $order): void
    {
        self::customer($order->user, "Payment not completed — {$order->number}", 'Your payment did not go through. You can try again from your order page.', route('account.orders.show', $order), 'credit-card');
    }

    /** Quote request moved on by the studio (Admin → Enquiries). */
    public static function enquiryStatus(Enquiry $enquiry): void
    {
        $user = User::query()->where('email', $enquiry->email)->where('is_admin', false)->first();
        self::customer($user, "Quote request: {$enquiry->customer_status}", "Your {$enquiry->subject} request is now “{$enquiry->customer_status}”.".($enquiry->status === 'quoted' ? ' Please check your email or WhatsApp for the quotation.' : ''), route('account').'#quotes', 'file-text');
    }

    /** The studio replied to a quote request (the reply itself goes by email). */
    public static function enquiryReplied(Enquiry $enquiry): void
    {
        $user = User::query()->where('email', $enquiry->email)->where('is_admin', false)->first();
        self::customer($user, "New reply about your {$enquiry->subject} request", 'We’ve emailed you a reply. You can also see it in My quotes.', route('account').'#quotes', 'mail');
    }

    public static function cancellationReceived(Order $order): void
    {
        self::customer($order->user, "Cancellation requested — {$order->number}", 'We’ve received your cancellation request and will confirm it shortly.', route('account.orders.show', $order), 'clock');
    }

    /** Save an in-app notification for a customer (no-op for guests, admins or missing accounts). */
    public static function customer(?User $user, string $title, string $body, ?string $url = null, string $icon = 'bell'): void
    {
        if (! $user || $user->is_admin) {
            return;
        }
        try {
            $user->notify(new CustomerUpdate($title, $body, $url, $icon));
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function orderStatus(Order $order): void
    {
        self::send($order->customer_email, new SiteMail('order-status', "Order {$order->number}: {$order->status_label} — Artform 3Di", ['order' => $order]));
    }

    public static function cancellationRequested(Order $order): void
    {
        self::send(self::businessAddress(), new SiteMail('order-cancellation', "Cancellation requested for {$order->number}", ['order' => $order], $order->customer_email));
    }

    public static function enquiry(Enquiry $enquiry): void
    {
        self::send(self::businessAddress(), new SiteMail('enquiry-alert', "New enquiry: {$enquiry->subject} — {$enquiry->name}", ['enquiry' => $enquiry], $enquiry->email));
        self::send($enquiry->email, new SiteMail('enquiry-received', 'We have received your enquiry — Artform 3Di', ['enquiry' => $enquiry]));
    }

    private static function send(?string $to, SiteMail $mail): void
    {
        if (! $to) {
            return;
        }
        try {
            Mail::to($to)->send($mail);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
