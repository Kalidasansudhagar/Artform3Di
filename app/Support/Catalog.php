<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use App\Models\Project;
use Illuminate\Support\Collection;

/**
 * Shop and project content. Categories, products and projects live in the
 * database and are managed in the admin panel; the sample arrays below seed a
 * fresh install (`php artisan migrate --seed`) and can be edited or deleted.
 */
class Catalog
{
    /** Art direction for each placeholder: [variant, primary tone, alternate tone, seed]. */
    public const ART = [
        'ganesha-seated-study' => ['deity', 'bronze', 'stone', 1],
        'lakshmi-lotus-form' => ['deity', 'ivory', 'clay', 2],
        'nataraja-cosmic-ring' => ['deity', 'graphite', 'stone', 3],
        'serene-buddha' => ['deity', 'stone', 'graphite', 4],
        'om-resonance' => ['twist', 'bronze', 'stone', 2],
        'stillness-orb' => ['orb', 'ivory', 'clay', 1],
        'aurora-vessel' => ['vase', 'stone', 'graphite', 1],
        'helix-form-iii' => ['twist', 'graphite', 'stone', 5],
        'contour-vase' => ['vase', 'bronze', 'clay', 3],
        'the-thinker-bust' => ['bust', 'ivory', 'stone', 1],
        'dancer-in-motion' => ['figurine', 'bronze', 'stone', 2],
        'bespoke-portrait-bust' => ['bust', 'graphite', 'clay', 2],
        'custom-electronics-enclosure' => ['part', 'graphite', 'stone', 6],
        'replacement-part-reproduction' => ['part', 'stone', 'graphite', 7],
        'branded-desk-memento' => ['orb', 'bronze', 'graphite', 4],
        'event-award-trophy' => ['twist', 'bronze', 'ivory', 7],
        'cable-organiser-set' => ['part', 'clay', 'stone', 8],
        'headphone-stand' => ['vase', 'graphite', 'clay', 6],
    ];

    /** All categories as [slug => name] (one query per request). */
    public static function categories(): array
    {
        return once(fn () => Category::query()->orderBy('sort_order')->orderBy('id')->pluck('name', 'slug')->all());
    }

    /** Visible categories, in the array shape the shop and home views use. */
    public static function collections(): array
    {
        return Category::query()->visible()->get()->map(fn (Category $c) => $c->toCatalogArray())->all();
    }

    /** Visible products, in the array shape the shop views use. */
    public static function products(): Collection
    {
        return Product::query()->visible()->get()->map(fn (Product $p) => $p->toCatalogArray());
    }

    public static function find(string $slug): ?array
    {
        return Product::query()->where('is_active', true)->where('slug', $slug)->first()?->toCatalogArray();
    }

    public static function related(array $product, int $count = 4): Collection
    {
        return self::products()
            ->reject(fn ($p) => $p['slug'] === $product['slug'])
            ->sortByDesc(fn ($p) => $p['category'] === $product['category'])
            ->take($count)
            ->values();
    }

    /** Visible projects, in the array shape the home and services views use. */
    public static function projects(): array
    {
        return Project::query()->visible()->get()->map(fn (Project $p) => $p->toCatalogArray())->all();
    }

