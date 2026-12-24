@extends('layouts.admin')

@section('title', 'Shipping rules')

@php
    $money = fn ($v) => '₹'.number_format((float) $v, fmod((float) $v, 1) ? 2 : 0);
    $hasCatchAll = $rules->contains(fn ($r) => $r->isActive() && $r->rule_type === 'country');
@endphp

@section('content')
<x-admin.page-header title="Shipping rules" description="Checked from the lowest priority number up — the first active rule that matches the delivery address sets the shipping charge.">
    <x-button :href="route('admin.shipping-rules.create')" variant="dark" size="sm" icon="plus">Add rule</x-button>
</x-admin.page-header>

{{-- How it falls back --}}
<div class="mt-6 flex flex-col gap-2 rounded-xl bg-white px-5 py-3.5 text-[13px] text-ink/70 ring-1 ring-ink/[0.06] sm:flex-row sm:items-center sm:justify-between">
    <p class="flex flex-wrap items-center gap-x-1.5">
        <x-icon name="truck" class="mr-1 text-[#8a6d3b]" />
        No rule matches → <strong class="text-ink">default fee {{ $defaultFee ? $money($defaultFee) : 'Free' }}</strong>@if ($freeOn && $defaultThreshold), free above {{ $money($defaultThreshold) }}@endif.
        @unless ($freeOn) <span class="text-[#b5432f]">Free-above amounts are switched off.</span> @endunless
    </p>
    <a href="{{ route('admin.settings.edit') }}" class="shrink-0 text-xs font-semibold text-[#8a6d3b] hover:underline">Change in Settings →</a>
</div>
@if ($rules->isNotEmpty() && ! $hasCatchAll)
    <p class="mt-3 rounded-xl bg-brass/10 px-5 py-3 text-[13px] text-ink/75">
        <strong>Tip:</strong> add a <em>Country</em> rule with value <code class="rounded bg-white px-1">IN</code> at priority 99 (“Rest of India”), so the default fee is only a safety net.
    </p>
@endif

