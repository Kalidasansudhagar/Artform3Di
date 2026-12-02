<?php

namespace App\Support;

/**
 * The eight service offerings from the client brief. Each has its own page at
 * /services/{slug}; the home page, Services page, header menu and footer all
 * read from this list.
 */
class Services
{
    public const LIST = [
        '3d-printing' => [
            'title' => '3D Printing Services',
            'short' => '3D Printing',
            'seo_title' => '3D Printing Services in Chennai',
            'summary' => 'High-quality 3D printing for prototypes, functional components, customised products and small-batch manufacturing.',
            'intro' => 'Our FDM print farm in Sholinganallur turns your STL, STEP or CAD files into physical parts — from a single prototype to a small production batch. We help choose the material, orientation and settings for how the part will be used.',
            'points' => ['Printing from STL, STEP, OBJ or 3MF files', 'Prototypes, functional parts and customised products', 'Multiple machines for parallel jobs and small batches', 'Material advice for strength, heat, flexibility and finish'],
            'image' => 'assets/images/services/3d-printing.svg',
            'enquiry' => '3D Printing',
        ],
        'cad-cam-designing' => [
            'title' => 'CAD/CAM Designing',
            'short' => 'CAD/CAM Designing',
            'seo_title' => 'CAD/CAM Designing & SolidWorks Modelling Chennai',
            'summary' => '3D modelling, product design, mechanical components and CAD development using industry-standard design tools.',
            'intro' => 'Do not have a 3D file yet? Our designers model parts and products in SolidWorks and Fusion 360 from a sketch, drawing, photograph or physical sample, and prepare them for manufacturing.',
            'points' => ['3D modelling from sketches, drawings or samples', 'Product design and design changes', 'Mechanical components and assemblies', 'Print-ready and manufacturing-ready models'],
            'image' => 'assets/images/services/custom-modelling.svg',
            'enquiry' => 'CAD Designing',
        ],
        'rapid-prototyping' => [
            'title' => 'Rapid Prototyping',
            'short' => 'Rapid Prototyping',
            'seo_title' => 'Rapid Prototyping Services in Chennai',
            'summary' => 'Physical prototypes for product development, testing, evaluation and design validation.',
            'intro' => 'Hold your design in your hand before committing to tooling or production. We print prototypes for fit checks, form studies and functional tests, and turn design revisions around quickly.',
            'points' => ['Form, fit and function prototypes', 'Quick design iterations', 'Prototypes for startups, R&D teams and students', 'Validation before production'],
            'image' => 'assets/images/services/rapid-prototyping.svg',
            'enquiry' => 'Prototyping',
        ],
        'reverse-engineering' => [
            'title' => 'Reverse Engineering',
            'short' => 'Reverse Engineering',
            'seo_title' => 'Reverse Engineering & Part Reproduction in Chennai',
            'summary' => 'Recreating damaged, discontinued or unavailable components through measurement, modelling and manufacturing.',
            'intro' => 'When a plastic part breaks and a replacement is no longer available, we measure the original, rebuild it in CAD and print a replacement — with a test fit before the final part where needed.',
            'points' => ['Measurement and modelling from a sample', 'Recreation of broken or discontinued parts', 'Improvements to weak or failed areas', 'Test fit before final production'],
            'image' => 'assets/images/services/reverse-engineering.svg',
            'enquiry' => 'Custom Manufacturing',
            'note' => 'Feasibility depends on geometry, material, loading and temperature. Reproduced parts are not certified or OEM-equivalent; safety-critical parts need engineering validation.',
        ],
        'engineering-projects' => [
            'title' => 'Engineering Projects',
            'short' => 'Engineering Projects',
            'seo_title' => 'Engineering Projects & Custom Components in Chennai',
            'summary' => 'Custom mechanical components, assemblies and engineering-focused manufacturing solutions.',
            'intro' => 'We support engineers, institutions and students with custom components and assemblies — brackets, mounts, enclosures, fixtures, and drone and RC parts — designed and printed in engineering materials.',
            'points' => ['Custom mechanical components and assemblies', 'Fixtures, jigs, brackets and mounts', 'Electronics and IoT enclosures', 'Academic and research project parts'],
            'image' => 'assets/images/services/engineering-projects.svg',
            'enquiry' => 'Custom Manufacturing',
        ],
        'custom-manufacturing' => [
            'title' => 'Custom Manufacturing',
            'short' => 'Custom Manufacturing',
            'seo_title' => 'Custom & Small-Batch Manufacturing in Chennai',
            'summary' => 'Flexible production for customised components, low-volume orders and specialised requirements.',
            'intro' => 'Our print farm runs jobs in parallel, making low-volume and customised production practical without moulds or tooling. Quantities and lead times are confirmed after a project review.',
            'points' => ['Low-volume and small-batch production', 'Customised and personalised parts', 'Pilot runs before larger production', 'Capacity confirmed per project'],
            'image' => 'assets/images/services/custom-manufacturing.svg',
            'enquiry' => 'Custom Manufacturing',
        ],
        'miniatures-sculptures' => [
            'title' => 'Miniatures & Sculptures',
            'short' => 'Miniatures & Sculptures',
            'seo_title' => 'Miniatures, Statues & Sculptures 3D Printing in Chennai',
            'summary' => 'Detailed figurines, statues, miniatures, personalised models and creative 3D printed products.',
            'intro' => 'From detailed figurines to large statues printed in sections, we produce creative pieces from your references or our designs, with painting and finishing available on selected pieces.',
            'points' => ['Figurines, miniatures and scale models', 'Statues and sculptures, printed in sections if needed', 'Personalised and portrait models', 'Painting and finishing, quoted separately'],
            'image' => 'assets/images/services/art-decor.svg',
            'enquiry' => 'Product Customisation',
        ],
        'corporate-gifting' => [
            'title' => 'Corporate Gifting',
            'short' => 'Corporate Gifting',
            'seo_title' => 'Corporate Gifts & Custom Mementos in Chennai',
            'summary' => 'Custom corporate gifts, branded products, event mementos, awards and promotional merchandise.',
            'intro' => 'Gifts and mementos designed around your brand or event — from a single award to a batch of employee gifts — with a sample for approval before production.',
            'points' => ['Branded desk items and gifts', 'Event mementos and awards', 'Employee and client gifts', 'Bulk quantities, subject to project review'],
            'image' => 'assets/images/services/corporate-gifting.svg',
            'enquiry' => 'Corporate Gifting',
        ],
    ];

    /** Enquiry types offered on the quote forms. */
    public const ENQUIRY_TYPES = ['3D Printing', 'CAD Designing', 'Prototyping', 'Custom Manufacturing', 'Corporate Gifting', 'Product Customisation', 'Other'];

    public static function all(): array
    {
        return collect(self::LIST)->map(fn ($s, $slug) => $s + ['slug' => $slug, 'url' => route('services.show', $slug)])->all();
    }

    public static function find(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }
}
