<?php

namespace App\Support;

use App\Models\Enquiry;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Live figures for the admin dashboard, built from orders, payments, customers, products and enquiries.
 * "Revenue" means orders marked paid (online or cash collected).
 */
class AdminStats
{
    public const RANGES = [
        '7d' => 'Last 7 days',
        '30d' => 'Last 30 days',
        '90d' => 'Last 90 days',
        '12m' => 'Last 12 months',
    ];

    /** Donut / legend colours, in order: the site's brass, ink and warm greys. */
    public const PALETTE = ['#b59a6d', '#0c0c0d', '#d6c4a0', '#5c5a55', '#8a6d3b', '#c8c3b9', '#2a2a2e', '#8a867e'];

    public static function dashboard(): array
    {
        $paid = fn (): Builder => Order::query()->where('payment_status', 'paid');
        $customers = fn (): Builder => User::query()->where('is_admin', false);

        $sales = collect(self::RANGES)->keys()->mapWithKeys(fn ($range) => [$range => self::series($range, fn ($from, $to) => (int) $paid()->whereBetween('created_at', [$from, $to])->sum('total'))]);

        return [
            'ranges' => self::RANGES,
            'defaultRange' => '30d',
            'sales' => $sales->all(),
            'kpis' => [
                self::kpi('Total revenue', (int) $paid()->sum('total'), 'currency', 'indian-rupee', '#b59a6d', fn ($from, $to) => (int) $paid()->whereBetween('created_at', [$from, $to])->sum('total'), route('admin.payments.index')),
                self::kpi('Total orders', Order::query()->count(), 'number', 'shopping-cart', '#b59a6d', fn ($from, $to) => Order::query()->whereBetween('created_at', [$from, $to])->count(), route('admin.orders.index')),
                self::kpi('Total customers', $customers()->count(), 'number', 'users', '#b59a6d', fn ($from, $to) => $customers()->whereBetween('created_at', [$from, $to])->count(), route('admin.customers.index')),
                self::kpi('Total products', Product::query()->count(), 'number', 'package', '#b59a6d', fn ($from, $to) => Product::query()->whereBetween('created_at', [$from, $to])->count(), route('admin.products.index')),
            ],
            'statusCards' => [
                ['label' => 'Pending orders', 'value' => Order::query()->where('status', 'pending')->count(), 'icon' => 'clock', 'color' => '#b59a6d', 'url' => route('admin.orders.index', ['status' => 'pending'])],
                ['label' => 'In production', 'value' => Order::query()->whereIn('status', ['confirmed', 'printing'])->count(), 'icon' => 'settings', 'color' => '#b59a6d', 'url' => route('admin.orders.index', ['status' => 'printing'])],
                ['label' => 'Shipped', 'value' => Order::query()->where('status', 'shipped')->count(), 'icon' => 'truck', 'color' => '#b59a6d', 'url' => route('admin.orders.index', ['status' => 'shipped'])],
                ['label' => 'Delivered', 'value' => Order::query()->where('status', 'delivered')->count(), 'icon' => 'circle-check', 'color' => '#b59a6d', 'url' => route('admin.orders.index', ['status' => 'delivered'])],
                ['label' => 'New enquiries', 'value' => Enquiry::query()->where('status', 'new')->count(), 'icon' => 'inbox', 'color' => '#b59a6d', 'url' => route('admin.enquiries.index', ['status' => 'new'])],
                ['label' => 'Payment issues', 'value' => Order::query()->where('status', '!=', 'cancelled')->where('payment_method', 'razorpay')->whereIn('payment_status', ['unpaid', 'failed'])->count(), 'icon' => 'triangle-alert', 'color' => '#b59a6d', 'url' => route('admin.payments.index')],
            ],
            'categories' => self::donut(
                Product::query()->selectRaw('category, count(*) as total')->groupBy('category')->orderByDesc('total')->get()
                    ->map(fn ($row) => ['label' => Catalog::categories()[$row->category] ?? str($row->category)->headline()->toString(), 'value' => (int) $row->total])
            ),
            'orderStatuses' => self::donut(
                Order::query()->selectRaw('status, count(*) as total')->groupBy('status')->orderByDesc('total')->get()
                    ->map(fn ($row) => ['label' => Order::STATUSES[$row->status][0] ?? ucfirst($row->status), 'value' => (int) $row->total])
            ),
            'recentOrders' => Order::query()->with('items')->latest()->take(5)->get(),
            'topProducts' => OrderItem::query()
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->where('orders.status', '!=', 'cancelled')
                ->selectRaw('order_items.product_name, order_items.product_slug, max(order_items.image) as image, max(order_items.product_id) as product_id, sum(order_items.quantity) as sold, sum(order_items.line_total) as revenue')
                ->groupBy('order_items.product_name', 'order_items.product_slug')
                ->orderByDesc('sold')->orderByDesc('revenue')->take(5)->get(),
            'recentEnquiries' => Enquiry::query()->latest()->take(5)->get(),
            'newCustomers' => $customers()->latest()->take(5)
                ->withCount('orders')
                ->withSum(['orders as spent' => fn ($q) => $q->where('payment_status', 'paid')], 'total')
                ->get(),
            'activity' => self::activity(),
        ];
    }

