<x-mail::message>
# New enquiry: {{ $enquiry->subject }}

**{{ $enquiry->name }}**@if ($enquiry->company) · {{ $enquiry->company }}@endif

{{ $enquiry->email }}@if ($enquiry->phone) · {{ $enquiry->phone }}@endif

@if ($enquiry->product)
**Product:** {{ $enquiry->product->name }}
@endif

{{ $enquiry->message }}

@foreach (array_filter(['Quantity' => $enquiry->quantity, 'Dimensions' => $enquiry->dimensions, 'Material' => $enquiry->material, 'Timeline' => $enquiry->timeline]) as $label => $value)
**{{ $label }}:** {{ $value }}<br>
@endforeach

@if ($enquiry->attachments)
**Files attached:** {{ count($enquiry->attachments) }} — download them from the admin panel.
@endif

<x-mail::button :url="route('admin.enquiries.show', $enquiry)">Open in admin</x-mail::button>
</x-mail::message>
