@extends('layouts.app')

@section('title', $project['title'].' – Case Study')
@section('description', \Illuminate\Support\Str::limit($project['text'] ?: $project['title'].' — a project by Artform 3Di, Chennai.', 155))
@section('og_image', asset($project['image']))
@section('header_theme', 'light')

@php
    $details = array_filter([
        'Customer requirement' => $project['requirement'],
        'Design challenge' => $project['challenge'],
        'Solution' => $project['solution'],
        'Material / process' => $project['material_process'],
        'Final output' => $project['outcome'],
    ]);
@endphp

@section('content')
<x-schema.breadcrumbs :items="[['Projects', route('projects.index')], [$project['title'], $project['url']]]" />

<section class="bg-paper pt-[calc(var(--header-h)+4rem)] pb-16 lg:pt-[calc(var(--header-h)+6rem)]">
    <div class="container-x">
        <nav aria-label="Breadcrumb" class="mono flex flex-wrap gap-x-2 text-smoke">
            <a href="{{ route('home') }}" class="hover:text-ink">Home</a><span>/</span>
            <a href="{{ route('projects.index') }}" class="hover:text-ink">Projects</a><span>/</span>
            <span class="text-ink">{{ $project['title'] }}</span>
        </nav>
        <div class="mt-10 grid gap-8 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-8">
                <p class="mono text-brass" data-reveal>{{ $project['category'] }}</p>
                <h1 class="display mt-6 text-display-2" data-split data-split-immediate data-delay="0.2">{{ $project['title'] }}</h1>
            </div>
            @if ($project['text'])
                <p class="lead text-ink/70 lg:col-span-4" data-reveal data-delay="0.5">{{ $project['text'] }}</p>
            @endif
        </div>
    </div>
    <div class="container-x mt-14">
        <div class="media-frame aspect-[16/9]" data-reveal-image>
            <img src="{{ asset($project['image']) }}" alt="{{ $project['title'] }}" width="1400" height="1000" fetchpriority="high" decoding="async">
        </div>
    </div>
</section>

@if ($details)
    <section class="section bg-paper pt-0">
        <div class="container-x grid gap-12 lg:grid-cols-12">
            <div class="lg:col-span-3">
                <x-eyebrow class="text-smoke">Case study</x-eyebrow>
            </div>
            <dl class="border-t border-ink/10 lg:col-span-8 lg:col-start-5">
                @foreach ($details as $term => $value)
                    <div class="grid gap-3 border-b border-ink/10 py-8 sm:grid-cols-[13rem_1fr] sm:gap-10" data-reveal>
                        <dt class="mono pt-1 text-smoke">{{ $term }}</dt>
                        <dd class="text-lg leading-relaxed whitespace-pre-line text-ink/80">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>
    </section>
@endif

@if ($project['gallery'])
    <section class="bg-paper pb-24 lg:pb-32">
        <div class="container-x grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($project['gallery'] as $image)
                <div class="media-frame aspect-[4/5]" data-reveal-image>
                    <img src="{{ asset($image) }}" alt="{{ $project['title'] }} — photo {{ $loop->iteration }}" width="1200" height="1500" loading="lazy" decoding="async">
                </div>
            @endforeach
        </div>
    </section>
@endif

@if ($others->isNotEmpty())
    <section class="section bg-bone">
        <div class="container-x">
            <div class="flex flex-col gap-8 sm:flex-row sm:items-end sm:justify-between">
                <h2 class="display text-display-3">More <em>projects.</em></h2>
                <a href="{{ route('projects.index') }}" class="link-line is-static text-sm font-semibold tracking-[0.12em] uppercase">All case studies <x-icon name="arrow-right" /></a>
            </div>
            <div class="mt-14 grid gap-x-8 gap-y-14 md:grid-cols-3">
                @foreach ($others as $other)
                    <x-project-card :project="$other" />
                @endforeach
            </div>
        </div>
    </section>
@endif

<x-contact-cta tone="light" eyebrow="Your project" heading="Have a similar <em>requirement?</em>" text="Share your requirement, drawing, sample or 3D file — we’ll review it and send a quotation." />
@endsection