<section class="mt-4 overflow-hidden rounded-2xl bg-white ring-1 ring-ink/[0.06]">
    @if ($rules->isEmpty())
        <div class="px-6 py-16 text-center">
            <x-icon name="truck" class="text-3xl text-brass" />
            <p class="mt-4 font-semibold">No shipping rules yet</p>
            <p class="mx-auto mt-2 max-w-md text-sm text-ink/60">Every order pays the default fee until you add rules. Start with specific PINs and cities at low priority numbers, then states, then a “Rest of India” Country rule at 99.</p>
            <x-button :href="route('admin.shipping-rules.create')" variant="dark" size="sm" icon="plus" class="mt-6">Add the first rule</x-button>
        </div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-[13px]">
                <thead class="border-b border-ink/5 bg-[#faf8f4] text-left text-[11px] tracking-[0.12em] text-smoke uppercase">
                    <tr>
                        <th class="w-20 px-5 py-3 font-medium">Priority</th>
                        <th class="px-3 py-3 font-medium">Rule</th>
                        <th class="px-3 py-3 font-medium">Matches</th>
                        <th class="px-3 py-3 text-right font-medium">Charge</th>
                        <th class="px-3 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink/5">
                    @foreach ($rules as $rule)
                        @php $values = $rule->valueList(); @endphp
                        <tr @class(['align-top transition hover:bg-[#faf8f4]', 'bg-ink/[0.015]' => ! $rule->isActive()])>
                            <td class="px-5 py-3.5 font-semibold tabular-nums">{{ $rule->priority }}</td>
                            <td class="max-w-xs px-3 py-3.5">
                                <p class="font-semibold">{{ $rule->name }}</p>
                                <p class="text-xs text-smoke">Region: {{ $rule->region }}</p>
                                @if ($rule->notes)<p class="mt-1 text-xs text-[#8a6d3b]">{{ $rule->notes }}</p>@endif
                            </td>
                            <td class="max-w-md px-3 py-3.5">
                                <p class="text-xs text-smoke">{{ \App\Models\ShippingRule::TYPES[$rule->rule_type][0] ?? $rule->rule_type }}</p>
                                @if ($values)
                                    <p class="mt-0.5">{{ \Illuminate\Support\Str::limit(implode(', ', $values), 140) }} <span class="text-xs text-smoke">({{ count($values) }})</span></p>
                                @else
                                    <p class="mt-0.5 text-[#b5432f]">No values yet — matches nothing</p>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 text-right whitespace-nowrap">
                                <p class="font-semibold tabular-nums">{{ (float) $rule->shipping_charge ? $money($rule->shipping_charge) : 'Free' }}</p>
                                @if ($rule->free_shipping_threshold !== null)
                                    <p @class(['text-xs', 'text-smoke' => $freeOn, 'text-ink/35 line-through' => ! $freeOn])>Free above {{ $money($rule->free_shipping_threshold) }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-3.5"><x-admin.status-badge :tone="$rule->isActive() ? 'good' : 'neutral'" :label="$rule->isActive() ? 'Active' : 'Inactive'" /></td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1.5">
                                    <form method="POST" action="{{ route('admin.shipping-rules.toggle', $rule) }}">
                                        @csrf
                                        <button type="submit" class="rounded-lg px-3 py-1.5 text-xs font-semibold ring-1 ring-ink/15 transition hover:bg-ink hover:text-paper">{{ $rule->isActive() ? 'Disable' : 'Enable' }}</button>
                                    </form>
                                    <a href="{{ route('admin.shipping-rules.edit', $rule) }}" class="flex size-8 items-center justify-center rounded-lg text-ink/60 transition hover:bg-ink/5 hover:text-ink" aria-label="Edit {{ $rule->name }}"><x-icon name="pen-tool" /></a>
                                    <form method="POST" action="{{ route('admin.shipping-rules.destroy', $rule) }}" x-data
                                          @submit="if (!confirm('Delete “{{ addslashes($rule->name) }}”?\n\nTip: Disable keeps the rule for later. Past orders keep their shipping either way.')) $event.preventDefault()">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="flex size-8 items-center justify-center rounded-lg text-[#b5432f]/70 transition hover:bg-[#b5432f]/10 hover:text-[#b5432f]" aria-label="Delete {{ $rule->name }}"><x-icon name="circle-x" /></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

{{-- Test an address: the exact calculation checkout uses --}}
<section id="test" class="mt-4 scroll-mt-28 rounded-2xl bg-white p-5 ring-1 ring-ink/[0.06] lg:p-6">
    <h3 class="text-[15px] font-semibold">Test an address</h3>
    <p class="mt-1 text-[13px] text-ink/60">Shows the charge, region, rule and reason checkout would use for this address.</p>
    <form method="GET" action="{{ route('admin.shipping-rules.index') }}#test" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
        <x-admin.input name="test_pincode" label="PIN code" :value="$testInput['test_pincode'] ?? ''" inputmode="numeric" maxlength="7" placeholder="600042" />
        <x-admin.input name="test_city" label="City" :value="$testInput['test_city'] ?? ''" placeholder="Chennai" />
        <div>
            <label for="test_state" class="text-sm font-medium">State</label>
            <select id="test_state" name="test_state" class="admin-input mt-2">
                <option value="">—</option>
                @foreach (\App\Support\IndianStates::ALL as $state)
                    <option @selected(($testInput['test_state'] ?? '') === $state)>{{ $state }}</option>
                @endforeach
            </select>
        </div>
        <x-admin.input name="test_amount" label="Order amount (₹)" type="number" min="0" :value="$testInput['test_amount'] ?? ''" placeholder="2500" />
        <button type="submit" class="btn btn-dark h-[46px]"><span>Check</span><span class="btn-icon"><x-icon name="search" /></span></button>
    </form>

    @if ($test)
        <div class="mt-5 grid gap-4 rounded-xl bg-[#faf8f4] p-4 text-[13px] ring-1 ring-ink/[0.06] sm:grid-cols-4">
            <div><p class="text-xs text-smoke">Shipping</p><p class="mt-0.5 text-xl font-semibold">{{ $test->amount() ? '₹'.number_format($test->amount()) : 'Free' }}</p></div>
            <div><p class="text-xs text-smoke">Region</p><p class="mt-0.5 font-semibold">{{ $test->region }}</p></div>
            <div><p class="text-xs text-smoke">Rule</p><p class="mt-0.5 font-semibold">{{ $test->ruleName ?? 'None — default fee' }}</p></div>
            <div><p class="text-xs text-smoke">Reason</p><p class="mt-0.5">{{ $test->reason }}</p></div>
        </div>
    @endif
</section>
@endsection
