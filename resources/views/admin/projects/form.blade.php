@extends('layouts.admin')

@section('title', $project->exists ? 'Edit project' : 'Add project')

@section('content')
<a href="{{ route('admin.projects.index') }}" class="inline-flex items-center gap-2 text-sm text-ink/60 hover:text-ink"><x-icon name="arrow-left" /> All projects</a>

<form method="POST" enctype="multipart/form-data"
      action="{{ $project->exists ? route('admin.projects.update', $project) : route('admin.projects.store') }}"
      class="mt-6 grid gap-4 xl:grid-cols-12">
    @csrf
    @if ($project->exists) @method('PUT') @endif

    <section class="admin-card space-y-5 xl:col-span-8">
        <h2 class="font-semibold">Project</h2>
        <x-admin.input name="title" label="Title" :value="old('title', $project->title)" required maxlength="160" />
        <div class="grid gap-5 sm:grid-cols-2">
            <x-admin.input name="category" label="Category" :value="old('category', $project->category)" required maxlength="80" list="project-categories" hint="Use a service name to show it on that service’s page." />
            <x-admin.input name="slug" label="Web address (optional)" :value="old('slug', $project->slug)" hint="Leave empty to create it from the title." />
        </div>
        <datalist id="project-categories">
            @foreach (\App\Support\Services::LIST as $service)<option value="{{ $service['short'] }}">@endforeach
        </datalist>
        <x-admin.input name="summary" label="Short description" type="textarea" rows="3" :value="old('summary', $project->summary)" required maxlength="400" hint="One or two sentences: the requirement and what was delivered." />

        <div x-data="{ name: '' }">
            <p class="text-sm font-medium">Image</p>
            <div class="mt-2 grid gap-4 sm:grid-cols-[12rem_1fr] sm:items-center">
                <img src="{{ asset($project->toCatalogArray()['image']) }}" alt="" class="aspect-[7/5] w-full rounded-lg object-cover">
                <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-dashed border-ink/20 px-4 py-4 text-sm transition hover:border-ink/50">
                    <x-icon name="upload" class="text-lg text-brass" />
                    <span x-text="name || '{{ $project->image ? 'Replace image' : 'Choose an image' }}'"></span>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="name = $event.target.files[0]?.name ?? ''">
                </label>
            </div>
            <p class="mt-1.5 text-xs text-smoke">JPG, PNG or WebP, max 4 MB. A wide (landscape) photo works best.</p>
            @error('image')<p class="mt-2 text-xs text-[#b5432f]">{{ $message }}</p>@enderror
        </div>
    </section>

    <section class="admin-card space-y-5 xl:col-span-8">
        <div>
            <h2 class="font-semibold">Case study</h2>
            <p class="mt-1 text-sm text-smoke">Shown on the project’s own page. Publish only genuine projects and customer-approved images.</p>
        </div>
        <x-admin.input name="requirement" label="Customer requirement" type="textarea" rows="3" :value="old('requirement', $project->requirement)" />
        <x-admin.input name="challenge" label="Design challenge" type="textarea" rows="3" :value="old('challenge', $project->challenge)" />
        <x-admin.input name="solution" label="Solution" type="textarea" rows="3" :value="old('solution', $project->solution)" />
        <x-admin.input name="material_process" label="Material / process" :value="old('material_process', $project->material_process)" placeholder="PETG · FDM 3D printing" />
        <x-admin.input name="outcome" label="Final output" type="textarea" rows="2" :value="old('outcome', $project->outcome)" />

        <div x-data="{ files: [] }">
            <p class="text-sm font-medium">Gallery (up to 6 photos)</p>
            @if ($project->gallery)
                <ul class="mt-3 grid grid-cols-3 gap-3 sm:grid-cols-6">
                    @foreach ($project->gallery as $image)
                        <li x-data="{ remove: false }">
                            <img src="{{ asset($image) }}" alt="" class="aspect-square w-full rounded-lg object-cover transition" :class="remove && 'opacity-30'">
                            <label class="mt-1 flex cursor-pointer items-center gap-1.5 text-xs"><input type="checkbox" name="remove_gallery[]" value="{{ $image }}" x-model="remove" class="accent-[#b5432f]"> Remove</label>
                        </li>
                    @endforeach
                </ul>
            @endif
            <label class="mt-3 flex cursor-pointer items-center gap-3 rounded-lg border border-dashed border-ink/20 px-4 py-4 text-sm transition hover:border-ink/50">
                <x-icon name="upload" class="text-lg text-brass" />
                <span x-text="files.length ? files.length + ' photo(s) selected' : 'Add gallery photos'">Add gallery photos</span>
                <input type="file" name="gallery[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" @change="files = [...$event.target.files]">
            </label>
            @error('gallery')<p class="mt-2 text-xs text-[#b5432f]">{{ $message }}</p>@enderror
            @error('gallery.*')<p class="mt-2 text-xs text-[#b5432f]">{{ $message }}</p>@enderror
        </div>
    </section>

    <aside class="space-y-4 xl:col-span-4 xl:col-start-9 xl:row-span-2 xl:row-start-1">
        <section class="admin-card space-y-5">
            <h2 class="font-semibold">Visibility</h2>
            <x-admin.input name="sort_order" label="Sort order" type="number" min="0" :value="old('sort_order', $project->sort_order)" hint="Lower numbers appear first." />
            <label class="flex cursor-pointer items-center gap-3 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-ink" @checked(old('is_active', $project->is_active))>
                Show on the website
            </label>
            <label class="flex cursor-pointer items-center gap-3 text-sm">
                <input type="hidden" name="is_featured" value="0">
                <input type="checkbox" name="is_featured" value="1" class="h-4 w-4 accent-ink" @checked(old('is_featured', $project->is_featured ?? true))>
                Feature on the homepage
            </label>
        </section>
        <button type="submit" class="btn btn-dark btn-lg w-full"><span>{{ $project->exists ? 'Save project' : 'Add project' }}</span><span class="btn-icon"><x-icon name="check" /></span></button>
        @if ($project->exists && $project->is_active && $project->slug)
            <x-button :href="route('projects.show', $project->slug)" target="_blank" rel="noopener" variant="outline-dark" icon="external-link" class="w-full">View on website</x-button>
        @endif
    </aside>
</form>
@endsection
