@extends('layouts.admin')

@section('title', 'Enquiry from '.$enquiry->name)

@php
    $phoneDigits = \App\Support\Contact::phoneDigits($enquiry->phone ?? '');
    $whatsapp = $enquiry->phone ? \App\Support\Contact::whatsappUrl($enquiry->phone) : null;
@endphp

@section('content')
<a href="{{ route('admin.enquiries.index') }}" class="inline-flex items-center gap-2 text-sm text-ink/60 hover:text-ink"><x-icon name="arrow-left" /> All enquiries</a>

<div class="mt-6 grid gap-4 xl:grid-cols-12">
    <section class="admin-card xl:col-span-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="mono text-smoke">{{ $enquiry->subject }}</p>
                <h2 class="mt-2 text-2xl font-semibold tracking-tight">{{ $enquiry->name }}@if ($enquiry->company) <span class="font-normal text-smoke">· {{ $enquiry->company }}</span>@endif</h2>
                <p class="mt-1 text-sm text-smoke">Received {{ $enquiry->created_at->format('j M Y, g:i a') }} · {{ $enquiry->created_at->diffForHumans() }}</p>
            </div>
            <x-admin.status-badge :tone="$enquiry->status_tone" :label="$enquiry->status_label" />
        </div>

        @if ($enquiry->product)
            <p class="mt-6 flex items-center gap-2 text-sm"><x-icon name="package" class="text-brass" /> Product: <a href="{{ route('admin.products.edit', $enquiry->product) }}" class="font-semibold hover:underline">{{ $enquiry->product->name }}</a></p>
        @endif

        <div class="mt-8 rounded-xl bg-[#faf8f4] p-5 text-[15px] leading-relaxed whitespace-pre-line">{{ $enquiry->message }}</div>

        @php $extra = array_filter(['Quantity' => $enquiry->quantity, 'Approx. dimensions' => $enquiry->dimensions, 'Material preference' => $enquiry->material, 'Delivery timeline' => $enquiry->timeline]); @endphp
        @if ($extra)
            <dl class="mt-6 grid gap-4 sm:grid-cols-4">
                @foreach ($extra as $label => $value)
                    <div><dt class="text-xs text-smoke">{{ $label }}</dt><dd class="mt-1 text-sm">{{ $value }}</dd></div>
                @endforeach
            </dl>
        @endif

        @if ($enquiry->attachments)
            <div class="mt-8">
                <p class="text-xs text-smoke">Attached files</p>
                <ul class="mt-2 divide-y divide-ink/5 rounded-xl ring-1 ring-ink/[0.06]">
                    @foreach ($enquiry->attachments as $i => $file)
                        <li class="flex items-center justify-between gap-4 px-4 py-3 text-sm">
                            <span class="flex min-w-0 items-center gap-2"><x-icon name="paperclip" class="shrink-0 text-brass" /><span class="truncate">{{ $file['name'] }}</span><span class="shrink-0 text-xs text-smoke">{{ number_format(($file['size'] ?? 0) / 1048576, 1) }} MB</span></span>
                            <a href="{{ route('admin.enquiries.download', [$enquiry, $i]) }}" class="inline-flex shrink-0 items-center gap-1.5 font-semibold hover:underline"><x-icon name="download" /> Download</a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <dl class="mt-8 grid gap-6 sm:grid-cols-3">
            <div>
                <dt class="text-xs text-smoke">Email</dt>
                <dd class="mt-1 text-sm break-all"><a href="mailto:{{ $enquiry->email }}" class="hover:underline">{{ $enquiry->email }}</a></dd>
            </div>
            <div>
                <dt class="text-xs text-smoke">Phone</dt>
                <dd class="mt-1 text-sm">{!! $enquiry->phone ? '<a href="tel:+'.e($phoneDigits).'" class="hover:underline">'.e($enquiry->phone).'</a>' : '<span class="text-smoke">Not given</span>' !!}</dd>
            </div>
            <div>
                <dt class="text-xs text-smoke">Service</dt>
                <dd class="mt-1 text-sm">{{ $enquiry->subject }}</dd>
            </div>
        </dl>

        <div class="mt-8 flex flex-wrap gap-2 border-t border-ink/5 pt-6">
            <x-button href="#reply" variant="dark" size="sm" icon="mail" data-no-transition>Reply to customer</x-button>
            @if (config('artform.features.payment_links'))
                <x-button :href="route('admin.payment-links.create', ['enquiry' => $enquiry->id])" variant="outline-dark" size="sm" icon="credit-card">Create payment link</x-button>
            @endif
            @if ($whatsapp)
                <x-button :href="$whatsapp" target="_blank" rel="noopener" variant="outline-dark" size="sm" icon="send">WhatsApp</x-button>
                <x-button href="tel:+{{ $phoneDigits }}" variant="outline-dark" size="sm" icon="phone">Call</x-button>
            @endif
        </div>
    </section>

    {{-- Replies: history + send a new one by email --}}
    <section id="reply" class="admin-card scroll-mt-24 xl:col-span-8">
        <h3 class="font-semibold">Replies to {{ $enquiry->name }}</h3>

        @if ($enquiry->replies->isNotEmpty())
            <ol class="mt-5 space-y-3">
                @foreach ($enquiry->replies as $reply)
                    <li class="rounded-xl bg-[#faf8f4] p-4">
                        <div class="flex flex-wrap items-baseline justify-between gap-2 text-xs text-smoke">
                            <span><span class="font-semibold text-ink">{{ $reply->subject }}</span> · by {{ $reply->sender?->name ?? 'Admin' }}</span>
                            <span title="{{ $reply->created_at->format('j M Y, g:i a') }}">{{ $reply->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="mt-2 text-sm leading-relaxed whitespace-pre-line">{{ $reply->body }}</p>
                        @if ($reply->attachments)
                            <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs">
                                @foreach ($reply->attachments as $i => $file)
                                    <a href="{{ route('admin.enquiries.replies.download', [$enquiry, $reply, $i]) }}" class="inline-flex items-center gap-1.5 font-semibold hover:underline"><x-icon name="paperclip" class="text-brass" /> {{ $file['name'] }}</a>
                                @endforeach
                            </div>
                        @endif
                    </li>
                @endforeach
            </ol>
        @else
            <p class="mt-2 text-sm text-smoke">No replies yet. Your reply is emailed to {{ $enquiry->email }} from {{ config('mail.from.address') }}; their answer comes back to {{ \App\Support\Notify::businessAddress() }}.</p>
        @endif

        <form method="POST" action="{{ route('admin.enquiries.reply', $enquiry) }}" enctype="multipart/form-data" class="mt-6 space-y-4 border-t border-ink/5 pt-6" x-data="{ files: [], sending: false }" @submit="sending = true">
            @csrf
            <x-admin.input name="reply_subject" label="Subject" :value="old('reply_subject', 'Re: your '.$enquiry->subject.' enquiry — Artform 3Di')" required maxlength="190" />
            <x-admin.input name="reply_body" label="Message" type="textarea" rows="7" :value="old('reply_body')" required placeholder="Thank you for your enquiry. Here is our quotation…" hint="“Hi {{ \Illuminate\Support\Str::before($enquiry->name, ' ') }},” is added at the top, and your original enquiry and contact details at the bottom." />

            <div>
                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-dashed border-ink/20 px-4 py-3 text-sm transition hover:border-ink/50">
                    <x-icon name="paperclip" class="text-lg text-brass" />
                    <span x-text="files.length ? files.map(f => f.name).join(', ') : 'Attach a quotation or files (optional — PDF, image, Word, Excel; up to 3, 10 MB each)'">Attach a quotation or files (optional)</span>
                    <input type="file" name="reply_files[]" multiple class="sr-only" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.zip" @change="files = [...$event.target.files].slice(0, 3)">
                </label>
                @error('reply_files')<p class="mt-2 text-xs text-[#b5432f]">{{ $message }}</p>@enderror
                @error('reply_files.*')<p class="mt-2 text-xs text-[#b5432f]">{{ $message }}</p>@enderror
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div class="sm:w-64">
                    <label for="reply_status" class="text-sm font-medium">After sending, set status to</label>
                    <select id="reply_status" name="reply_status" class="admin-input mt-2">
                        <option value="">Keep “{{ $enquiry->status_label }}”</option>
                        @foreach (\App\Models\Enquiry::STATUSES as $key => [$label])
                            @continue($key === $enquiry->status)
                            <option value="{{ $key }}" @selected(old('reply_status', $enquiry->status === 'new' ? 'in_progress' : null) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-dark" :disabled="sending">
                    <span x-text="sending ? 'Sending…' : 'Send reply'">Send reply</span>
                    <span class="btn-icon"><x-icon name="send" /></span>
                </button>
            </div>
        </form>
    </section>

    <aside class="space-y-4 xl:col-span-4 xl:col-start-9 xl:row-span-2 xl:row-start-1">
        <form method="POST" action="{{ route('admin.enquiries.update', $enquiry) }}" class="admin-card space-y-5">
            @csrf
            @method('PUT')
            <h3 class="font-semibold">Manage</h3>
            <div>
                <label for="status" class="text-sm font-medium">Status</label>
                <select id="status" name="status" class="admin-input mt-2">
                    @foreach (\App\Models\Enquiry::STATUSES as $key => [$label])
                        <option value="{{ $key }}" @selected(old('status', $enquiry->status) === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <x-admin.input name="admin_notes" label="Internal notes" type="textarea" rows="6" :value="old('admin_notes', $enquiry->admin_notes)" hint="Only visible to admins." />
            <button type="submit" class="btn btn-dark w-full"><span>Save changes</span><span class="btn-icon"><x-icon name="check" /></span></button>
        </form>

        <form method="POST" action="{{ route('admin.enquiries.destroy', $enquiry) }}" class="admin-card" x-data @submit="if (!confirm('Delete this enquiry permanently?')) $event.preventDefault()">
            @csrf
            @method('DELETE')
            <h3 class="font-semibold">Delete enquiry</h3>
            <p class="mt-1 text-sm text-smoke">This removes it permanently.</p>
            <button type="submit" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-[#b5432f] hover:underline"><x-icon name="circle-x" /> Delete</button>
        </form>
    </aside>
</div>
@endsection
