<x-mail::message>
# Thank you, {{ \Illuminate\Support\Str::before($enquiry->name, ' ') }}

We’ve received your **{{ $enquiry->subject }}** enquiry. Our team will review it and get back to you with any questions and a quotation.

> {{ \Illuminate\Support\Str::limit($enquiry->message, 400) }}

For a quicker reply you can WhatsApp us on {{ config('artform.contact.phone') }}.

Artform 3Di
</x-mail::message>
