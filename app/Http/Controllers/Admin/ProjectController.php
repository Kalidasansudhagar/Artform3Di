<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Support\Uploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(): View
    {
        return view('admin.projects.index', [
            'projects' => Project::query()->orderBy('sort_order')->orderBy('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.projects.form', ['project' => new Project(['is_active' => true, 'sort_order' => Project::max('sort_order') + 1])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $project = new Project;
        $this->save($request, $project);

        return redirect()->route('admin.projects.index')->with('status', "“{$project->title}” added.");
    }

    public function edit(Project $project): View
    {
        return view('admin.projects.form', ['project' => $project]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        $this->save($request, $project);

        return redirect()->route('admin.projects.index')->with('status', "“{$project->title}” saved.");
    }

    public function destroy(Project $project): RedirectResponse
    {
        Uploads::delete([$project->image]);
        $project->delete();

        return redirect()->route('admin.projects.index')->with('status', "“{$project->title}” deleted.");
    }

    private function save(Request $request, Project $project): void
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', 'alpha_dash', \Illuminate\Validation\Rule::unique('projects', 'slug')->ignore($project->id)],
            'category' => ['required', 'string', 'max:80'],
            'summary' => ['required', 'string', 'max:400'],
            'requirement' => ['nullable', 'string', 'max:2000'],
            'challenge' => ['nullable', 'string', 'max:2000'],
            'solution' => ['nullable', 'string', 'max:2000'],
            'material_process' => ['nullable', 'string', 'max:190'],
            'outcome' => ['nullable', 'string', 'max:2000'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_gallery' => ['array'],
            'remove_gallery.*' => ['string'],
            'gallery' => ['array', 'max:6'],
            'gallery.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $remove = $data['remove_gallery'] ?? [];
        $gallery = array_values(array_diff($project->gallery ?? [], $remove));
        $uploaded = Uploads::store($request->file('gallery', []), 'projects');
        $gallery = array_slice([...$gallery, ...$uploaded], 0, 6);
        Uploads::delete([...$remove, ...array_diff($uploaded, $gallery)]);

        $image = $project->image;
        if ($request->hasFile('image')) {
            Uploads::delete([$project->image]);
            $image = Uploads::store([$request->file('image')], 'projects')[0];
        }

        $project->fill([
            'title' => $data['title'],
            'slug' => ($data['slug'] ?? null) ?: ($project->slug ?: $this->uniqueSlug($data['title'])),
            'category' => $data['category'],
            'summary' => $data['summary'],
            'requirement' => $data['requirement'] ?? null,
            'challenge' => $data['challenge'] ?? null,
            'solution' => $data['solution'] ?? null,
            'material_process' => $data['material_process'] ?? null,
            'outcome' => $data['outcome'] ?? null,
            'gallery' => $gallery ?: null,
            'is_featured' => $request->boolean('is_featured'),
            'sort_order' => $data['sort_order'] ?? 0,
            'is_active' => $request->boolean('is_active'),
            'image' => $image,
        ])->save();
    }

    private function uniqueSlug(string $title): string
    {
        $base = \Illuminate\Support\Str::slug($title) ?: 'project';
        $slug = $base;
        for ($i = 2; Project::query()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
