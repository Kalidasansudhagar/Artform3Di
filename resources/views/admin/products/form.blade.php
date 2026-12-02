@extends('layouts.admin')

@section('title', $product->exists ? 'Edit product' : 'Add product')

@section('content')
<a href="{{ route('admin.products.index') }}" class="inline-flex items-center gap-2 text-sm text-ink/60 hover:text-ink"><x-icon name="arrow-left" /> All products</a>

<form method="POST" enctype="multipart/form-data"
      action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
      class="mt-6 grid gap-4 xl:grid-cols-12">
    @csrf
    @if ($product->exists) @method('PUT') @endif

    <div class="space-y-4 xl:col-span-8">
        <section class="admin-card space-y-5">
            <h2 class="font-semibold">Details</h2>
            <x-admin.input name="name" label="Product name" :value="old('name', $product->name)" required maxlength="160" />
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="category" class="text-sm font-medium">Category</label>
                    <select id="category" name="category" class="admin-input mt-2" required>
                        @foreach (\App\Support\Catalog::categories() as $key => $label)
                            <option value="{{ $key }}" @selected(old('category', $product->category) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('category')<p class="mt-2 text-xs text-[#b5432f]">{{ $message }}</p>@enderror
                </div>
                <x-admin.input name="slug" label="Web address (optional)" :value="old('slug', $product->slug)" hint="Leave empty to create it from the name." />
            </div>
            <x-admin.input name="summary" label="Short summary" type="textarea" rows="2" :value="old('summary', $product->summary)" hint="Shown under the product name on its page." />
            <x-admin.input name="description" label="Description" type="textarea" rows="5" :value="old('description', $product->description)" />
        </section>

        <section class="admin-card space-y-5">
            <h2 class="font-semibold">Specifications</h2>
            <div class="grid gap-5 sm:grid-cols-3">
                <x-admin.input name="material" label="Material & finish" :value="old('material', $product->material)" />
                <x-admin.input name="dimensions" label="Dimensions" :value="old('dimensions', $product->dimensions)" placeholder="H 24 × W 18 × D 14 cm" />
                <x-admin.input name="weight" label="Weight" :value="old('weight', $product->weight)" placeholder="0.9 kg" />
            </div>
        </section>

        @php
            $groups = old('options') ?? collect($product->variantGroups())->map(fn ($g) => [
                'name' => $g['name'],
                'values' => collect($g['values'])->map(fn ($v) => $v['label'].($v['price'] ? ' + '.$v['price'] : ''))->implode("\n"),
            ])->all();
        @endphp
        <section class="admin-card space-y-5" x-data="{ groups: @js(array_values($groups)) }">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="font-semibold">Variants</h2>
                    <p class="mt-1 text-sm text-smoke">Sizes, colours, materials or finishes customers choose from. One option per line; add an extra charge with “+”, e.g. <span class="font-mono text-xs">H 36 cm + 6500</span>.</p>
                </div>
                <button type="button" class="btn btn-outline-dark btn-sm shrink-0" @click="groups.push({ name: '', values: '' })" x-show="groups.length < 5"><span>Add option</span><span class="btn-icon"><x-icon name="plus" /></span></button>
            </div>
            <template x-for="(group, i) in groups" :key="i">
                <div class="grid gap-3 rounded-xl bg-[#faf8f4] p-4 sm:grid-cols-[12rem_1fr_auto]">
                    <input type="text" :name="`options[${i}][name]`" x-model="group.name" placeholder="Size, Colour, Material…" class="admin-input" aria-label="Option name">
                    <textarea :name="`options[${i}][values]`" x-model="group.values" rows="3" placeholder="One option per line" class="admin-input" aria-label="Option values"></textarea>
                    <button type="button" class="self-start text-xs font-semibold text-[#b5432f] hover:underline" @click="groups.splice(i, 1)">Remove</button>
                </div>
            </template>
            <p x-show="!groups.length" class="text-sm text-smoke">No variants — customers buy the product as described.</p>
            @error('options')<p class="text-xs text-[#b5432f]">{{ $message }}</p>@enderror
        </section>

        {{-- Images: saved ones (tick to remove) + previews of newly chosen ones. Choosing again adds to the selection. --}}
        <section class="admin-card space-y-5" x-data="{
            max: {{ \App\Http\Controllers\Admin\ProductController::MAX_IMAGES }},
            saved: {{ count($product->images ?? []) }},
            removed: [],
            files: [],
            note: '',
            get slots() { return this.max - (this.saved - this.removed.length) - this.files.length },
            add(event) {
                const picked = [...event.target.files];
                const room = Math.max(0, this.slots);
                picked.slice(0, room).forEach((file) => this.files.push({ file, url: URL.createObjectURL(file) }));
                this.note = picked.length > room ? `Only ${this.max} images are allowed per product — ${picked.length - room} not added.` : '';
                this.sync();
            },
            drop(index) {
                URL.revokeObjectURL(this.files[index].url);
                this.files.splice(index, 1);
                this.note = '';
                this.sync();
            },
            sync() {
                const list = new DataTransfer();
                this.files.forEach((f) => list.items.add(f.file));
                this.$refs.input.files = list.files;
            },
        }">
            <div>
                <h2 class="font-semibold">Images</h2>
                <p class="mt-1 text-sm text-smoke">Up to {{ \App\Http\Controllers\Admin\ProductController::MAX_IMAGES }} images (JPG, PNG or WebP, max 4 MB each). The first image is the main photo.</p>
            </div>

            <ul class="grid grid-cols-3 gap-3 sm:grid-cols-4" x-show="saved || files.length">
                @foreach ($product->images ?? [] as $image)
                    <li class="relative">
                        <img src="{{ asset($image) }}" alt="" class="aspect-[4/5] w-full rounded-lg object-cover transition" :class="removed.includes(@js($image)) && 'opacity-30'">
                        @if ($loop->first)<span class="absolute top-2 left-2 rounded-full bg-ink/80 px-2 py-0.5 text-[10px] font-semibold text-paper">Main</span>@endif
                        <label class="mt-2 flex cursor-pointer items-center gap-2 text-xs">
                            <input type="checkbox" name="remove_images[]" value="{{ $image }}" x-model="removed" class="accent-[#b5432f]"> Remove
                        </label>
                    </li>
                @endforeach
                <template x-for="(item, i) in files" :key="item.url">
                    <li class="relative">
                        <img :src="item.url" alt="" class="aspect-[4/5] w-full rounded-lg object-cover ring-2 ring-brass">
                        <span class="absolute top-2 left-2 rounded-full bg-brass px-2 py-0.5 text-[10px] font-semibold text-ink">New</span>
                        <button type="button" @click="drop(i)" class="mt-2 flex items-center gap-1.5 text-xs text-[#b5432f] hover:underline"><x-icon name="x" /> Remove</button>
                        <p class="truncate text-[11px] text-smoke" x-text="item.file.name"></p>
                    </li>
                </template>
            </ul>

            <label x-show="slots > 0" class="flex cursor-pointer items-center gap-3 rounded-lg border border-dashed border-ink/20 px-4 py-4 text-sm transition hover:border-ink/50">
                <x-icon name="upload" class="text-lg text-brass" />
                <span x-text="files.length ? `${files.length} new image(s) — add more (${slots} left)` : 'Choose images to upload'">Choose images to upload</span>
                <input type="file" x-ref="input" name="new_images[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only" @change="add($event)">
            </label>
            <p x-show="slots <= 0" class="text-sm text-smoke">Image limit reached — remove an image to add another.</p>
            <p x-show="note" x-text="note" class="text-xs text-[#b5432f]"></p>
            @error('new_images')<p class="text-xs text-[#b5432f]">{{ $message }}</p>@enderror
            @error('new_images.*')<p class="text-xs text-[#b5432f]">{{ $message }}</p>@enderror
        </section>
    </div>

    <aside class="space-y-4 xl:col-span-4">
        <section class="admin-card space-y-5">
            <h2 class="font-semibold">Price & visibility</h2>
            <fieldset>
                <legend class="text-sm font-medium">How customers order</legend>
                <div class="mt-2 space-y-2">
                    @foreach (['buy' => ['Buy online', 'Add to Cart, Buy Now and checkout (needs a price).'], 'quote' => ['Custom / quote', 'Shows “Enquire for Customisation” — for custom design, sizes or project pricing.']] as $value => [$label, $hint])
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg p-3 ring-1 ring-ink/10 has-[:checked]:ring-ink">
                            <input type="radio" name="purchase_type" value="{{ $value }}" class="mt-1 accent-ink" @checked(old('purchase_type', $product->purchase_type ?? 'buy') === $value)>
                            <span><span class="block text-sm font-medium">{{ $label }}</span><span class="block text-xs text-smoke">{{ $hint }}</span></span>
                        </label>
                    @endforeach
                </div>
                @error('purchase_type')<p class="mt-2 text-xs text-[#b5432f]">{{ $message }}</p>@enderror
            </fieldset>
            <x-admin.input name="price" label="Price (₹)" type="number" min="0" step="1" :value="old('price', $product->price)" hint="Base price. For quote products it shows as “From ₹…”; leave empty for “Price on request”." />
            <x-admin.input name="badge" label="Badge (optional)" :value="old('badge', $product->badge)" placeholder="New, Limited…" />
            <x-admin.input name="sort_order" label="Sort order" type="number" min="0" :value="old('sort_order', $product->sort_order)" hint="Lower numbers appear first." />
            <label class="flex cursor-pointer items-center gap-3 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="h-4 w-4 accent-ink" @checked(old('is_active', $product->is_active))>
                Show in the shop
            </label>
        </section>

        <div class="flex flex-col gap-3">
            <button type="submit" class="btn btn-dark btn-lg w-full"><span>{{ $product->exists ? 'Save product' : 'Add product' }}</span><span class="btn-icon"><x-icon name="check" /></span></button>
            @if ($product->exists && $product->is_active)
                <x-button :href="route('shop.show', $product->slug)" target="_blank" rel="noopener" variant="outline-dark" icon="external-link" class="w-full">View on website</x-button>
            @endif
        </div>
    </aside>
</form>
@endsection
