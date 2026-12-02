<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Project;
use App\Support\Catalog;
use App\Support\Policies;
use App\Support\Services;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Public pages. Categories, products and projects come from the database
 * (managed in the admin panel) through Catalog, in the array shapes the views expect.
 */
class FrontendController extends Controller
{
    public function home(): View
    {
        $projects = Catalog::projects();
        $featured = array_values(array_filter($projects, fn ($p) => $p['featured']));

        return view('frontend.home', [
            'featured' => Catalog::products()->take(6)->values(),
            // The editorial project grid on the homepage is laid out for up to six tiles.
            'projects' => array_slice($featured ?: $projects, 0, 6),
            'collections' => Catalog::collections(),
            'services' => Services::all(),
        ]);
    }

    public function shop(): View
    {
        return $this->shopView();
    }

    public function category(string $category): View
    {
        $category = Category::query()->where('slug', $category)->where('is_active', true)->firstOrFail();

        return $this->shopView($category);
    }

    private function shopView(?Category $category = null): View
    {
        $products = Catalog::products();

        return view('frontend.shop', [
            'products' => $products,
            'categories' => Category::query()->visible()->pluck('name', 'slug')->all(),
            'collections' => Catalog::collections(),
            'category' => $category?->toCatalogArray(),
            'priceCeiling' => max(10000, (int) ceil(($products->max('price') ?? 0) / 1000) * 1000),
        ]);
    }

    public function product(string $slug): View
    {
        $product = Catalog::find($slug) ?? abort(404);

        return view('frontend.product-details', [
            'product' => $product,
            'related' => Catalog::related($product),
        ]);
    }

    public function services(): View
    {
        return view('frontend.services', [
            'services' => Services::all(),
            'projects' => collect(Catalog::projects())->values(),
        ]);
    }

    public function service(string $slug): View
    {
        $service = Services::find($slug) ?? abort(404);
        $projects = collect(Catalog::projects());
        // Projects whose category is this service (case studies are tagged with the service name).
        $related = $projects->filter(fn ($p) => in_array(strtolower($p['category']), [strtolower($service['short']), strtolower($service['title'])], true));

        return view('frontend.service', [
            'service' => $service,
            'others' => collect(Services::all())->except($slug)->values(),
            'projects' => ($related->isNotEmpty() ? $related : $projects)->take(3)->values(),
        ]);
    }

    public function projects(): View
    {
        return view('frontend.projects', ['projects' => Catalog::projects()]);
    }

    public function project(string $project): View
    {
        $model = Project::query()->where('slug', $project)->where('is_active', true)->firstOrFail();
        $data = $model->toCatalogArray();

        return view('frontend.project', [
            'project' => $data,
            'others' => collect(Catalog::projects())->reject(fn ($p) => $p['slug'] === $data['slug'])->take(3)->values(),
        ]);
    }

    public function facility(): View
    {
        return view('frontend.facility');
    }

    public function quality(): View
    {
        return view('frontend.quality');
    }

    public function corporate(): View
    {
        return view('frontend.corporate', [
            'products' => Catalog::products()->where('category', 'corporate-gifts-mementos')->take(4)->values(),
        ]);
    }

    public function about(): View
    {
        return view('frontend.about');
    }

    /** Contact page; ?product={slug} and ?type={enquiry type} pre-fill the quote form. */
    public function contact(Request $request): View
    {
        return view('frontend.contact', [
            'product' => $request->filled('product') ? Catalog::find($request->string('product')->toString()) : null,
            'type' => $request->string('type')->toString() ?: null,
        ]);
    }

    public function policy(string $policy): View
    {
        $key = Policies::bySlug($policy) ?? abort(404);

        return view('frontend.policy', [
            'title' => Policies::PAGES[$key]['title'],
            'html' => Policies::html($key),
        ]);
    }

    public function sitemap(): Response
    {
        $urls = collect([
            route('home'), route('services'), route('shop.index'), route('projects.index'), route('facility'),
            route('quality'), route('corporate'), route('about'), route('contact'),
        ])
            ->merge(collect(Services::all())->pluck('url'))
            ->merge(collect(Catalog::collections())->pluck('url'))
            ->merge(Catalog::products()->pluck('url'))
            ->merge(collect(Catalog::projects())->pluck('url'))
            ->merge(collect(Policies::PAGES)->map(fn ($p) => route('policy', $p['slug'])))
            ->unique()->values();

        return response()->view('frontend.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml');
    }
}
