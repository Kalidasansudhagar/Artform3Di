@extends('layouts.app')

@section('title_full', '3D Printing Projects & Case Studies – Artform 3Di')
@section('description', 'Completed 3D printing, prototyping, reverse engineering, CAD design and custom manufacturing projects by Artform 3Di, Chennai.')
@section('header_theme', 'light')

@php $categories = collect($projects)->pluck('category')->unique()->values(); @endphp

@section('content')
<x-schema.breadcrumbs :items="[['Projects', route('projects.index')]]" />

<section class="bg-paper pt-[calc(var(--header-h)+5rem)] pb-16 lg:pt-[calc(var(--header-h)+7rem)] lg:pb-24">
    <div class="container-x">
        <x-eyebrow class="text-smoke" data-reveal>Projects &amp; Case Studies</x-eyebrow>
        <div class="mt-10 grid gap-8 lg:grid-cols-12 lg:items-end">
            <h1 class="display text-display-1 lg:col-span-8" data-split data-split-immediate data-delay="0.2">Real problems, <em>practical parts.</em></h1>
            <p class="lead text-ink/70 lg:col-span-4" data-reveal data-delay="0.6">The requirement, the challenge, how we solved it and the final output — across engineering, product development and creative work.</p>
        </div>
    </div>
</section>

<section class="bg-paper pb-24 lg:pb-32" x-data="{ filter: 'all' }">
    <div class="container-x">
        @if ($categories->count() > 1)
            <div class="-mx-1 flex gap-1 overflow-x-auto border-y border-ink/10 px-1 py-4 [scrollbar-width:none]" role="tablist" aria-label="Filter projects">
                <button type="button" role="tab" @click="filter = 'all'" :aria-selected="filter === 'all'" :class="filter === 'all' ? 'bg-ink text-paper' : 'hover:bg-ink/5'" class="shrink-0 rounded-full px-4 py-2 text-sm transition">All</button>
                @foreach ($categories as $category)
                    <button type="button" role="tab" @click="filter = @js($category)" :aria-selected="filter === @js($category)" :class="filter === @js($category) ? 'bg-ink text-paper' : 'hover:bg-ink/5'" class="shrink-0 rounded-full px-4 py-2 text-sm whitespace-nowrap transition">{{ $category }}</button>
                @endforeach
            </div>
        @endif

        @if (empty($projects))
            <p class="mt-16 text-center text-ink/60">Case studies are being added — <a href="{{ route('contact') }}" class="link-line is-static text-ink">tell us about your project</a>.</p>
        @else
            <div class="mt-16 grid gap-x-8 gap-y-20 md:grid-cols-2">
                @foreach ($projects as $i => $project)
                    <div x-show="filter === 'all' || filter === @js($project['category'])" @class(['md:mt-32' => $i % 2])>
                        <x-project-card :project="$project" :ratio="$i % 2 ? 'aspect-[4/5]' : 'aspect-[7/5]'" />
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

<x-contact-cta tone="dark" eyebrow="Your project" heading="Have a project <em>like these?</em>" text="Share your requirement, drawing, sample or 3D file — we’ll review it and send a quotation." />
@endsection
