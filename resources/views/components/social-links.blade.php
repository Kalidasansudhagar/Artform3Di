{{-- Social profiles set in Admin → Settings; networks without a URL are not shown. --}}
<ul {{ $attributes->class('flex flex-wrap gap-x-6 gap-y-3') }}>
    @foreach (array_filter(config('artform.social')) as $network => $url)
        <li><a href="{{ $url }}" target="_blank" rel="noopener" class="link-line text-sm">{{ $network }}<x-icon name="arrow-up-right" class="text-xs" /></a></li>
    @endforeach
</ul>
