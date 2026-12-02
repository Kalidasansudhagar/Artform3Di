{{-- Manufacturing capability figures from Admin → Settings → Manufacturing capabilities (confirmed by the business). --}}
@props(['tone' => 'light'])

@php
    $dark = $tone === 'dark';
    $items = array_filter([
        ['printer', config('artform.capability.machines'), '3D printing machines'],
        ['box', config('artform.capability.build_volume'), 'Build volume range'],
        ['layers', config('artform.capability.materials'), 'Materials'],
        ['pen-tool', config('artform.capability.design'), 'CAD & design'],
        ['factory', config('artform.capability.production'), 'Production'],
    ], fn ($item) => filled($item[1]));
@endphp

<ul {{ $attributes->class(['grid gap-px sm:grid-cols-2', 'bg-ink/10' => ! $dark, 'bg-bone/10' => $dark]) }} data-reveal>
    @foreach (array_values($items) as $i => [$icon, $value, $label])
        <li @class(['p-7 lg:p-8', 'bg-bone' => ! $dark, 'bg-ink' => $dark, 'sm:col-span-2' => $i === 0])>
            <x-icon :name="$icon" class="text-2xl text-brass" />
            <p @class(['mono mt-6', 'text-smoke' => ! $dark, 'text-bone/45' => $dark])>{{ $label }}</p>
            <p @class(['display mt-2 leading-tight', 'text-6xl' => $i === 0, 'text-2xl' => $i > 0])>{{ $value }}</p>
        </li>
    @endforeach
</ul>
