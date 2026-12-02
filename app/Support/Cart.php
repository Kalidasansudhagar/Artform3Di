<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Shopping bag kept in the session as lines keyed by product + chosen options:
 * [key => ['id' => product id, 'qty' => int, 'options' => [group => value]]].
 *
 * Prices, variants and availability are always read from the database, so admin
 * changes apply to bags straight away; lines that can no longer be bought
 * (hidden, deleted, made quote-only, or an option removed) drop out.
 */
class Cart
{
    public const MAX_QTY = 20;

    private const KEY = 'cart.lines';

    /** @return array<string, array{id: int, qty: int, options: array<string, string>}> */
    public static function lines(): array
    {
        return session(self::KEY, []);
    }

    public static function key(int $productId, array $options): string
    {
        ksort($options);

        return $productId.'-'.substr(md5(json_encode($options)), 0, 8);
    }

    /** @param  array<string, string>  $options  Resolved options (see Product::resolveOptions). */
    public static function add(Product $product, int $quantity, array $options = []): void
    {
        $lines = self::lines();
        $key = self::key($product->id, $options);
        $lines[$key] = [
            'id' => $product->id,
            'qty' => min(self::MAX_QTY, ($lines[$key]['qty'] ?? 0) + max(1, $quantity)),
            'options' => $options,
        ];
        session([self::KEY => $lines]);
    }

    public static function update(string $key, int $quantity): void
    {
        $lines = self::lines();
        if ($quantity < 1) {
            unset($lines[$key]);
        } elseif (isset($lines[$key])) {
            $lines[$key]['qty'] = min(self::MAX_QTY, $quantity);
        }
        session([self::KEY => $lines]);
    }

    public static function remove(string $key): void
    {
        self::update($key, 0);
    }

    public static function clear(): void
    {
        session()->forget(self::KEY);
    }

    /**
     * @return Collection<int, array{key: string, id: int, product: array, options: array, quantity: int, unit_price: int, line_total: int}>
     */
    public static function items(): Collection
    {
        $lines = self::lines();
        if (! $lines) {
            return collect();
        }

        $products = Product::query()->whereKey(array_unique(array_column($lines, 'id')))->where('is_active', true)->get()->keyBy('id');

        $items = collect($lines)->map(function ($line, $key) use ($products) {
            $product = $products[$line['id']] ?? null;
            if (! $product || ! $product->is_buyable) {
                return null;
            }
            $resolved = $product->resolveOptions($line['options']);
            if (! $resolved) {
                return null;
            }
            [$options, $extra] = $resolved;
            $unit = $product->price + $extra;

            return [
                'key' => $key,
                'id' => $product->id,
                'product' => $product->toCatalogArray(),
                'options' => $options,
                'quantity' => (int) $line['qty'],
                'unit_price' => $unit,
                'line_total' => $unit * (int) $line['qty'],
            ];
        })->filter()->values();

        if ($items->count() !== count($lines)) {
            session([self::KEY => $items->mapWithKeys(fn ($i) => [$i['key'] => ['id' => $i['id'], 'qty' => $i['quantity'], 'options' => $i['options']]])->all()]);
        }

        return $items;
    }

    public static function count(): int
    {
        return array_sum(array_column(self::lines(), 'qty'));
    }

    public static function subtotal(?Collection $items = null): int
    {
        return ($items ?? self::items())->sum('line_total');
    }
}
