@extends('layouts.admin')

@section('title', 'Categories')

@section('content')
<x-admin.page-header title="Categories" description="Shop collections, each with its own page, cover image and product listing. Shown in this order in the menu, shop and homepage.">
    <x-button :href="route('admin.categories.create')" variant="dark" size="sm" icon="plus">Add category</x-button>
</x-admin.page-header>

<ul class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
    @foreach ($categories as $category)
        @php $card = $category->toCatalogArray(); @endphp
        <li class="overflow-hidden rounded-2xl bg-white ring-1 ring-ink/[0.06]">
            <div class="relative">
                <img src="{{ asset($card['image']) }}" alt="" class="aspect-[7/5] w-full object-cover" loading="lazy">
                <span class="absolute top-3 left-3"><x-admin.status-badge :tone="$category->is_active ? 'good' : 'neutral'" :label="$category->is_active ? 'Visible' : 'Hidden'" class="bg-white/90" /></span>
            </div>
            <div class="p-5">
                <p class="mono text-smoke">{{ $category->products_count }} {{ \Illuminate\Support\Str::plural('product', $category->products_count) }}</p>
                <h3 class="mt-2 font-semibold">{{ $category->name }}</h3>
                <p class="mt-1 line-clamp-2 text-sm text-ink/60">{{ $category->description }}</p>
                <div class="mt-4 flex items-center justify-between border-t border-ink/5 pt-4">
                    <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex items-center gap-2 text-sm font-semibold hover:underline"><x-icon name="pen-tool" /> Edit</a>
                    <a href="{{ $card['url'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-sm hover:underline"><x-icon name="external-link" /> View</a>
                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" x-data @submit="if (!confirm('Delete “{{ addslashes($category->name) }}”?')) $event.preventDefault()">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center gap-2 text-sm text-[#b5432f] hover:underline"><x-icon name="circle-x" /> Delete</button>
                    </form>
                </div>
            </div>
        </li>
    @endforeach
</ul>
@endsection
