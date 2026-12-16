<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\Admin\BlogController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Models\BlogPost;
use App\Http\Controllers\Admin\FaqController as AdminFaqController;
use App\Http\Controllers\FaqController as PublicFaqController;
use App\Http\Controllers\BlogController as PublicBlogController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\Admin\ServicePageController as AdminServicePageController;
use App\Http\Controllers\Admin\WebPageController as AdminWebPageController;
use App\Http\Controllers\IndustryController;
use App\Http\Controllers\Admin\IndustryController as AdminIndustryController;
use App\Http\Controllers\Admin\IndustrySectionController;
use App\Models\Service;
use App\Support\SeoIndexing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| 1. PUBLIC WEBSITE ROUTES (No login required)
|--------------------------------------------------------------------------
*/

Route::get('/robots.txt', function (Request $request) {
    if (SeoIndexing::shouldNoindex($request->getHost())) {
        return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    $canonicalBase = rtrim((string) config('seo.canonical_url'), '/') ?: $request->getSchemeAndHttpHost();
    $rules = "User-agent: *\n"
        . "Disallow: /admin/\n"
        . "Disallow: /login\n"
        . "Disallow: /register\n"
        . "\n"
        . "Sitemap: {$canonicalBase}/sitemap.xml\n";

    return response($rules, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');

Route::get('/sitemap.xml', function (Request $request) {
    if (SeoIndexing::shouldNoindex($request->getHost())) {
        return response(
            '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>',
            200,
            ['Content-Type' => 'application/xml; charset=UTF-8']
        );
    }

    $path = storage_path('app/sitemap.xml');
    if (\App\Support\SitemapCache::isStale(3600)) {
        Artisan::call('sitemap:generate');
    }

    abort_unless(is_file($path), 404);

    return response()->file($path, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');

Route::get('/', function () {
    $testimonials = \App\Models\Testimonial::latest()
        ->get(['id', 'name', 'location', 'rating', 'image', 'content']);
    return view('home', compact('testimonials'));
})->name('home');

Route::get('/about-us', fn () => view('about'))->name('about');
Route::get('/careers', fn () => view('careers'))->name('careers');
Route::get('/faqs', [PublicFaqController::class, 'index'])->name('faqs');

// --- BLOG ROUTES ---
Route::get('/blog', [PublicBlogController::class, 'index'])->name('blog');
Route::get('/blog/{slug}', [PublicBlogController::class, 'show'])->name('blog.show');

// --- CONTACT ROUTES ---
Route::get('/contact', fn () => view('contact'))->name('contact.page');
Route::any('/contact-us', fn () => redirect()->route('contact.page', [], 301));
Route::post('/contact', [ContactController::class, 'store'])->name('contact.submit');

// --- LEGAL ROUTES ---
Route::get('/privacy-policy', fn () => view('legal', [
    'title' => 'Privacy Policy',
    'summary' => 'How information shared through a project enquiry may be used while discussing IT asset and data lifecycle services.',
    'notice' => 'Sample website copy for layout purposes. Retrotech should review and adapt this draft to its actual privacy practices before publishing.',
    'sections' => [
        ['heading' => '1. Information We Collect', 'body' => 'If you contact us about IT asset disposition, data destruction, remarketing, or another service, we may receive the details you submit, such as your name, work contact information, organization, asset types, approximate quantities, locations, and project timing. Please do not include passwords, sensitive personal information, or confidential data in a general website enquiry.'],
        ['heading' => '2. How We Use Enquiry Information', 'body' => 'We use enquiry details to respond to your request, understand the project at a high level, prepare follow-up questions, and coordinate a conversation about suitable services. If a project proceeds, additional information may be collected and handled under the project arrangements agreed with your organization.'],
        ['heading' => '3. Cookies and Website Usage', 'body' => 'This sample website may use basic technical information, such as browser or page activity, to keep the site working and understand which information visitors find useful. Any analytics or cookie tools used on the live site should be described here accurately, with choices explained where required.'],
        ['heading' => '4. Sharing Information', 'body' => 'Enquiry details may be shared with Retrotech personnel who need them to respond or plan a discussion. Information should not be sold. If service providers support website hosting, communications, or enquiry management, their role and safeguards should be documented in the final published policy.'],
        ['heading' => '5. Data Security and Retention', 'body' => 'We aim to use reasonable administrative and technical safeguards for information submitted through the website and keep it only for as long as needed to respond, maintain business records, or meet applicable requirements. Project data, equipment records, and data destruction evidence are handled according to the relevant project scope and agreements.'],
        ['heading' => '6. Your Requests', 'body' => 'You may contact us to ask about information you submitted through this website or request a correction. We may need to verify your identity and understand the request before responding. Any rights and response timelines should be confirmed for the locations where the website is used.'],
        ['heading' => '7. Third-Party Websites', 'body' => 'Our website may link to other websites or services. Those providers operate under their own privacy terms, and we encourage visitors to review them before sharing information.'],
        ['heading' => '8. Contact and Policy Updates', 'body' => 'For a privacy question, contact Retrotech using the details on the Contact page. This policy may be updated when website practices or services change; the published version should show its effective date.'],
    ],
]))->name('privacy-policy');

Route::get('/terms-and-conditions', fn () => view('legal', [
    'title' => 'Terms and Conditions',
    'summary' => 'General information about using this website and enquiring about Retrotech IT asset lifecycle services.',
    'notice' => 'Sample website copy for layout purposes. Retrotech should review this draft and have it checked for its business and applicable locations before publishing.',
    'sections' => [
        ['heading' => '1. About These Terms', 'body' => 'These sample terms describe general use of the Retrotech website. By visiting or using the site, you agree to use it lawfully and in a way that does not disrupt the site or prevent others from using it.'],
        ['heading' => '2. Website Information and Enquiries', 'body' => 'Service descriptions are general information to help organizations explore IT asset collection, inventory, data destruction, remarketing, and related services. Submitting an enquiry does not create a service contract, reserve capacity, or guarantee a particular outcome.'],
        ['heading' => '3. Project Scope and Service Agreements', 'body' => 'Any work involving equipment, data-bearing assets, collection, transport, processing, resale, or destruction should be governed by a separate written proposal or agreement. That document should define the assets, locations, responsibilities, security requirements, fees, timing, reporting, and any agreed service standards.'],
        ['heading' => '4. Your Responsibilities', 'body' => 'When submitting an enquiry, provide information you are authorized to share and do not use the website to transmit passwords, confidential business records, or personal data that is unnecessary for an initial discussion. Before any project begins, the customer and Retrotech should agree on asset lists, access, ownership, data handling, and required approvals.'],
        ['heading' => '5. Intellectual Property', 'body' => 'The Retrotech name, logo, website design, and original website content are owned by Retrotech or used with permission. You may view and share links to the site for ordinary business purposes, but may not copy, alter, or republish protected material without permission.'],
        ['heading' => '6. Third-Party Links and Availability', 'body' => 'Links to third-party websites are provided for convenience and are controlled by those providers. We aim to keep the website available and current, but features or content may change and uninterrupted access is not guaranteed.'],
        ['heading' => '7. No Website-Based Service Guarantee', 'body' => 'Website content is provided for general information and is not a substitute for a project assessment or written service agreement. Specific asset values, processing routes, timelines, and outcomes depend on the equipment and agreed project requirements.'],
        ['heading' => '8. Changes and Contact', 'body' => 'These terms may be revised as the website and services develop. The final published terms should identify their effective date and applicable governing provisions. For questions, contact Retrotech through the Contact page.'],
    ],
]))->name('terms');


/*
|--------------------------------------------------------------------------
| 2. ADMIN ROUTES (Authentication and admin role required)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/admin/slugs', [\App\Http\Controllers\Admin\SlugController::class, 'index'])
        ->name('admin.slugs.index')
        ->middleware('throttle:120,1');

    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    // Blog CRUD (Create, Read, Update, Delete)
    Route::get('/admin/blog/create', [BlogController::class, 'create'])->name('admin.blog.create')->middleware('permission:blogs.create');
    Route::post('/admin/blog', [BlogController::class, 'store'])->name('admin.blog.store')->middleware('permission:blogs.create');
    Route::post('/admin/blog/upload-media', [BlogController::class, 'uploadMedia'])->name('admin.blog.upload_media')->middleware('permission:blogs.create');
    Route::get('/admin/blog/{post}/preview', [BlogController::class, 'preview'])->name('admin.blog.preview');
    Route::get('/admin/blog/{post}/edit', [BlogController::class, 'edit'])->name('admin.blog.edit')->middleware('permission:blogs.edit');
    Route::put('/admin/blog/{post}', [BlogController::class, 'update'])->name('admin.blog.update')->middleware('permission:blogs.edit');
    Route::delete('/admin/blog/{post}', [BlogController::class, 'destroy'])->name('admin.blog.destroy')->middleware('permission:blogs.delete');

    // Testimonials CRUD (Create, Read, Update, Delete)
    Route::get('/admin/testimonials', [TestimonialController::class, 'index'])->name('admin.testimonials.index')->middleware('permission:testimonials.view');
    Route::get('/admin/testimonials/create', [TestimonialController::class, 'create'])->name('admin.testimonials.create')->middleware('permission:testimonials.create');
    Route::post('/admin/testimonials', [TestimonialController::class, 'store'])->name('admin.testimonials.store')->middleware('permission:testimonials.create');
    Route::get('/admin/testimonials/{testimonial}/edit', [TestimonialController::class, 'edit'])->name('admin.testimonials.edit')->middleware('permission:testimonials.edit');
    Route::put('/admin/testimonials/{testimonial}', [TestimonialController::class, 'update'])->name('admin.testimonials.update')->middleware('permission:testimonials.edit');
    Route::delete('/admin/testimonials/{testimonial}', [TestimonialController::class, 'destroy'])->name('admin.testimonials.destroy')->middleware('permission:testimonials.delete');

    // FAQs CRUD (Create, Read, Update, Delete)
    Route::get('/admin/faqs', [AdminFaqController::class, 'index'])->name('admin.faqs.index')->middleware('permission:faqs.view');
    Route::get('/admin/faqs/create', [AdminFaqController::class, 'create'])->name('admin.faqs.create')->middleware('permission:faqs.create');
    Route::post('/admin/faqs', [AdminFaqController::class, 'store'])->name('admin.faqs.store')->middleware('permission:faqs.create');
    Route::get('/admin/faqs/{faq}/edit', [AdminFaqController::class, 'edit'])->name('admin.faqs.edit')->middleware('permission:faqs.edit');
    Route::put('/admin/faqs/{faq}', [AdminFaqController::class, 'update'])->name('admin.faqs.update')->middleware('permission:faqs.edit');
    Route::delete('/admin/faqs/{faq}', [AdminFaqController::class, 'destroy'])->name('admin.faqs.destroy')->middleware('permission:faqs.delete');

    // Tech Developments management
    Route::get('/admin/tech-developments/{techDevelopment}/edit', [AdminWebPageController::class, 'editTechDevelopment'])->name('admin.tech-developments.edit')->middleware('permission:tech_developments.edit|services.edit|webpages.edit');
    Route::put('/admin/tech-developments/{techDevelopment}', [AdminWebPageController::class, 'updateTechDevelopment'])->name('admin.tech-developments.update')->middleware('permission:tech_developments.edit|services.edit|webpages.edit');
    Route::delete('/admin/tech-developments/{techDevelopment}', [AdminWebPageController::class, 'destroyTechDevelopment'])->name('admin.tech-developments.destroy')->middleware('permission:tech_developments.delete');

    // Roles & Permissions Management CRUD
    Route::get('/admin/roles', [RolePermissionController::class, 'index'])->name('admin.roles.index')->middleware('permission:roles.view');
    Route::post('/admin/roles', [RolePermissionController::class, 'storeRole'])->name('admin.roles.store')->middleware('permission:roles.create');
    Route::put('/admin/roles/{role}', [RolePermissionController::class, 'updateRole'])->name('admin.roles.update')->middleware('permission:roles.edit');
    Route::delete('/admin/roles/{role}', [RolePermissionController::class, 'destroyRole'])->name('admin.roles.destroy')->middleware('permission:roles.delete');
    Route::post('/admin/roles/assign-user', [RolePermissionController::class, 'assignUserRole'])->name('admin.roles.assign-user')->middleware('permission:users.manage');

    // Industries Management CRUD (separate industries table + shared industries.layout)
    Route::get('/admin/industries', [AdminIndustryController::class, 'index'])->name('admin.industries.index')->middleware('permission:industries.view');
    Route::get('/admin/industries/create', [AdminIndustryController::class, 'create'])->name('admin.industries.create')->middleware('permission:industries.create');
    Route::post('/admin/industries', [AdminIndustryController::class, 'store'])->name('admin.industries.store')->middleware('permission:industries.create');
    Route::get('/admin/industries/{id}/edit', function (string $id) {
        $industry = \App\Models\Industry::findOrFail((int) $id);
        return redirect()->route('admin.industries.edit', $industry, 301);
    })->whereNumber('id')->middleware('permission:industries.edit');
    Route::get('/admin/industries/{id}/editor', function (string $id) {
        $industry = \App\Models\Industry::findOrFail((int) $id);
        return redirect()->route('admin.industries.editor', $industry, 301);
    })->whereNumber('id')->middleware('permission:industries.edit');
    Route::get('/admin/industries/{industry}/edit', [AdminIndustryController::class, 'edit'])->name('admin.industries.edit')->middleware('permission:industries.edit');
    Route::put('/admin/industries/{industry}', [AdminIndustryController::class, 'update'])->name('admin.industries.update')->middleware('permission:industries.edit');
    Route::get('/admin/industries/{industry}/editor', [AdminIndustryController::class, 'editor'])->name('admin.industries.editor')->middleware('permission:industries.edit');
    Route::match(['get', 'post'], '/admin/industries/{industry}/sections/preview/{type}', [AdminIndustryController::class, 'previewSection'])->name('admin.industries.sections.preview')->middleware('permission:industries.edit');
    Route::post('/admin/industries/{industry}/sections', [AdminIndustryController::class, 'storeSection'])->name('admin.industries.sections.store')->middleware('permission:industries.edit');
    Route::post('/admin/industries/{industry}/save', [AdminIndustryController::class, 'savePage'])->name('admin.industries.save')->middleware('permission:industries.edit');
    Route::put('/admin/industries/{industry}/sections/{section}', [IndustrySectionController::class, 'update'])->name('admin.industries.sections.update')->middleware('permission:industries.edit');
    Route::delete('/admin/industries/{industry}/sections/{section}', [IndustrySectionController::class, 'destroy'])->name('admin.industries.sections.destroy')->middleware('permission:industries.edit');
    Route::delete('/admin/industries/{industry}', [AdminIndustryController::class, 'destroy'])->name('admin.industries.destroy')->middleware('permission:industries.delete');
});

Route::get('/services', [ServiceController::class, 'index'])
    ->name('services.index');

Route::get('/services/seo-services', [ServiceController::class, 'show'])
    ->defaults('section', 'services')
    ->defaults('slug', 'seo-services')
    ->name('services.seo');

Route::any('/industries', fn () => redirect()->route('industries.index', [], 301));

Route::get('/who-we-serve', [IndustryController::class, 'index'])
    ->name('industries.index');

Route::get('/who-we-serve/{slug}', [IndustryController::class, 'show'])
    ->name('industries.show');

Route::get('/industries/{slug}', function (string $slug) {
    return redirect()->route('industries.show', ['slug' => $slug], 301);
});

Route::middleware(['auth', 'admin'])->prefix('admin/webpages')->name('admin.webpages.')->group(function () {
    Route::get('/', [AdminServicePageController::class, 'index'])->name('index');
    Route::get('/create', [AdminServicePageController::class, 'create'])->name('create');
    Route::post('/', [AdminServicePageController::class, 'store'])->name('store');
    Route::get('/{id}/edit', function (string $id) {
        $service = Service::findOrFail((int) $id);
        return redirect()->route('admin.webpages.edit', $service, 301);
    })->whereNumber('id');
    Route::get('/{id}/editor', function (string $id) {
        $service = Service::findOrFail((int) $id);
        return redirect()->route('admin.webpages.editor', $service, 301);
    })->whereNumber('id');
    Route::get('/{service}/edit', [AdminServicePageController::class, 'edit'])->name('edit');
    Route::put('/{service}', [AdminServicePageController::class, 'updateSettings'])->name('update');
    Route::get('/{service}/editor', [AdminServicePageController::class, 'editor'])->name('editor');
    Route::match(['get', 'post'], '/{service}/sections/preview/{type}', [AdminServicePageController::class, 'previewSection'])->name('sections.preview');
    Route::post('/{service}/save', [AdminServicePageController::class, 'savePage'])->name('save');
    Route::post('/{service}/sections', [AdminServicePageController::class, 'storeSection'])->name('sections.store');
    Route::put('/{service}/sections/{section}', [AdminServicePageController::class, 'updateSection'])->name('sections.update');
    Route::post('/upload-media', [AdminServicePageController::class, 'uploadMedia'])->name('upload_media');
    Route::delete('/{service}/sections/{section}', [AdminServicePageController::class, 'destroySection'])->name('sections.destroy');
    Route::delete('/{service}', [AdminServicePageController::class, 'destroy'])->name('destroy');
});

Route::get('/{section}/{slug}', [ServiceController::class, 'show'])
    ->whereIn('section', ['services', 'insights', 'others'])
    ->name('webpages.show');
