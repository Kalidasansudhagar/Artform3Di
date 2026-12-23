<x-mail::message>
Hi {{ \Illuminate\Support\Str::before($enquiry->name, ' ') }},

{!! nl2br(e($body)) !!}

@if ($attachmentCount)
_{{ $attachmentCount }} {{ \Illuminate\Support\Str::plural('file', $attachmentCount) }} attached._
@endif

---

**Your enquiry ({{ $enquiry->subject }}, {{ $enquiry->created_at->format('j M Y') }}):**

> {{ \Illuminate\Support\Str::limit($enquiry->message, 300) }}

You can reply to this email, or call / WhatsApp us on {{ config('artform.contact.phone') }}.

Artform 3Di
</x-mail::message>
