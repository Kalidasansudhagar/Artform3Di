<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Support\Notify;
use App\Support\Payments;
use App\Support\Razorpay;
use Illuminate\Validation\Rule;
use Throwable;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->string('status')->toString();
        $search = trim($request->string('q')->toString());

        $orders = Order::query()
            ->withCount('items')
            ->withSum('items as units', 'quantity')
            ->when(array_key_exists($status, Order::STATUSES), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('customer_name', 'like', "%{$search}%")
                ->orWhere('customer_email', 'like', "%{$search}%")
                ->orWhere('customer_phone', 'like', "%{$search}%")
                ->orWhere('id', (int) preg_replace('/\D/', '', $search) ?: 0)))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'status' => $status,
            'search' => $search,
            'counts' => Order::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', ['order' => $order->load('items', 'user', 'payments')]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUSES))],
            'payment_status' => ['nullable', Rule::in(array_keys(Order::PAYMENT_STATUSES))],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
            'notify' => ['nullable', 'boolean'],
        ]);

        $statusChanged = $data['status'] !== $order->status;
        $order->update([
            'status' => $data['status'],
            'payment_status' => $data['payment_status'] ?? $order->payment_status,
            'admin_notes' => $data['admin_notes'] ?? null,
            'paid_at' => ($data['payment_status'] ?? null) === 'paid' && ! $order->paid_at ? now() : $order->paid_at,
        ]);

        // Cash collected on delivery is recorded in Admin → Payments.
        if ($order->payment_status === 'paid' && $order->payment_method !== 'razorpay') {
            Payments::recordCash($order);
        }

        if ($statusChanged) {
            Notify::orderStatusInApp($order);
        }

        if ($statusChanged && $request->boolean('notify')) {
            Notify::orderStatus($order);
        }

        return back()->with('status', "Order {$order->number} updated.".($statusChanged && $request->boolean('notify') ? ' The customer has been emailed.' : ''));
    }

    /**
     * Cancel and refund. Razorpay payments are refunded through the Razorpay API;
     * other payments are marked refunded after you have refunded them yourself.
     */
    public function refund(Request $request, Order $order): RedirectResponse
    {
        if ($order->payment_status !== 'paid') {
            return back()->with('error', 'Only paid orders can be refunded.');
        }

        if ($order->payment_method === 'razorpay' && $order->razorpay_payment_id) {
            if (! Razorpay::enabled()) {
                return back()->with('error', 'Razorpay keys are not set, so the refund cannot be sent. Refund it from the Razorpay dashboard instead.');
            }
            try {
                $refundId = Razorpay::refund($order->razorpay_payment_id, $order->total, ['order' => $order->number]);
            } catch (Throwable $e) {
                report($e);

                return back()->with('error', 'Razorpay could not process the refund: '.$e->getMessage());
            }
            $order->update(['refund_id' => $refundId]);
        }

        $order->update(['payment_status' => 'refunded', 'status' => 'cancelled']);
        Notify::orderStatusInApp($order);
        Payments::markRefunded($order->razorpay_payment_id, $order->refund_id, $order->total, $order);
        Notify::orderStatus($order);

        return back()->with('status', "Order {$order->number} cancelled and refunded. The customer has been emailed.");
    }
}
