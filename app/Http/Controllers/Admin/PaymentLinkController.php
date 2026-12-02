<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enquiry;
use App\Models\PaymentLink;
use App\Support\Payments;
use App\Support\Razorpay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;
use Throwable;

/**
 * Admin → Payment links: create a Razorpay payment link for a quote, custom order
 * or advance, share it (Razorpay SMS / email, WhatsApp or copy), and track it.
 */
class PaymentLinkController extends Controller implements HasMiddleware
{
    /** Hidden unless ARTFORM_PAYMENT_LINKS=true (config artform.features.payment_links). */
    public static function middleware(): array
    {
        return [
            function ($request, $next) {
                abort_unless(config('artform.features.payment_links'), 404);

                return $next($request);
            },
        ];
    }

    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();

        return view('admin.payment-links.index', [
            'links' => PaymentLink::query()
                ->with(['enquiry', 'payments'])
                ->when(array_key_exists($status, PaymentLink::STATUSES), fn ($q) => $q->where('status', $status))
                ->latest('id')->paginate(20)->withQueryString(),
            'status' => $status,
            'counts' => PaymentLink::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'enabled' => Razorpay::enabled(),
        ]);
    }

    public function create(Request $request): View
    {
        $enquiry = $request->filled('enquiry') ? Enquiry::query()->find($request->integer('enquiry')) : null;

        return view('admin.payment-links.create', [
            'enquiry' => $enquiry,
            'enabled' => Razorpay::enabled(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['nullable', 'email', 'max:190'],
            'customer_phone' => ['nullable', 'string', 'max:30', 'regex:/^[+\d\s()-]{7,}$/'],
            'amount' => ['required', 'integer', 'min:1', 'max:5000000'],
            'description' => ['required', 'string', 'max:200'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:90'],
            'notify_sms' => ['nullable', 'boolean'],
            'notify_email' => ['nullable', 'boolean'],
            'enquiry_id' => ['nullable', 'integer', 'exists:enquiries,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! Razorpay::enabled()) {
            return back()->withInput()->with('error', 'Razorpay is not connected yet. Add the Razorpay keys to the .env file first (see Settings → Connections).');
        }

        $link = PaymentLink::query()->create([
            'amount' => $data['amount'],
            'description' => $data['description'],
            'customer_name' => $data['customer_name'],
            'customer_email' => $data['customer_email'] ?? null,
            'customer_phone' => $data['customer_phone'] ?? null,
            'enquiry_id' => $data['enquiry_id'] ?? null,
            'notes' => $data['notes'] ?? null,
            'expires_at' => isset($data['expires_in_days']) ? now()->addDays((int) $data['expires_in_days']) : null,
            'created_by' => $request->user()->id,
        ]);

        $phone = preg_replace('/\D/', '', (string) $link->customer_phone);
        try {
            $response = Razorpay::createPaymentLink(array_filter([
                'amount' => $link->amount * 100,
                'currency' => 'INR',
                'description' => $link->description,
                'reference_id' => $link->number,
                'customer' => array_filter(['name' => $link->customer_name, 'email' => $link->customer_email, 'contact' => $phone ? '+'.(strlen($phone) === 10 ? '91'.$phone : $phone) : null]),
                'notify' => ['sms' => $request->boolean('notify_sms') && $phone, 'email' => $request->boolean('notify_email') && $link->customer_email],
                'reminder_enable' => true,
                'expire_by' => $link->expires_at?->timestamp,
                'notes' => ['payment_link' => $link->number],
            ], fn ($v) => $v !== null));
        } catch (Throwable $e) {
            report($e);
            $link->delete();

            return back()->withInput()->with('error', 'Razorpay could not create the link: '.$e->getMessage());
        }

        $link->update(['razorpay_link_id' => $response['id'], 'short_url' => $response['short_url'] ?? null]);

        return redirect()->route('admin.payment-links.index')->with('status', "Payment link {$link->number} created".($request->boolean('notify_sms') || $request->boolean('notify_email') ? ' and sent to the customer by Razorpay.' : '. Copy it or send it on WhatsApp.'));
    }

    /** Check the link with Razorpay and record any payment made on it. */
    public function refresh(PaymentLink $paymentLink): RedirectResponse
    {
        if (! $paymentLink->razorpay_link_id || ! Razorpay::enabled()) {
            return back()->with('error', 'This link cannot be checked with Razorpay right now.');
        }
        try {
            $remote = Razorpay::fetchPaymentLink($paymentLink->razorpay_link_id);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Razorpay could not be reached: '.$e->getMessage());
        }

        $status = ['paid' => 'paid', 'cancelled' => 'cancelled', 'expired' => 'expired'][$remote['status'] ?? ''] ?? 'created';
        $paymentLink->update(['status' => $status, 'paid_at' => $status === 'paid' ? ($paymentLink->paid_at ?? now()) : $paymentLink->paid_at]);
        foreach ($remote['payments'] ?? [] as $payment) {
            if (! empty($payment['payment_id'])) {
                Payments::recordRazorpayById($payment['payment_id'], null, $paymentLink);
            }
        }

        return back()->with('status', "{$paymentLink->number}: {$paymentLink->status_label}.");
    }

    public function cancel(PaymentLink $paymentLink): RedirectResponse
    {
        if (! $paymentLink->isOpen()) {
            return back()->with('error', 'Only links awaiting payment can be cancelled.');
        }
        try {
            if ($paymentLink->razorpay_link_id) {
                Razorpay::cancelPaymentLink($paymentLink->razorpay_link_id);
            }
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Razorpay could not cancel the link: '.$e->getMessage());
        }
        $paymentLink->update(['status' => 'cancelled']);

        return back()->with('status', "{$paymentLink->number} cancelled — the customer can no longer pay with it.");
    }
}
