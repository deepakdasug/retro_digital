<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Contact;
use App\Models\Faq;
use App\Models\Industry;
use App\Models\Service;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizeAdmin();

        $contactRecords = Contact::latest()->orderByDesc('id')
            ->paginate(10, ['*'], 'contacts_page')->appends(['tab' => 'contacts']);
        $blogRecords = BlogPost::latest()->orderByDesc('id')
            ->paginate(10, [
                'id', 'title', 'slug', 'category', 'tags', 'author_name', 'author_designation',
                'excerpt', 'image_path', 'is_published', 'published_at', 'updated_at', 'reading_time', 'comment_status',
            ], 'blogs_page')->appends(['tab' => 'blogs']);
        $contactsCount = $contactRecords->total();
        $blogsCount = $blogRecords->total();
        $testimonials = Testimonial::latest()->orderByDesc('id')
            ->paginate(10, ['*'], 'testimonials_page')->appends(['tab' => 'testimonials']);
        $faqs = Faq::ordered()->paginate(10, ['*'], 'faqs_page')->appends(['tab' => 'faqs']);
        $faqsCount = $faqs->total();
        $testimonialsCount = $testimonials->total();
        $averageRating = number_format((float) Testimonial::avg('rating'), 1);
        $fiveStarCount = Testimonial::where('rating', '>=', 5)->count();

        // Spatie Roles, Permissions and Users
        $roles = Role::with('permissions')->withCount('users')->orderBy('id')
            ->paginate(10, ['*'], 'roles_page')->appends(['tab' => 'roles', 'users_page' => $request->integer('users_page', 1)]);
        $roleOptions = Role::orderBy('name')->get(['id', 'name']);
        $permissionsGrouped = Permission::all()->groupBy(function ($perm) {
            $parts = explode('.', $perm->name);
            return $parts[0] ?? 'general';
        });
        $allUsers = User::with('roles')->orderBy('id')
            ->paginate(10, ['*'], 'users_page')->appends(['tab' => 'roles', 'roles_page' => $request->integer('roles_page', 1)]);

        $pageCounts = Service::query()->selectRaw('page_section, COUNT(*) as total')
            ->groupBy('page_section')->pluck('total', 'page_section');
        $webpageSearch = trim($request->string('webpage_search')->toString());
        $pageQuery = Service::withCount('sections')
            ->when($webpageSearch !== '', fn ($query) => $query->where(function ($query) use ($webpageSearch) {
                $query->where('title', 'like', "%{$webpageSearch}%")
                    ->orWhere('slug', 'like', "%{$webpageSearch}%")
                    ->orWhere('page_section', 'like', "%{$webpageSearch}%");
            }))
            ->orderBy('page_section')->orderBy('title')->orderBy('id');
        $servicePages = (clone $pageQuery)->where('page_section', 'services')
            ->paginate(10, ['*'], 'services_page')
            ->appends(['tab' => 'webpage', 'record' => 'services', 'webpage_search' => $webpageSearch]);
        $otherPages = (clone $pageQuery)->where('page_section', '!=', 'services')
            ->paginate(10, ['*'], 'others_page')
            ->appends(['tab' => 'webpage', 'record' => 'others', 'webpage_search' => $webpageSearch]);
        $pageSectionLabels = [
            'services' => 'Services',
            'insights' => 'Insights',
        ];
        $industriesCount = Industry::count();
        $industries = Industry::ordered()->orderBy('id')
            ->when($webpageSearch !== '', fn ($query) => $query->where(function ($query) use ($webpageSearch) {
                $query->where('name', 'like', "%{$webpageSearch}%")
                    ->orWhere('slug', 'like', "%{$webpageSearch}%")
                    ->orWhere('short_description', 'like', "%{$webpageSearch}%");
            }))
            ->paginate(10, ['*'], 'industries_page')
            ->appends(['tab' => 'webpage', 'record' => 'industries', 'webpage_search' => $webpageSearch]);

        $today = now()->startOfDay();
        $month = $today->copy()->startOfMonth();
        $week = $today->copy()->startOfWeek();
        $contactStats = Contact::query()->selectRaw("
            COUNT(CASE WHEN created_at >= ? THEN 1 END) AS this_month,
            COUNT(CASE WHEN created_at >= ? THEN 1 END) AS this_week,
            COUNT(NULLIF(TRIM(company_name), '')) AS companies,
            COUNT(NULLIF(TRIM(website_url), '')) AS websites,
            COUNT(NULLIF(TRIM(message), '')) AS messages
        ", [$month, $week])->first();
        $contactsThisMonth = (int) $contactStats->this_month;
        $contactsThisWeek = (int) $contactStats->this_week;
        $companyEnquiries = (int) $contactStats->companies;
        $enquiriesWithWebsite = (int) $contactStats->websites;
        $enquiriesWithMessage = (int) $contactStats->messages;
        $enquiriesWithoutCompany = $contactsCount - $companyEnquiries;
        $contactServices = Contact::query()
            ->selectRaw("COALESCE(NULLIF(service, ''), 'General enquiry') AS label, COUNT(*) AS total")
            ->groupBy('label')->orderByDesc('total')->pluck('total', 'label');
        $contactSources = Contact::query()
            ->selectRaw("COALESCE(NULLIF(referral_source, ''), 'Not specified') AS label, COUNT(*) AS total")
            ->groupBy('label')->orderByDesc('total')->pluck('total', 'label');
        $serviceCategoryCount = $contactServices->count();

        $blogStats = BlogPost::query()->selectRaw("
            COUNT(CASE WHEN is_published = 1 THEN 1 END) AS published,
            COUNT(CASE WHEN created_at >= ? THEN 1 END) AS this_month,
            COUNT(CASE WHEN updated_at >= ? THEN 1 END) AS this_week,
            COUNT(*) - COUNT(NULLIF(TRIM(image_path), '')) AS missing_images
        ", [$month, $week])->first();
        $publishedBlogs = (int) $blogStats->published;
        $draftBlogs = $blogsCount - $publishedBlogs;
        $blogsThisMonth = (int) $blogStats->this_month;
        $blogsUpdatedThisWeek = (int) $blogStats->this_week;
        $blogsWithoutImage = (int) $blogStats->missing_images;
        $blogAuthors = BlogPost::query()
            ->selectRaw("COALESCE(NULLIF(author_name, ''), 'Unknown author') AS label, COUNT(*) AS total")
            ->groupBy('label')->orderByDesc('total')->pluck('total', 'label');
        $blogContentCount = BlogPost::formattedContentCount();
        $publicationRate = $blogsCount ? round($publishedBlogs / $blogsCount * 100) : 0;
        $recentActivityCount = $contactsThisWeek + $blogsUpdatedThisWeek;

        // The overview must always show the latest items, even on page 2 of a tab.
        $recentContacts = $contactRecords->onFirstPage()
            ? $contactRecords->getCollection()->take(5)
            : Contact::latest()->orderByDesc('id')->limit(5)->get(['name', 'email', 'service', 'created_at']);
        $latestContact = $recentContacts->first();
        $latestBlog = $blogRecords->onFirstPage()
            ? $blogRecords->first()
            : BlogPost::latest()->orderByDesc('id')->first(['title', 'updated_at', 'is_published']);
        $overviewDrafts = BlogPost::where('is_published', false)->latest()->orderByDesc('id')
            ->limit(4)->get(['id', 'slug', 'title', 'updated_at']);

        // Two bounded daily series feed all three charts, including zero-activity dates.
        $start = $month->copy()->subMonths(5);
        $dailyTotals = static fn ($query) => $query->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) AS activity_date, COUNT(*) AS total')
            ->groupBy('activity_date')->pluck('total', 'activity_date');
        $contactsByDay = $dailyTotals(Contact::query());
        $blogsByDay = $dailyTotals(BlogPost::query());
        $byMonth = static fn ($days) => $days->groupBy(fn ($count, $date) => substr($date, 0, 7))->map->sum();
        $chart = static function ($dates, $contacts, $blogs, $key, $label): array {
            return [
                'labels' => $dates->map(fn ($date) => $date->format($label))->all(),
                'contacts' => $dates->map(fn ($date) => (int) $contacts->get($date->format($key), 0))->all(),
                'blogs' => $dates->map(fn ($date) => (int) $blogs->get($date->format($key), 0))->all(),
            ];
        };
        $days = collect(range(29, 0))->map(fn ($offset) => $today->copy()->subDays($offset));
        $months = collect(range(5, 0))->map(fn ($offset) => $month->copy()->subMonths($offset));
        $overviewChartData = [
            '7d' => $chart($days->slice(-7)->values(), $contactsByDay, $blogsByDay, 'Y-m-d', 'M j'),
            '30d' => $chart($days, $contactsByDay, $blogsByDay, 'Y-m-d', 'M j'),
            '6m' => $chart($months, $byMonth($contactsByDay), $byMonth($blogsByDay), 'Y-m', 'M Y'),
        ];

        return view('admin.dashboard', compact(
            'contactsCount',
            'blogsCount',
            'overviewDrafts',
            'contactRecords',
            'blogRecords',
            'contactsThisMonth',
            'contactsThisWeek',
            'publishedBlogs',
            'draftBlogs',
            'contactServices',
            'contactSources',
            'companyEnquiries',
            'enquiriesWithWebsite',
            'enquiriesWithMessage',
            'enquiriesWithoutCompany',
            'blogsThisMonth',
            'blogAuthors',
            'blogContentCount',
            'blogsWithoutImage',
            'blogsUpdatedThisWeek',
            'recentActivityCount',
            'recentContacts',
            'serviceCategoryCount',
            'publicationRate',
            'overviewChartData',
            'latestContact',
            'latestBlog',
            'testimonials',
            'testimonialsCount',
            'averageRating',
            'fiveStarCount',
            'faqs',
            'faqsCount',
            'roles',
            'roleOptions',
            'permissionsGrouped',
            'allUsers',
            'servicePages',
            'otherPages',
            'pageCounts',
            'webpageSearch',
            'pageSectionLabels',
            'industries',
            'industriesCount',
        ));
    }

    private function authorizeAdmin(): void
    {
        $user = auth()->user();
        abort_unless(
            $user && ($user->is_admin || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super-admin', 'admin', 'editor', 'author', 'viewer'])) || $user->can('dashboard.view')),
            403
        );
    }
}
