@extends('layouts.app')

@section('title', $title)
@section('description', $title.' for artform3di.com — Artform 3Di, Chennai.')
@section('header_theme', 'light')

@section('content')
<section class="bg-paper pt-[calc(var(--header-h)+5rem)] pb-24 lg:pt-[calc(var(--header-h)+7rem)] lg:pb-32">
    <div class="container-x grid gap-12 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <x-eyebrow class="text-smoke">Policies</x-eyebrow>
            <h1 class="display mt-8 text-display-2">{{ $title }}</h1>
            <nav class="mt-10 space-y-3 text-sm" aria-label="Policies">
                @foreach (\App\Support\Policies::PAGES as $page)
                    <a href="{{ route('policy', $page['slug']) }}" @class(['block transition', 'font-semibold text-ink' => $page['title'] === $title, 'text-ink/60 hover:text-ink' => $page['title'] !== $title])>{{ $page['title'] }}</a>
                @endforeach
            </nav>
        </div>
        <article class="max-w-2xl text-[16px] leading-relaxed text-ink/75 lg:col-span-7 lg:col-start-6 [&_a]:underline [&_h2]:mt-12 [&_h2]:mb-4 [&_h2]:font-display [&_h2]:text-3xl [&_h2]:text-ink [&_li]:mt-2 [&_p]:mt-4 [&_strong]:text-ink [&_ul]:mt-4 [&_ul]:list-disc [&_ul]:pl-5">
            {!! $html !!}
        </article>
    </div>
</section>
@endsection
