@extends('layouts.admin')

@section('title', 'Settings')

@section('content')
<x-admin.page-header title="Settings" description="Business details, capability figures, shop and delivery rules, notifications, SEO codes and policy pages used across the website." />

<form method="POST" action="{{ route('admin.settings.update') }}" class="mt-8 grid gap-4 xl:grid-cols-12">
    @csrf
    @method('PUT')

    <div class="space-y-4 xl:col-span-8">
        @foreach ($groups as $group => $fields)
            <section class="admin-card space-y-5" @if ($group === 'Policy pages') x-data="{ open: null }" @endif>
                <h2 class="font-semibold">{{ $group }}</h2>
                @if ($group === 'Policy pages')
                    <p class="text-sm text-smoke">Shown in the footer. Draft text is filled in for you — please review it. Use <span class="font-mono text-xs">## Heading</span>, <span class="font-mono text-xs">- bullet</span> and a blank line between paragraphs.</p>
                @endif

                @foreach ($fields as $key => [$label, $type, $g, $hint])
                    @php $name = str_replace('.', '_', $key); @endphp
                    @switch($type)
                        @case('checkbox')
                            <label class="flex cursor-pointer items-center gap-3 text-sm">
                                <input type="hidden" name="{{ $name }}" value="0">
                                <input type="checkbox" name="{{ $name }}" value="1" class="h-4 w-4 accent-ink" @checked(old($name, $values[$key]))>
                                {{ $label }}
                            </label>
                            @break
                        @case('policy')
                            <div class="rounded-xl ring-1 ring-ink/[0.06]">
                                <button type="button" class="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-medium" @click="open = open === '{{ $key }}' ? null : '{{ $key }}'">
                                    {{ $label }} <x-icon name="chevron-down" class="transition" ::class="open === '{{ $key }}' && 'rotate-180'" />
                                </button>
                                <div x-cloak x-show="open === '{{ $key }}'" class="border-t border-ink/5 p-4">
                                    <textarea name="{{ $name }}" rows="18" class="admin-input font-mono text-xs" aria-label="{{ $label }}">{{ old($name, $values[$key]) }}</textarea>
                                    @error($name)<p class="mt-2 text-xs text-[#b5432f]">{{ $message }}</p>@enderror
                                </div>
                            </div>
                            @break
                        @default
                            <x-admin.input :name="$name" :label="$label" :type="$type === 'map' ? 'textarea' : $type" :value="old($name, $values[$key])" :rows="in_array($type, ['textarea', 'map']) ? 3 : null" :hint="$hint" :placeholder="$type === 'url' ? 'https://' : null" />
                    @endswitch
                @endforeach
            </section>
        @endforeach
    </div>

    <aside class="space-y-4 xl:col-span-4">
        <div class="space-y-4 xl:sticky xl:top-24">
            <section class="admin-card space-y-4 text-sm">
                <h2 class="font-semibold">Connections</h2>
                <p class="flex items-start gap-2">
                    <x-icon :name="$razorpay ? 'circle-check' : 'circle-dashed'" @class(['mt-0.5 shrink-0', 'text-[#2f8350]' => $razorpay, 'text-smoke' => ! $razorpay]) />
                    <span><span class="font-medium">Razorpay</span> — {{ $razorpay ? 'connected; online payment is offered at checkout.' : 'not connected. Add RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET and RAZORPAY_WEBHOOK_SECRET to the server’s .env file.' }}</span>
                </p>
                <p class="flex items-start gap-2">
                    <x-icon :name="$mailer !== 'log' ? 'circle-check' : 'circle-dashed'" @class(['mt-0.5 shrink-0', 'text-[#2f8350]' => $mailer !== 'log', 'text-smoke' => $mailer === 'log']) />
                    <span><span class="font-medium">Email</span> — {{ $mailer !== 'log' ? 'sending through '.$mailer.'.' : 'emails are only written to the log. Set the MAIL_* settings in .env to send real emails.' }}</span>
                </p>
            </section>
            <button type="submit" class="btn btn-dark btn-lg w-full"><span>Save settings</span><span class="btn-icon"><x-icon name="check" /></span></button>
        </div>
    </aside>
</form>
@endsection
