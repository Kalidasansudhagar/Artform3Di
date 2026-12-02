@extends('layouts.admin')

@section('title', $category->exists ? 'Edit category' : 'Add category')

@section('content')
<a href="{{ route('admin.categories.index') }}" class="inline-flex items-center gap-2 text-sm text-ink/60 hover:text-ink"><x-icon name="arrow-left" /> All categories</a>

<form method="POST" enctype="multipart/form-data"
      action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}"
      class="mt-6 grid gap-4 xl:grid-cols-12">
    @csrf
    @if ($category->exists) @method('PUT') @endif

    <section class="admin-card space-y-5 xl:col-span-8">
        <h2 class="font-semibold">Details</h2>
        <x-admin.input name="name" label="Category name" :value="old('name', $category->name)" required maxlength="120" />
        <x-admin.input name="slug" label="Web address (optional)" :value="old('slug', $category->slug)" hint="Used in /shop/collection/… — leave empty to create it from the name." />
        <x-admin.input name="description" label="Short description" type="textarea" rows="3" :value="old('description', $category->description)" hint="Shown on the collection cover and page." />
    </section>

    <aside class="space-y-4 xl:col-span-4">
        <section class="admin-card space-y-5" x-data="{ file: null }">
            <h2 class="font-semibold">Cover image</h2>
            <img src="{{ asset($category->image ?: 'assets/images/collections/sculptures-statues.svg') }}" alt="" class="aspect-[4/5] w-full rounded-lg object-cover">
            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-dashed border-ink/20 px-4 py-4 text-sm transition hover:border-ink/50">
                <x-icon name="upload" class="text-lg text-brass" />
                <span x-text="file ? file : 'Upload a new cover (JPG, PNG, WebP)'">Upload a new cover (JPG, PNG, WebP)</span>
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="file = $event.target.files[0]?.name">
            </label>
            @error('image')<p class="text-xs text-[#b5432f]">{{ $message }}</p>@enderror
        </section>
        <section class="admin-card space-y-5">
            <x-admin.input name="sort_order" label="Sort order" type="number" min="0" :value="old('sort_order', $category->sort_order)" hint="Lower numbers appear first." />
            <label class="flex cursor-pointer items-center gap-3 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-ink" @checked(old('is_active', $category->is_active))>
                Show on the website
            </label>
        </section>
        <button type="submit" class="btn btn-dark btn-lg w-full"><span>{{ $category->exists ? 'Save category' : 'Add category' }}</span><span class="btn-icon"><x-icon name="check" /></span></button>
    </aside>
</form>
@endsection
