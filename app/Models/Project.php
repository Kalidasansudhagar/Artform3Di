<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Project / case study shown on Home, Services and the Projects pages. */
#[Fillable(['title', 'slug', 'category', 'summary', 'requirement', 'challenge', 'solution', 'material_process', 'outcome', 'image', 'gallery', 'is_active', 'is_featured', 'sort_order'])]
class Project extends Model
{
    protected function casts(): array
    {
        return [
            'gallery' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** Every project gets a unique web address (used by /projects/{slug}). */
    protected static function booted(): void
    {
        static::saving(function (Project $project) {
            if (! $project->slug) {
                $base = Str::slug($project->title) ?: 'project';
                $slug = $base;
                for ($i = 2; static::query()->where('slug', $slug)->whereKeyNot($project->id)->exists(); $i++) {
                    $slug = "{$base}-{$i}";
                }
                $project->slug = $slug;
            }
        });
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** The array shape the home, services and projects views use. */
    public function toCatalogArray(): array
    {
        return [
            'title' => $this->title,
            'slug' => $this->slug,
            'category' => $this->category,
            'text' => $this->summary,
            'image' => $this->image ?: 'assets/images/projects/enclosure.svg',
            'gallery' => array_values(array_filter($this->gallery ?? [])),
            'featured' => $this->is_featured,
            'url' => $this->slug ? route('projects.show', $this->slug) : route('projects.index'),
            'requirement' => $this->requirement,
            'challenge' => $this->challenge,
            'solution' => $this->solution,
            'material_process' => $this->material_process,
            'outcome' => $this->outcome,
        ];
    }
}
