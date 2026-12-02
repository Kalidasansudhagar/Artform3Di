<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\Uploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Shop categories (collections): name, description, cover image, order and visibility. */
class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories.index', [
            'categories' => Category::query()->withCount('products')->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category(['is_active' => true, 'sort_order' => (int) Category::max('sort_order') + 1])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $category = new Category;
        $this->save($request, $category);

        return redirect()->route('admin.categories.index')->with('status', "“{$category->name}” added.");
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $this->save($request, $category);

        return redirect()->route('admin.categories.index')->with('status', "“{$category->name}” saved.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return back()->with('error', "“{$category->name}” still has products. Move them to another category (or hide the category) first.");
        }
        Uploads::delete([$category->image]);
        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', "“{$category->name}” deleted.");
    }

    private function save(Request $request, Category $category): void
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'alpha_dash', Rule::unique('categories', 'slug')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $oldSlug = $category->slug;
        $slug = ($data['slug'] ?? null) ?: ($category->slug ?: $this->uniqueSlug($data['name']));

        if ($request->hasFile('image')) {
            Uploads::delete([$category->image]);
            $category->image = Uploads::store([$request->file('image')], 'categories')[0];
        }

        $category->fill([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
        ])->save();

        // Products reference categories by slug; keep them attached when the web address changes.
        if ($oldSlug && $oldSlug !== $slug) {
            Product::query()->where('category', $oldSlug)->update(['category' => $slug]);
        }
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        for ($i = 2; Category::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