    /** Seed data: sample products until the client supplies their own. */
    public static function sampleProducts(): array
    {
        return array_map(fn (array $p) => $p + [
            'images' => ["assets/images/products/{$p['slug']}-1.svg", "assets/images/products/{$p['slug']}-2.svg", "assets/images/products/{$p['slug']}-3.svg"],
            'purchase_type' => 'buy',
            'options' => null,
        ], [
            ['slug' => 'ganesha-seated-study', 'name' => 'Ganesha — Seated Study', 'category' => 'sculptures-statues', 'price' => 14500, 'badge' => 'Signature', 'material' => 'PLA, painted antique bronze finish', 'dimensions' => 'H 24 × W 18 × D 14 cm', 'weight' => '0.9 kg',
                'options' => [['name' => 'Size', 'values' => [['label' => 'H 24 cm', 'price' => 0], ['label' => 'H 36 cm', 'price' => 6500]]], ['name' => 'Finish', 'values' => [['label' => 'Antique Bronze', 'price' => 0], ['label' => 'Ivory Marble', 'price' => 0], ['label' => 'Graphite', 'price' => 0]]]]],
            ['slug' => 'aurora-vessel', 'name' => 'Aurora Vessel', 'category' => 'home-desk-decor', 'price' => 11200, 'badge' => null, 'material' => 'PLA, matte stone-look finish', 'dimensions' => 'H 34 × Ø 18 cm', 'weight' => '0.9 kg'],
            ['slug' => 'the-thinker-bust', 'name' => 'The Thinker — Bust', 'category' => 'miniatures-personalised-gifts', 'price' => 16500, 'badge' => null, 'material' => 'PLA, painted ivory finish', 'dimensions' => 'H 28 × W 20 × D 15 cm', 'weight' => '1.1 kg'],
            ['slug' => 'lakshmi-lotus-form', 'name' => 'Lakshmi Lotus Form', 'category' => 'sculptures-statues', 'price' => 18900, 'badge' => 'New', 'material' => 'PLA, painted pearl ivory finish', 'dimensions' => 'H 30 × W 20 × D 16 cm', 'weight' => '1.2 kg'],
            ['slug' => 'helix-form-iii', 'name' => 'Helix Form III', 'category' => 'home-desk-decor', 'price' => 13400, 'badge' => 'New', 'material' => 'PETG, satin graphite finish', 'dimensions' => 'H 40 × W 16 × D 16 cm', 'weight' => '0.7 kg'],
            ['slug' => 'stillness-orb', 'name' => 'Stillness Orb', 'category' => 'home-desk-decor', 'price' => 7900, 'badge' => 'Limited', 'material' => 'PLA, ivory finish on a printed pedestal', 'dimensions' => 'H 20 × Ø 14 cm', 'weight' => '0.6 kg'],
            ['slug' => 'serene-buddha', 'name' => 'Serene Buddha', 'category' => 'sculptures-statues', 'price' => 12800, 'badge' => null, 'material' => 'PLA, matte sandstone finish', 'dimensions' => 'H 22 × W 18 × D 13 cm', 'weight' => '0.8 kg'],
            ['slug' => 'dancer-in-motion', 'name' => 'Dancer in Motion', 'category' => 'miniatures-personalised-gifts', 'price' => 10900, 'badge' => null, 'material' => 'PLA, painted bronze finish', 'dimensions' => 'H 32 × W 10 × D 10 cm', 'weight' => '0.4 kg'],
            ['slug' => 'contour-vase', 'name' => 'Contour Vase', 'category' => 'home-desk-decor', 'price' => 8700, 'badge' => null, 'material' => 'PLA, warm bronze finish', 'dimensions' => 'H 26 × Ø 16 cm', 'weight' => '0.5 kg'],
            ['slug' => 'nataraja-cosmic-ring', 'name' => 'Nataraja Cosmic Ring', 'category' => 'sculptures-statues', 'price' => 22000, 'badge' => null, 'material' => 'PLA, graphite metallic finish', 'dimensions' => 'H 36 × W 32 × D 12 cm', 'weight' => '1.4 kg'],
            ['slug' => 'om-resonance', 'name' => 'Om Resonance', 'category' => 'sculptures-statues', 'price' => 9600, 'badge' => null, 'material' => 'PLA, brushed bronze finish', 'dimensions' => 'H 28 × W 12 × D 12 cm', 'weight' => '0.5 kg'],
            ['slug' => 'bespoke-portrait-bust', 'name' => 'Bespoke Portrait Bust', 'category' => 'miniatures-personalised-gifts', 'price' => 24000, 'badge' => 'Made to order', 'material' => 'Modelled from your references; material and finish of your choice', 'dimensions' => 'Made to your specification', 'weight' => 'Varies', 'purchase_type' => 'quote'],
            ['slug' => 'custom-electronics-enclosure', 'name' => 'Custom Electronics Enclosure', 'category' => 'engineering-functional-parts', 'price' => null, 'badge' => 'Made to order', 'material' => 'PETG, ABS or ASA', 'dimensions' => 'Made to your PCB and connectors', 'weight' => 'Varies', 'purchase_type' => 'quote'],
            ['slug' => 'replacement-part-reproduction', 'name' => 'Replacement Part Reproduction', 'category' => 'engineering-functional-parts', 'price' => null, 'badge' => 'Made to order', 'material' => 'Chosen for the part’s use', 'dimensions' => 'From your sample or drawing', 'weight' => 'Varies', 'purchase_type' => 'quote'],
            ['slug' => 'branded-desk-memento', 'name' => 'Branded Desk Memento', 'category' => 'corporate-gifts-mementos', 'price' => null, 'badge' => 'Bulk orders', 'material' => 'PLA, two-colour print', 'dimensions' => 'Approx. 10 × 10 × 6 cm', 'weight' => '0.1 kg', 'purchase_type' => 'quote'],
            ['slug' => 'event-award-trophy', 'name' => 'Event Award Trophy', 'category' => 'corporate-gifts-mementos', 'price' => null, 'badge' => null, 'material' => 'PLA, painted finish', 'dimensions' => 'H 20–30 cm', 'weight' => 'Varies', 'purchase_type' => 'quote'],
            ['slug' => 'cable-organiser-set', 'name' => 'Cable Organiser Set', 'category' => 'utility-products', 'price' => 499, 'badge' => null, 'material' => 'PETG', 'dimensions' => 'Set of 6 clips', 'weight' => '0.05 kg',
                'options' => [['name' => 'Colour', 'values' => [['label' => 'Black', 'price' => 0], ['label' => 'White', 'price' => 0], ['label' => 'Grey', 'price' => 0]]]]],
            ['slug' => 'headphone-stand', 'name' => 'Headphone Stand', 'category' => 'utility-products', 'price' => 1299, 'badge' => null, 'material' => 'PLA', 'dimensions' => 'H 26 × W 12 cm', 'weight' => '0.2 kg',
                'options' => [['name' => 'Colour', 'values' => [['label' => 'Black', 'price' => 0], ['label' => 'Gold', 'price' => 150]]]]],
        ]);
    }

