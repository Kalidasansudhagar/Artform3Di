<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Cart;
use App\Support\Shipping;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $items = Cart::items();
        $subtotal = Cart::subtotal($items);

        return view('frontend.cart', [
            'items' => $items,
            'subtotal' => $subtotal,
            'shipping' => Shipping::fee($subtotal),
        ]);
    }

    /** Add to bag (and Buy Now, which then goes straight to checkout). */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'slug' => ['required', 'string'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.Cart::MAX_QTY],
            'options' => ['nullable', 'array'],
            'options.*' => ['nullable', 'string', 'max:120'],
        ]);

        $product = Product::query()->where('is_active', true)->where('slug', $data['slug'])->first();
        if (! $product) {
            throw ValidationException::withMessages(['slug' => 'This piece is no longer available.']);
        }
        if (! $product->is_buyable) {
            throw ValidationException::withMessages(['slug' => 'This piece is made to order — please request a quote for customisation.']);
        }

        $resolved = $product->resolveOptions($data['options'] ?? []);
        if (! $resolved) {
            $missing = collect($product->variantGroups())->pluck('name')->implode(', ');
            throw ValidationException::withMessages(['options' => "Please choose {$missing}."]);
        }

        Cart::add($product, (int) ($data['quantity'] ?? 1), $resolved[0]);

        if ($request->expectsJson()) {
            return response()->json(['count' => Cart::count(), 'message' => "“{$product->name}” added to your bag."]);
        }

        return redirect()->route('cart.index')->with('notice', "“{$product->name}” added to your bag.");
    }

    public function update(Request $request, string $line): RedirectResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:'.Cart::MAX_QTY]]);
        Cart::update($line, (int) $data['quantity']);

        return redirect()->route('cart.index');
    }

    public function destroy(string $line): RedirectResponse
    {
        Cart::remove($line);

        return redirect()->route('cart.index')->with('notice', 'Removed from your bag.');
    }
}
