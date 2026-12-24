<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShippingRule;
use App\Support\IndianStates;
use App\Support\Shipping\ShippingDestination;
use App\Support\Shipping\ShippingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin → Shipping rules: the list (with the "Test an address" box), add/edit, enable/disable and delete.
 * Validation stops the mistakes that would silently break pricing.
 */
class ShippingRuleController extends Controller
{
    public function index(Request $request, ShippingService $shipping): View
    {
        $test = null;
        $testInput = $request->only(['test_pincode', 'test_city', 'test_state', 'test_amount']);
        if ($request->filled('test_pincode') || $request->filled('test_city') || $request->filled('test_state')) {
            $destination = ShippingDestination::fromArray([
                'pincode' => $request->string('test_pincode')->toString(),
                'city' => $request->string('test_city')->toString(),
                'state' => $request->string('test_state')->toString(),
            ]);
            $test = $shipping->quote(max(0, (float) $request->input('test_amount', 0)), $destination);
        }

        return view('admin.shipping-rules.index', [
            'rules' => ShippingRule::query()->inPriorityOrder()->get(),
            'test' => $test,
            'testInput' => $testInput,
            'defaultFee' => ShippingService::defaultFee(),
            'defaultThreshold' => ShippingService::defaultThreshold(),
            'freeOn' => ShippingService::freeShippingOn(),
        ]);
    }

    public function create(): View
    {
        return view('admin.shipping-rules.form', ['rule' => new ShippingRule([
            'rule_type' => 'city',
            'status' => 'active',
            'priority' => (int) ShippingRule::max('priority') + 1,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $rule = ShippingRule::query()->create($this->validated($request));

        return redirect()->route('admin.shipping-rules.index')->with('status', "“{$rule->name}” added.");
    }

    public function edit(ShippingRule $shippingRule): View
    {
        return view('admin.shipping-rules.form', ['rule' => $shippingRule]);
    }

    public function update(Request $request, ShippingRule $shippingRule): RedirectResponse
    {
        $shippingRule->update($this->validated($request, $shippingRule));

        return redirect()->route('admin.shipping-rules.index')->with('status', "“{$shippingRule->name}” saved.");
    }

    /** Enable / disable. Enabling refuses a rule with no values. */
    public function toggle(ShippingRule $shippingRule): RedirectResponse
    {
        if (! $shippingRule->isActive() && $shippingRule->valueList() === []) {
            return back()->with('error', "“{$shippingRule->name}” has no values yet, so it would match nothing. Add values first, then enable it.");
        }
        $shippingRule->update(['status' => $shippingRule->isActive() ? 'inactive' : 'active']);

        return back()->with('status', "“{$shippingRule->name}” ".($shippingRule->isActive() ? 'enabled.' : 'disabled.'));
    }

    public function destroy(ShippingRule $shippingRule): RedirectResponse
    {
        $shippingRule->delete(); // past orders keep their saved snapshot

        return redirect()->route('admin.shipping-rules.index')->with('status', "“{$shippingRule->name}” deleted. Past orders keep the shipping they were charged.");
    }

    private function validated(Request $request, ?ShippingRule $rule = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'region' => ['required', 'string', 'max:100'],
            'rule_type' => ['required', Rule::in(array_keys(ShippingRule::TYPES))],
            'rule_value' => ['nullable', 'string', 'max:20000'],
            'shipping_charge' => ['required', 'numeric', 'min:0', 'max:100000'],
            'free_shipping_threshold' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'priority' => ['required', 'integer', 'min:1', 'max:100000'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [], [
            'rule_value' => 'values',
            'free_shipping_threshold' => 'free-above amount',
            'shipping_charge' => 'charge',
        ]);

        [$values, $errors] = $this->cleanValues($data['rule_type'], $data['rule_value'] ?? '');

        Validator::make([], [])->after(function ($validator) use ($errors, $values, $data) {
            foreach ($errors as $message) {
                $validator->errors()->add('rule_value', $message);
            }
            if ($data['status'] === 'active' && $values === []) {
                $validator->errors()->add('rule_value', 'An active rule needs at least one value. Save it as Inactive until you have the list.');
            }
        })->validate();

        $data['rule_value'] = $values ? implode(', ', $values) : null;

        return $data;
    }

    /**
     * Trim, drop duplicates (ignoring capitals) and check each value for the rule type.
     *
     * @return array{0: list<string>, 1: list<string>}
     */
    private function cleanValues(string $type, string $raw): array
    {
        $values = [];
        $seen = [];
        $errors = [];

        foreach (ShippingRule::splitValues($raw) as $value) {
            $value = preg_replace('/\s+/', ' ', $value);

            switch ($type) {
                case 'pincode_prefix':
                    if (! preg_match('/^[1-9]\d{0,5}$/', $value)) {
                        $errors[] = "“{$value}” is not a valid PIN start: use 1–6 digits, not starting with 0.";
                        continue 2;
                    }
                    break;
                case 'pincode':
                    $value = preg_replace('/\s*-\s*/', '-', $value);
                    if (preg_match('/^([1-9]\d{5})-([1-9]\d{5})$/', $value, $m)) {
                        if ((int) $m[1] > (int) $m[2]) {
                            $errors[] = "Range “{$value}” starts after it ends.";
                            continue 2;
                        }
                    } elseif (! preg_match('/^[1-9]\d{5}$/', $value)) {
                        $errors[] = "“{$value}” is not a 6-digit PIN or a range like 600001-600130.";
                        continue 2;
                    }
                    break;
                case 'state':
                    $canonical = IndianStates::canonical($value);
                    if ($canonical === null) {
                        $errors[] = "“{$value}” is not in the checkout state list (check the spelling, e.g. “Tamil Nadu”).";
                        continue 2;
                    }
                    $value = $canonical;
                    break;
                case 'country':
                    if (! preg_match('/^[A-Za-z]{2}$/', $value)) {
                        $errors[] = "“{$value}” is not a 2-letter country code like IN.";
                        continue 2;
                    }
                    $value = strtoupper($value);
                    break;
            }

            $key = mb_strtolower($value);
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $values[] = $value;
            }
        }

        return [$values, $errors];
    }
}
