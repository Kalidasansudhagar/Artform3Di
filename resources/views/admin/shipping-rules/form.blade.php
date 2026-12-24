@extends('layouts.admin')

@section('title', $rule->exists ? 'Edit shipping rule' : 'Add shipping rule')

@php
    $types = \App\Models\ShippingRule::TYPES;
    $threshold = old('free_shipping_threshold', $rule->free_shipping_threshold !== null ? (float) $rule->free_shipping_threshold : null);
@endphp

@section('content')
<a href="{{ route('admin.shipping-rules.index') }}" class="inline-flex items-center gap-2 text-sm text-ink/60 hover:text-ink"><x-icon name="arrow-left" /> All shipping rules</a>

<form method="POST" action="{{ $rule->exists ? route('admin.shipping-rules.update', $rule) : route('admin.shipping-rules.store') }}"
      x-data="{ type: @js(old('rule_type', $rule->rule_type)), hints: @js(collect($types)->map(fn ($t) => $t[2])) }"
      class="mt-6 grid gap-4 xl:grid-cols-12">
    @csrf
    @if ($rule->exists) @method('PUT') @endif

    <section class="admin-card space-y-5 xl:col-span-8">
        <h2 class="font-semibold">{{ $rule->exists ? 'Edit rule' : 'New rule' }}</h2>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-admin.input name="name" label="Rule name" :value="old('name', $rule->name)" required maxlength="100" hint="For admins only, e.g. “Chennai (PIN list)”." />
            <x-admin.input name="region" label="Region label" :value="old('region', $rule->region)" required maxlength="100" hint="Shown to the customer at checkout and saved on the order." />
        </div>

        <div>
            <label for="rule_type" class="text-sm font-medium">Match by</label>
            <select id="rule_type" name="rule_type" x-model="type" class="admin-input mt-2" @error('rule_type') aria-invalid="true" @enderror>
                @foreach ($types as $key => [$label])
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            @error('rule_type')<p class="mt-2 text-xs text-[#b5432f]">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="rule_value" class="text-sm font-medium">Values</label>
            <textarea id="rule_value" name="rule_value" rows="4" class="admin-input mt-2" placeholder="Separate with commas or new lines" @error('rule_value') aria-invalid="true" @enderror>{{ old('rule_value', $rule->rule_value) }}</textarea>
            <p class="mt-1.5 text-xs text-smoke" x-text="hints[type]"></p>
            <p x-show="type === 'state'" class="mt-1 text-xs text-smoke">States: {{ implode(', ', \App\Support\IndianStates::ALL) }}.</p>
            @foreach ($errors->get('rule_value') as $message)<p class="mt-1.5 text-xs text-[#b5432f]">{{ $message }}</p>@endforeach
        </div>

        <x-admin.input name="notes" label="Notes (optional)" type="textarea" rows="2" maxlength="500" :value="old('notes', $rule->notes)" hint="Internal only, e.g. “Awaiting the client’s South Zone list”." />
    </section>

    <aside class="space-y-4 xl:col-span-4">
        <section class="admin-card space-y-5">
            <h2 class="font-semibold">Price</h2>
            <x-admin.input name="shipping_charge" label="Shipping charge (₹)" type="number" min="0" max="100000" step="1" required :value="old('shipping_charge', $rule->exists ? (float) $rule->shipping_charge : '')" hint="0 = free delivery for this area." />
            <x-admin.input name="free_shipping_threshold" label="Free above (₹, optional)" type="number" min="0" max="10000000" step="1" :value="$threshold" hint="Orders at or above this amount ship free. Leave empty for never." />
        </section>
        <section class="admin-card space-y-5">
            <x-admin.input name="priority" label="Priority" type="number" min="1" max="100000" required :value="old('priority', $rule->priority)" hint="Lower numbers are checked first. Specific (PIN, city) = low, wide (state, country) = high." />
            <div>
                <p class="text-sm font-medium">Status</p>
                <div class="mt-2 flex gap-2">
                    @foreach (['active' => 'Active', 'inactive' => 'Inactive'] as $value => $label)
                        <label class="flex flex-1 cursor-pointer items-center gap-2 rounded-lg px-3 py-2.5 text-sm ring-1 ring-ink/15 has-checked:bg-ink has-checked:text-paper has-checked:ring-ink">
                            <input type="radio" name="status" value="{{ $value }}" class="sr-only" @checked(old('status', $rule->status) === $value)> {{ $label }}
                        </label>
                    @endforeach
                </div>
                <p class="mt-1.5 text-xs text-smoke">Inactive rules are skipped completely.</p>
                @error('status')<p class="mt-2 text-xs text-[#b5432f]">{{ $message }}</p>@enderror
            </div>
        </section>
        <button type="submit" class="btn btn-dark btn-lg w-full"><span>{{ $rule->exists ? 'Save rule' : 'Add rule' }}</span><span class="btn-icon"><x-icon name="check" /></span></button>
    </aside>
</form>
@endsection
