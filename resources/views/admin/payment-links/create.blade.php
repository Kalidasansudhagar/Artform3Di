@extends('layouts.admin')

@section('title', 'Create payment link')

@section('content')
<a href="{{ route('admin.payment-links.index') }}" class="inline-flex items-center gap-2 text-sm text-ink/60 hover:text-ink"><x-icon name="arrow-left" /> All payment links</a>

<form method="POST" action="{{ route('admin.payment-links.store') }}" class="mt-6 grid gap-4 xl:grid-cols-12">
    @csrf
    @if ($enquiry)<input type="hidden" name="enquiry_id" value="{{ $enquiry->id }}">@endif

    <div class="space-y-4 xl:col-span-8">
        <section class="admin-card space-y-5">
            <h2 class="font-semibold">Customer</h2>
            @if ($enquiry)
                <p class="rounded-xl bg-[#faf8f4] px-4 py-3 text-sm">For enquiry: <a href="{{ route('admin.enquiries.show', $enquiry) }}" class="font-semibold hover:underline">{{ $enquiry->subject }} — {{ $enquiry->name }}</a></p>
            @endif
            <x-admin.input name="customer_name" label="Name" :value="old('customer_name', $enquiry?->name)" required maxlength="120" />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.input name="customer_phone" label="Phone / WhatsApp" type="tel" :value="old('customer_phone', $enquiry?->phone)" />
                <x-admin.input name="customer_email" label="Email" type="email" :value="old('customer_email', $enquiry?->email)" />
            </div>
        </section>

        <section class="admin-card space-y-5">
            <h2 class="font-semibold">Payment</h2>
            <x-admin.input name="description" label="What is it for?" :value="old('description', $enquiry ? $enquiry->subject.' — quotation' : null)" required maxlength="200" placeholder="50 sensor enclosures — 50% advance" hint="The customer sees this on the payment page." />
            <div class="grid gap-5 sm:grid-cols-2">
                <x-admin.input name="amount" label="Amount (₹)" type="number" min="1" step="1" :value="old('amount')" required />
                <x-admin.input name="expires_in_days" label="Expires after (days, optional)" type="number" min="1" max="90" :value="old('expires_in_days', 14)" hint="Leave empty for no expiry." />
            </div>
            <x-admin.input name="notes" label="Internal notes (optional)" type="textarea" rows="3" :value="old('notes')" hint="Only visible to admins." />
        </section>
    </div>

    <aside class="space-y-4 xl:col-span-4">
        <section class="admin-card space-y-4">
            <h2 class="font-semibold">Send by Razorpay</h2>
            <label class="flex cursor-pointer items-center gap-3 text-sm">
                <input type="hidden" name="notify_sms" value="0">
                <input type="checkbox" name="notify_sms" value="1" class="h-4 w-4 accent-ink" @checked(old('notify_sms', true))> SMS to the phone number
            </label>
            <label class="flex cursor-pointer items-center gap-3 text-sm">
                <input type="hidden" name="notify_email" value="0">
                <input type="checkbox" name="notify_email" value="1" class="h-4 w-4 accent-ink" @checked(old('notify_email', true))> Email to the email address
            </label>
            <p class="text-xs text-smoke">You can also copy the link or send it on WhatsApp from the Payment links page. Razorpay sends reminders until it is paid.</p>
        </section>
        @unless ($enabled)
            <p class="rounded-xl bg-[#c08417]/12 px-4 py-3 text-sm">Razorpay is not connected yet — links cannot be created until the Razorpay keys are added to .env.</p>
        @endunless
        <button type="submit" class="btn btn-dark btn-lg w-full"><span>Create payment link</span><span class="btn-icon"><x-icon name="send" /></span></button>
    </aside>
</form>
@endsection
