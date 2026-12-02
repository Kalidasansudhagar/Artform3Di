{{-- Project / case study tile. --}}
@props(['project', 'ratio' => 'aspect-[7/5]'])

<a href="{{ $project['url'] }}" {{ $attributes->class('group block') }}>
    <div class="media-frame {{ $ratio }}" data-reveal-image>
        <img src="{{ asset($project['image']) }}" alt="{{ $project['title'] }}" width="1400" height="1000" loading="lazy" decoding="async"
             class="transition-transform duration-[1400ms] ease-[var(--ease-expo)] group-hover:scale-105">
    </div>
    <div class="mt-6 flex items-start justify-between gap-6" data-reveal>
        <div>
            <p class="mono text-smoke">{{ $project['category'] }}</p>
            <h3 class="display mt-3 text-3xl">{{ $project['title'] }}</h3>
            @if ($project['text'])<p class="mt-3 max-w-md text-[15px] leading-relaxed text-ink/60">{{ $project['text'] }}</p>@endif
        </div>
        <x-icon name="arrow-up-right" class="mt-1 shrink-0 text-xl text-smoke transition duration-500 group-hover:rotate-45 group-hover:text-ink" />
    </div>
</a>