    /** Seed data: sample case studies — replace with genuine, customer-approved projects. */
    public static function sampleProjects(): array
    {
        return [
            ['title' => 'Statues & Miniatures', 'category' => 'Miniatures & Sculptures', 'text' => 'Statues, sculptures, miniatures and display models, with painting available on selected pieces.', 'image' => 'assets/images/projects/heritage-relief.svg',
                'requirement' => 'A detailed display statue from a reference image, sized for a pooja room shelf.', 'challenge' => 'Fine facial detail and thin ornaments that are fragile when printed in one piece.', 'solution' => 'Modelled in CAD, split into sections for strength and print quality, then assembled and hand painted.', 'material_process' => 'PLA · FDM 3D printing · painting', 'outcome' => 'A finished, painted statue delivered ready to display.'],
            ['title' => 'Engineering Components', 'category' => 'Engineering Projects', 'text' => 'Brackets, mounts, enclosures and custom components — including drone and RC parts — designed in CAD and printed in engineering materials.', 'image' => 'assets/images/projects/enclosure.svg',
                'requirement' => 'Mounts and brackets for a custom build, matching existing hole patterns.', 'challenge' => 'Parts had to be light but stiff, and fit first time.', 'solution' => 'CAD design with test prints for fit, then final parts in an engineering material.', 'material_process' => 'PETG / Nylon · FDM 3D printing', 'outcome' => 'Functional parts fitted to the assembly.'],
            ['title' => 'Parts Restoration', 'category' => 'Reverse Engineering', 'text' => 'Broken or unavailable plastic parts recreated from a sample, measurements or photographs.', 'image' => 'assets/images/projects/enclosure.svg',
                'requirement' => 'Replace a broken plastic part that is no longer available.', 'challenge' => 'Only the damaged original was available as a reference.', 'solution' => 'Measured the sample, rebuilt the geometry in CAD and printed a test fit before the final part.', 'material_process' => 'ABS / PETG · FDM 3D printing', 'outcome' => 'A working replacement part.'],
            ['title' => 'Personalised Gifts', 'category' => 'Corporate Gifting', 'text' => 'Name-based and design-led gifts, keepsakes and desk accessories.', 'image' => 'assets/images/projects/vessel-series.svg',
                'requirement' => 'Personalised keepsakes with names and logos.', 'challenge' => 'Consistent quality across a batch.', 'solution' => 'One approved design, printed as a batch on multiple machines.', 'material_process' => 'PLA · FDM 3D printing', 'outcome' => 'A matching set of personalised gifts.'],
            ['title' => 'CAD Design & Modelling', 'category' => 'CAD/CAM Designing', 'text' => 'Part modelling in SolidWorks and Fusion 360 for products, student projects and prototypes.', 'image' => 'assets/images/projects/portrait-bust.svg',
                'requirement' => 'Turn a hand sketch into a manufacturable 3D model.', 'challenge' => 'Missing dimensions and unclear details in the sketch.', 'solution' => 'Clarified the requirement, modelled the part and shared the model for approval.', 'material_process' => 'SolidWorks / Fusion 360', 'outcome' => 'An approved CAD model ready for printing.'],
            ['title' => 'Enclosures & Prototypes', 'category' => 'Rapid Prototyping', 'text' => 'IoT enclosures, product housings and functional prototypes for fit and design iteration.', 'image' => 'assets/images/services/rapid-prototyping.svg',
                'requirement' => 'An enclosure prototype for an electronics board.', 'challenge' => 'Accurate cut-outs for ports and mounting points.', 'solution' => 'Designed around the board, printed and revised after a fit check.', 'material_process' => 'PETG · FDM 3D printing', 'outcome' => 'A prototype enclosure for testing and evaluation.'],
        ];
    }
}
