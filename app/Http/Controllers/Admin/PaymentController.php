<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin → Payments: every payment received, failed or refunded, with full details. */
class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $method = $request->string('method')->toString();
        $search = trim($request->string('q')->toString());

        $payments = Payment::query()
            ->with(['order', 'paymentLink'])
            ->when(array_key_exists($status, Payment::STATUSES), fn ($q) => $q->where('status', $status))
            ->when($method !== '', fn ($q) => $q->where('method', $method))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('razorpay_payment_id', 'like', "%{$search}%")
                ->orWhere('customer_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('contact', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhere('order_id', (int) preg_replace('/\D/', '', $search) ?: 0)))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $monthStart = now()->startOfMonth();

        return view('admin.payments.index', [
            'payments' => $payments,
            'status' => $status,
            'method' => $method,
            'search' => $search,
            'counts' => Payment::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'methods' => Payment::query()->whereNotNull('method')->distinct()->pluck('method')->sort()->values(),
            'stats' => [
                'month' => (int) Payment::query()->where('status', 'captured')->where('paid_at', '>=', $monthStart)->sum('amount'),
                'total' => (int) Payment::query()->where('status', 'captured')->sum('amount'),
                'refunded' => (int) Payment::query()->where('status', 'refunded')->sum('refunded_amount'),
                'failed' => (int) Payment::query()->where('status', 'failed')->count(),
            ],
        ]);
    }

    public function show(Payment $payment): View
    {
        return view('admin.payments.show', ['payment' => $payment->load('order.items', 'paymentLink.enquiry')]);
    }
}
