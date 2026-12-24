<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Cart;
use App\Support\Notify;
use App\Support\Razorpay;
use App\Support\Shipping;
use App\Support\Shipping\ShippingDestination;
use App\Support\Shipping\ShippingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Checkout for signed-in customers: online payment through Razorpay (when keys
 * are set) and/or cash on delivery (Admin → Settings → Shop & delivery).
 */
class CheckoutController extends Controller
{
    /** Payment methods offered right now. Cash on delivery is the fallback when Razorpay is not configured. */
    public static function paymentMethods(): array
    {
        $methods = [];
        if (Razorpay::enabled()) {
            $methods['razorpay'] = 'Pay online — UPI, cards, net banking or wallets (Razorpay)';
        }
        if (Shipping::codEnabled() || ! $methods) {
            $methods['cod'] = 'Cash on delivery';
        }

        return $methods;
    }

    public function create(Request $request): View|RedirectResponse
    {
        $items = Cart::items();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index');
        }

        $user = $request->user();
        $lastOrder = $user->orders()->first();
        $subtotal = Cart::subtotal($items);

        $address = $user->address ?? $lastOrder?->shipping_address ?? ['full_name' => $user->name, 'phone' => $user->phone];

        return view('frontend.checkout', [
            'items' => $items,
            'subtotal' => $subtotal,
            'shippingQuote' => Shipping::quote($subtotal, $address)->toArray(),
            'methods' => self::paymentMethods(),
            'address' => $address,
            'savedAddresses' => $user->savedAddresses(),
        ]);
    }

    /** Live shipping price for the address typed at checkout (same calculation as placing the order). */
    public function quote(Request $request): JsonResponse
    {
        $data = $request->validate([
            'postcode' => ['nullable', 'string', 'max:10'],
            'city' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
        ]);
        $subtotal = Cart::subtotal(Cart::items());
        $quote = app(ShippingService::class)->quote($subtotal, ShippingDestination::fromArray($data));

        return response()->json($quote->toArray() + ['subtotal' => $subtotal, 'total' => $subtotal + $quote->amount()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $items = Cart::items();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('notice', 'Your bag is empty.');
        }

        $address = AccountController::validateAddress($request);
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(self::paymentMethods()))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $subtotal = Cart::subtotal($items);
        // Priced again on the server from the address (never from the browser), and saved on the order.
        $destination = ShippingDestination::fromArray($address);
        $quote = app(ShippingService::class)->quote($subtotal, $destination);
        $shipping = $quote->amount();

        $order = DB::transaction(function () use ($user, $items, $address, $data, $subtotal, $shipping, $quote, $destination) {
            $order = Order::query()->create([
                'user_id' => $user->id,
                'status' => 'pending',
                'payment_method' => $data['payment_method'],
                'payment_status' => 'unpaid',
                'subtotal' => $subtotal,
                ...$quote->toOrderAttributes($destination),
                'total' => $subtotal + $shipping,
                'customer_name' => $address['full_name'],
                'customer_email' => $user->email,
                'customer_phone' => $address['phone'],
                'shipping_address' => $address,
                'notes' => $data['notes'] ?? null,
            ]);

            $order->items()->createMany($items->map(fn ($line) => [
                'product_id' => $line['id'],
                'product_name' => $line['product']['name'],
                'product_slug' => $line['product']['slug'],
                'image' => $line['product']['image'],
                'options' => $line['options'] ?: null,
                'unit_price' => $line['unit_price'],
                'quantity' => $line['quantity'],
                'line_total' => $line['line_total'],
            ])->all());

            return $order;
        });

        // Remember the address for next time.
        $user->rememberAddress($address);
        if (! $user->phone) {
            $user->update(['phone' => $address['phone']]);
        }
        Cart::clear();

        if ($order->payment_method === 'razorpay') {
            return redirect()->route('checkout.pay', $order);
        }

        Notify::orderPlaced($order);

        return redirect()->route('account.orders.show', $order)->with('placed', true);
    }
}