    /** One KPI card: value, change this month vs the same days last month, and 12 daily bars. */
    private static function kpi(string $label, int $value, string $format, string $icon, string $color, Closure $between, string $url): array
    {
        $now = CarbonImmutable::now();
        $current = $between($now->startOfMonth(), $now);
        $previous = $between($now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow());

        $bars = [];
        for ($i = 11; $i >= 0; $i--) {
            $day = CarbonImmutable::today()->subDays($i);
            $bars[] = $between($day, $day->endOfDay());
        }

        return [
            'label' => $label,
            'value' => $value,
            'format' => $format,
            'icon' => $icon,
            'color' => $color,
            'url' => $url,
            'delta' => $previous ? round(($current - $previous) / $previous * 100) : ($current ? null : 0),
            'thisMonth' => $current,
            'bars' => $bars,
        ];
    }

    /** Values per day / week / month for a range: [label, value]. */
    private static function series(string $range, Closure $between): array
    {
        $today = CarbonImmutable::today();
        [$count, $unit, $format] = match ($range) {
            '7d' => [7, 'day', 'D j'],
            '30d' => [30, 'day', 'j M'],
            '90d' => [13, 'week', 'j M'],
            '12m' => [12, 'month', 'M Y'],
        };

        $points = [];
        for ($i = $count - 1; $i >= 0; $i--) {
            $start = match ($unit) {
                'day' => $today->subDays($i),
                'week' => $today->subWeeks($i)->startOfWeek(),
                'month' => $today->subMonthsNoOverflow($i)->startOfMonth(),
            };
            $end = match ($unit) {
                'day' => $start->endOfDay(),
                'week' => $start->endOfWeek(),
                'month' => $start->endOfMonth(),
            };
            $points[] = ['label' => $start->format($format), 'value' => $between($start, $end)];
        }

        return $points;
    }

    /** Donut slices with colours, percentages and SVG dash offsets (circle r=15.915 → circumference 100). */
    private static function donut($rows): array
    {
        $rows = collect($rows)->values();
        $total = $rows->sum('value');
        $offset = 0;
        $slices = $rows->map(function ($row, $i) use ($total, &$offset) {
            $share = $total ? $row['value'] / $total * 100 : 0;
            $slice = $row + ['color' => self::PALETTE[$i % count(self::PALETTE)], 'percent' => (int) round($share), 'dash' => round($share, 3), 'offset' => round(25 - $offset, 3)];
            $offset += $share;

            return $slice;
        });

        return ['total' => $total, 'slices' => $slices->all()];
    }

    /** Latest happenings across the site, newest first. */
    private static function activity(): array
    {
        $items = collect()
            ->merge(Order::query()->latest()->take(6)->get()->map(fn ($o) => ['icon' => 'shopping-cart', 'color' => '#b59a6d', 'text' => "New order {$o->number} from {$o->customer_name}", 'at' => $o->created_at, 'url' => route('admin.orders.show', $o)]))
            ->merge(User::query()->where('is_admin', false)->latest()->take(6)->get()->map(fn ($u) => ['icon' => 'user-plus', 'color' => '#b59a6d', 'text' => "New customer {$u->name} registered", 'at' => $u->created_at, 'url' => route('admin.customers.index', ['q' => $u->email])]))
            ->merge(Enquiry::query()->latest()->take(6)->get()->map(fn ($e) => ['icon' => 'inbox', 'color' => '#b59a6d', 'text' => "Enquiry from {$e->name} — {$e->subject}", 'at' => $e->created_at, 'url' => route('admin.enquiries.show', $e)]))
            ->merge(Payment::query()->where('status', 'captured')->latest('id')->take(6)->get()->map(fn ($p) => ['icon' => 'credit-card', 'color' => '#b59a6d', 'text' => 'Payment received — ₹'.number_format($p->amount), 'at' => $p->paid_at ?? $p->created_at, 'url' => route('admin.payments.show', $p)]));

        return $items->filter(fn ($i) => $i['at'])->sortByDesc('at')->take(6)->values()->all();
    }
}
