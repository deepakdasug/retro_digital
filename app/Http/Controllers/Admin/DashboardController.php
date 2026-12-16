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

        $contacts = Contact::latest()->get();
        $blogs = BlogPost::latest()->get();
        $contactRecords = Contact::latest()->orderByDesc('id')
            ->paginate(10, ['*'], 'contacts_page')->appends(['tab' => 'contacts']);

        $contactsCount = $contactRecords->total();
        $blogsCount = $blogRecords->total();
        
        $blogRecords = BlogPost::latest()->orderByDesc('id')
            ->paginate(10, ['*'], 'blogs_page')->appends(['tab' => 'blogs']);
        $testimonials = Testimonial::latest()->orderByDesc('id')
            ->paginate(10, ['*'], 'testimonials_page')->appends(['tab' => 'testimonials']);
        $faqsCount = Faq::count();
        $faqs = Faq::ordered()->orderBy('id')->paginate(10, ['*'], 'faqs_page')->appends(['tab' => 'faqs']);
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


        $contactsThisMonth = Contact::where('created_at', '>=', now()->startOfMonth())->count();
        $contactsThisWeek = Contact::where('created_at', '>=', now()->startOfWeek())->count();
        $publishedBlogs = $blogs->where('is_published', true)->count();
        $draftBlogs = $blogs->count() - $publishedBlogs;
        $contactServices = $contacts->groupBy(fn ($contact) => $contact->service ?: 'General enquiry')
            ->map->count()->sortDesc();
        $contactSources = $contacts->groupBy(fn ($contact) => $contact->referral_source ?: 'Not specified')
            ->map->count()->sortDesc();
        $companyEnquiries = $contacts->filter(fn ($contact) => filled($contact->company_name))->count();
        $enquiriesWithWebsite = $contacts->filter(fn ($contact) => filled($contact->website_url))->count();
        $enquiriesWithMessage = $contacts->filter(fn ($contact) => filled($contact->message))->count();
        $enquiriesWithoutCompany = $contacts->count() - $companyEnquiries;
        $blogsThisMonth = $blogs->filter(fn ($blog) => $blog->created_at?->gte(now()->startOfMonth()))->count();
        $latestContact = $contacts->first();
        $latestBlog = $blogs->first();
        $blogAuthors = $blogs->groupBy(fn ($blog) => $blog->author_name ?: 'Unknown author')->map->count()->sortDesc();
        $blogContentCount = $blogs->filter(fn ($blog) => filled(strip_tags($blog->content_html)))->count();
        $blogsWithoutImage = $blogs->filter(fn ($blog) => blank($blog->image_path))->count();
        $blogsWithoutBody = $blogs->count() - $blogContentCount;
        $averageArticleWords = $blogs->count()
            ? (int) round($blogs->sum(fn ($blog) => str_word_count(strip_tags($blog->content_html))) / $blogs->count())
            : 0;
        $blogsUpdatedThisWeek = $blogs->filter(fn ($blog) => $blog->updated_at?->gte(now()->startOfWeek()))->count();
        $recentActivityCount = $contactsThisWeek + $blogsUpdatedThisWeek;
        $recentContacts = $contacts->take(8);
        $recentBlogs = $blogs->take(8);
        $serviceCategoryCount = $contactServices->count();
        $publicationRate = $blogs->count() ? round($publishedBlogs / $blogs->count() * 100) : 0;
        $dailyChart = function (int $days) use ($contacts, $blogs): array {
            $points = collect(range($days - 1, 0))->map(function (int $daysAgo) use ($contacts, $blogs): array {
                $date = now()->subDays($daysAgo);
                $key = $date->toDateString();

                return [
                    'label' => $date->format('M j'),
                    'contacts' => $contacts->filter(fn ($contact) => $contact->created_at?->toDateString() === $key)->count(),
                    'blogs' => $blogs->filter(fn ($blog) => $blog->created_at?->toDateString() === $key)->count(),
                ];
            });

            return ['labels' => $points->pluck('label')->all(), 'contacts' => $points->pluck('contacts')->all(), 'blogs' => $points->pluck('blogs')->all()];
        };
        $monthlyPoints = collect(range(5, 0))->map(function (int $monthsAgo) use ($contacts, $blogs): array {
            $month = now()->startOfMonth()->subMonths($monthsAgo);
            $key = $month->format('Y-m');

            return [
                'label' => $month->format('M Y'),
                'contacts' => $contacts->filter(fn ($contact) => $contact->created_at?->format('Y-m') === $key)->count(),
                'blogs' => $blogs->filter(fn ($blog) => $blog->created_at?->format('Y-m') === $key)->count(),
            ];
        });
        $overviewChartData = [
            '7d' => $dailyChart(7),
            '30d' => $dailyChart(30),
            '6m' => ['labels' => $monthlyPoints->pluck('label')->all(), 'contacts' => $monthlyPoints->pluck('contacts')->all(), 'blogs' => $monthlyPoints->pluck('blogs')->all()],
        ];

        return view('admin.dashboard', compact(
            'contacts',
            'blogs',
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
            'blogsWithoutBody',
            'averageArticleWords',
            'blogsUpdatedThisWeek',
            'recentActivityCount',
            'recentContacts',
            'recentBlogs',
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
