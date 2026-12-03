@extends('layouts.admin')

@section('title', 'Admin Dashboard - Retrotech')
@section('page_heading', 'Admin workspace')

@section('admin-content')
    <section id="section-overview" class="admin-overview-section" role="tabpanel" aria-label="Dashboard overview">
    <section class="admin-dashboard-metrics" aria-label="Website overview">
      <article class="admin-metric-card"><div class="admin-metric-icon is-green"><i class="fa-regular fa-address-card"></i></div><div><span class="admin-metric-label">Total enquiries</span><strong>{{ $contacts->count() }}</strong><small>{{ $contactsThisWeek }} received this week</small></div></article>
      <article class="admin-metric-card"><div class="admin-metric-icon is-violet"><i class="fa-regular fa-newspaper"></i></div><div><span class="admin-metric-label">Published articles</span><strong>{{ $publishedBlogs }}</strong><small>{{ $blogsThisMonth }} created this month</small></div></article>
      <article class="admin-metric-card"><div class="admin-metric-icon is-orange"><i class="fa-solid fa-star"></i></div><div><span class="admin-metric-label">Testimonials</span><strong>{{ $testimonialsCount }}</strong><small>{{ $averageRating }} avg rating</small></div></article>
    </section>

    <section class="admin-traffic-panel" aria-label="Interactive contact and blog activity">
      <div class="admin-traffic-heading">
        <div><span class="admin-section-eyebrow">SITE ACTIVITY</span><h2>Enquiries &amp; publishing</h2><p>Explore how contact enquiries and blog publishing change over time.</p></div>
        <div class="admin-traffic-summary"><span><i></i><b id="chartContactTotal">{{ $contacts->count() }}</b> contacts</span><span><i></i><b id="chartBlogTotal">{{ $blogs->count() }}</b> articles</span></div>
      </div>
      <div class="admin-traffic-controls" aria-label="Graph options">
        <div class="admin-chart-ranges" role="group" aria-label="Time period">
          <button type="button" data-chart-range="7d" aria-label="Show last 7 days" title="Show last 7 days" aria-pressed="false"><i class="fa-regular fa-calendar" aria-hidden="true"></i><span>7 days</span></button>
          <button type="button" data-chart-range="30d" aria-label="Show last 30 days" title="Show last 30 days" aria-pressed="true"><i class="fa-regular fa-calendar-days" aria-hidden="true"></i><span>30 days</span></button>
          <button type="button" data-chart-range="6m" aria-label="Show last 6 months" title="Show last 6 months" aria-pressed="false"><i class="fa-solid fa-calendar-week" aria-hidden="true"></i><span>6 months</span></button>
        </div>
        <div class="admin-chart-series" role="group" aria-label="Show data series">
          <button type="button" data-chart-series="contacts" aria-label="Toggle contacts series" title="Toggle contacts series" aria-pressed="true"><i class="fa-regular fa-address-book" aria-hidden="true"></i><span>Contacts</span></button>
          <button type="button" data-chart-series="blogs" aria-label="Toggle blog articles series" title="Toggle blog articles series" aria-pressed="true"><i class="fa-regular fa-newspaper" aria-hidden="true"></i><span>Blog articles</span></button>
        </div>
      </div>
      <div class="admin-traffic-chart-wrap">
        <svg id="adminActivityChart" class="admin-traffic-chart" viewBox="0 0 1000 330" role="img" aria-label="Interactive graph of contacts and blog articles over time"></svg>
        <div id="adminChartTooltip" class="admin-chart-tooltip" role="status" aria-live="polite">Hover or focus a graph point to see its details.</div>
      </div>
      <script type="application/json" id="adminChartData">@json($overviewChartData)</script>
    </section>

    <section class="admin-insights-grid" aria-label="Contact and blog analysis">
      <article class="admin-insight-panel">
        <div class="admin-insight-heading"><div><span class="admin-section-eyebrow">ENQUIRY ANALYSIS</span><h2>What visitors are asking for</h2><p>Service interests from all website submissions.</p></div><span class="admin-insight-icon"><i class="fa-solid fa-chart-pie"></i></span></div>
        @if($contactServices->isNotEmpty())
          <div class="admin-breakdown-list">
            @foreach($contactServices->take(5) as $service => $count)
              @php($share = $contacts->count() ? round($count / $contacts->count() * 100) : 0)
              <div class="admin-breakdown-item"><div><strong>{{ $service }}</strong><span>{{ $count }} {{ \Illuminate\Support\Str::plural('enquiry', $count) }}</span></div><div class="admin-breakdown-track"><span style="width: {{ $share }}%"></span></div></div>
            @endforeach
          </div>
        @else
          <p class="admin-insight-empty">Service interest analysis will appear as enquiries arrive.</p>
        @endif
        <div class="admin-insight-foot"><span><i class="fa-regular fa-building"></i> {{ $companyEnquiries }} company enquiries</span><span><i class="fa-regular fa-user"></i> {{ $contacts->count() - $companyEnquiries }} individual / unspecified</span></div>
      </article>

      <article class="admin-insight-panel">
        <div class="admin-insight-heading"><div><span class="admin-section-eyebrow">CONTENT ANALYSIS</span><h2>Blog publishing overview</h2><p>Current publishing mix and recent activity.</p></div><span class="admin-insight-icon is-violet"><i class="fa-regular fa-newspaper"></i></span></div>
        <div class="admin-publishing-summary"><div><span>Published</span><strong>{{ $publishedBlogs }}</strong></div><div><span>Drafts</span><strong>{{ $draftBlogs }}</strong></div></div>
        <div class="admin-insight-latest"><span>Latest article</span>@if($latestBlog)<strong>{{ $latestBlog->title }}</strong><small>{{ $latestBlog->updated_at?->format('M d, Y') }} · {{ $latestBlog->is_published ? 'Published' : 'Draft' }}</small>@else<strong>No articles yet</strong><small>Create an article to begin your content library.</small>@endif</div>
        <div class="admin-insight-foot"><span><i class="fa-regular fa-user"></i> {{ $blogAuthors->count() }} {{ \Illuminate\Support\Str::plural('author', $blogAuthors->count()) }}</span><span><i class="fa-solid fa-file-lines"></i> {{ $blogContentCount }} articles with formatted content</span></div>
      </article>

      <article class="admin-insight-panel admin-insight-sources">
        <div class="admin-insight-heading"><div><span class="admin-section-eyebrow">VISITOR SOURCES</span><h2>How people found you</h2><p>Referral source responses from the contact form.</p></div><span class="admin-insight-icon is-blue"><i class="fa-solid fa-share-nodes"></i></span></div>
        @if($contactSources->isNotEmpty())
          <div class="admin-source-chips">@foreach($contactSources->take(6) as $source => $count)<span>{{ $source }} <b>{{ $count }}</b></span>@endforeach</div>
        @else
          <p class="admin-insight-empty">Referral insights will appear when people share how they found Retrotech.</p>
        @endif
        <div class="admin-insight-foot"><span><i class="fa-regular fa-clock"></i> Latest enquiry</span><strong>{{ $latestContact?->created_at?->diffForHumans() ?? 'No submissions yet' }}</strong></div>
      </article>

    </section>

    <section class="admin-insights-grid admin-overview-extra" aria-label="Recent work and items to review">
      <article class="admin-insight-panel">
        <div class="admin-insight-heading"><div><span class="admin-section-eyebrow">INBOX SNAPSHOT</span><h2>Latest enquiries</h2><p>Most recent website submissions.</p></div><span class="admin-insight-icon"><i class="fa-regular fa-envelope"></i></span></div>
        @if($recentContacts->isNotEmpty())
          <div class="admin-activity-list">
            @foreach($recentContacts->take(5) as $contact)
              <div class="admin-activity-item"><span class="admin-activity-icon"><i class="fa-regular fa-user"></i></span><div><strong>{{ $contact->name }}</strong><small>{{ $contact->service ?: 'General enquiry' }} · {{ $contact->created_at?->diffForHumans() }}</small></div><a href="mailto:{{ $contact->email }}" aria-label="Email {{ $contact->name }}" title="Email {{ $contact->name }}"><i class="fa-regular fa-paper-plane"></i></a></div>
            @endforeach
          </div>
        @else
          <p class="admin-insight-empty">New website submissions will appear here.</p>
        @endif
        <button class="admin-inline-link" type="button" onclick="showAdminTab('contacts')">Open contact inbox <i class="fa-solid fa-arrow-right"></i></button>
      </article>

      <article class="admin-insight-panel">
        <div class="admin-insight-heading"><div><span class="admin-section-eyebrow">EDITORIAL QUEUE</span><h2>Drafts to review</h2><p>Saved articles that are not published yet.</p></div><span class="admin-insight-icon is-violet"><i class="fa-regular fa-pen-to-square"></i></span></div>
        @php($overviewDrafts = $blogs->where('is_published', false)->take(4))
        @if($overviewDrafts->isNotEmpty())
          <div class="admin-activity-list">
            @foreach($overviewDrafts as $draft)
              <div class="admin-activity-item"><span class="admin-activity-icon is-violet"><i class="fa-regular fa-file-lines"></i></span><div><strong>{{ $draft->title }}</strong><small>Updated {{ $draft->updated_at?->diffForHumans() }}</small></div><a href="{{ route('admin.blog.edit', $draft) }}" aria-label="Edit {{ $draft->title }}" title="Edit draft"><i class="fa-regular fa-pen-to-square"></i></a></div>
            @endforeach
          </div>
        @else
          <p class="admin-insight-empty">There are no drafts waiting for review.</p>
        @endif
        <button class="admin-inline-link" type="button" onclick="showAdminTab('blogs')">Open blog library <i class="fa-solid fa-arrow-right"></i></button>
      </article>
    </section>

    <section class="admin-insights-grid admin-overview-extended" aria-label="Comprehensive analysis across all sections">
      {{-- Testimonials Analysis --}}
      <article class="admin-insight-panel">
        <div class="admin-insight-heading"><div><span class="admin-section-eyebrow">TESTIMONIALS</span><h2>Customer feedback</h2><p>Client ratings and reviews analysis.</p></div><span class="admin-insight-icon is-amber"><i class="fa-solid fa-star"></i></span></div>
        <div class="admin-rating-summary">
          <div class="admin-rating-primary">
            <span class="admin-rating-number">{{ $averageRating }}</span>
            <span class="admin-rating-label">Average rating</span>
          </div>
          <div class="admin-rating-stats">
            <div><span>Total reviews</span><strong>{{ $testimonialsCount }}</strong></div>
            <div><span>5-star reviews</span><strong>{{ $fiveStarCount }}</strong></div>
            <div><span>5-star rate</span><strong>{{ $testimonialsCount ? round(($fiveStarCount / $testimonialsCount) * 100) : 0 }}%</strong></div>
          </div>
        </div>
        <div class="admin-insight-foot"><span><i class="fa-regular fa-star"></i> {{ $averageRating }}/5.0 average</span><span><i class="fa-solid fa-trophy"></i> {{ $fiveStarCount }} excellent reviews</span></div>
      </article>

      {{-- Contact Enrichment Analysis --}}
      <article class="admin-insight-panel">
        <div class="admin-insight-heading"><div><span class="admin-section-eyebrow">ENQUIRY QUALITY</span><h2>Lead enrichment</h2><p>Information completeness metrics.</p></div><span class="admin-insight-icon is-blue"><i class="fa-solid fa-magnifying-glass"></i></span></div>
        <div class="admin-publishing-summary">
          <div><span>With company</span><strong>{{ $companyEnquiries }}</strong></div>
          <div><span>With website</span><strong>{{ $enquiriesWithWebsite }}</strong></div>
          <div><span>With message</span><strong>{{ $enquiriesWithMessage }}</strong></div>
        </div>
        <div class="admin-breakdown-list">
          @php($enrichmentRate = $contacts->count() ? round(($enquiriesWithWebsite + $enquiriesWithMessage) / $contacts->count() * 100) : 0)
          <div class="admin-breakdown-item">
            <div><strong>Enriched enquiries</strong><span>{{ $enquiriesWithWebsite + $enquiriesWithMessage }} · {{ $enrichmentRate }}%</span></div>
            <div class="admin-breakdown-track"><span style="width: {{ $enrichmentRate }}%; background: #398158;"></span></div>
          </div>
        </div>
        <div class="admin-insight-foot"><span><i class="fa-regular fa-building"></i> {{ $companyEnquiries }} company leads</span><span><i class="fa-regular fa-user"></i> {{ $enquiriesWithoutCompany }} individual enquiries</span></div>
      </article>

      {{-- Blog Content Quality --}}
      <article class="admin-insight-panel">
        <div class="admin-insight-heading"><div><span class="admin-section-eyebrow">CONTENT QUALITY</span><h2>Blog completeness</h2><p>Content depth and media coverage.</p></div><span class="admin-insight-icon is-violet"><i class="fa-regular fa-file-lines"></i></span></div>
        <div class="admin-publishing-summary">
          <div><span>With content</span><strong>{{ $blogContentCount }}</strong></div>
          <div><span>Missing image</span><strong>{{ $blogsWithoutImage }}</strong></div>
          <div><span>Drafts</span><strong>{{ $draftBlogs }}</strong></div>
        </div>
        <div class="admin-breakdown-list">
          @php($publicationRate)
          <div class="admin-breakdown-item">
            <div><strong>Publication rate</strong><span>{{ $publishedBlogs }} of {{ $blogs->count() }} · {{ $publicationRate }}%</span></div>
            <div class="admin-breakdown-track"><span style="width: {{ $publicationRate }}%; background: #6b4c8a;"></span></div>
          </div>
        </div>
        <div class="admin-insight-foot"><span><i class="fa-regular fa-user"></i> {{ $blogAuthors->count() }} {{ \Illuminate\Support\Str::plural('author', $blogAuthors->count()) }}</span><span><i class="fa-solid fa-pen"></i> {{ $blogsUpdatedThisWeek }} updated this week</span></div>
      </article>
    </section>

    </section>

    <section id="section-contacts" class="admin-dashboard-section" role="tabpanel" aria-label="Contact submissions" hidden>
        <div class="admin-section-heading">
          <div><span class="admin-section-eyebrow">INBOX &amp; ENQUIRIES</span><h2>Contact submissions</h2><p>Review website enquiries, customer service interests, and referral sources.</p></div>
          <span class="admin-section-total"><i class="fa-solid fa-inbox"></i> {{ $contacts->count() }} total submissions</span>
        </div>

        <div class="admin-dashboard-metrics admin-insight-metrics" style="margin-bottom: 1.5rem;">
          <article class="admin-metric-card">
            <div class="admin-metric-icon is-green"><i class="fa-regular fa-building"></i></div>
            <div>
              <span class="admin-metric-label">Company enquiries</span>
              <strong>{{ $companyEnquiries }}</strong>
              <small>{{ $enquiriesWithoutCompany }} individual / unspecified</small>
            </div>
          </article>
          <article class="admin-metric-card">
            <div class="admin-metric-icon is-blue"><i class="fa-solid fa-globe"></i></div>
            <div>
              <span class="admin-metric-label">Website provided</span>
              <strong>{{ $enquiriesWithWebsite }}</strong>
              <small>Of {{ $contacts->count() }} submissions</small>
            </div>
          </article>
          <article class="admin-metric-card">
            <div class="admin-metric-icon is-violet"><i class="fa-regular fa-message"></i></div>
            <div>
              <span class="admin-metric-label">Messages included</span>
              <strong>{{ $enquiriesWithMessage }}</strong>
              <small>Project context shared</small>
            </div>
          </article>
          <article class="admin-metric-card">
            <div class="admin-metric-icon is-amber"><i class="fa-solid fa-layer-group"></i></div>
            <div>
              <span class="admin-metric-label">Service categories</span>
              <strong>{{ $serviceCategoryCount }}</strong>
              <small>Distinct services selected</small>
            </div>
          </article>
        </div>

        <div class="admin-table-scroll"><table class="admin-data-table">
          <thead><tr><th>Name and email</th><th>Company</th><th>Service interest</th><th>Received</th><th>Details</th></tr></thead>
          <tbody>
            @forelse($contacts as $contact)
              <tr>
                <td><div class="admin-person-cell"><span class="admin-person-avatar">{{ mb_strtoupper(mb_substr($contact->name, 0, 1)) }}</span><div><strong>{{ $contact->name }}</strong><a href="mailto:{{ $contact->email }}">{{ $contact->email }}</a></div></div></td>
                <td>{{ $contact->company_name ?: 'Individual' }}</td>
                <td><span class="admin-service-tag">{{ $contact->service ?: 'General enquiry' }}</span></td>
                <td><strong class="admin-date-primary">{{ $contact->created_at?->format('M d, Y') }}</strong></td>
                <td><button class="admin-secondary-button" type="button" aria-label="View details for {{ $contact->name }}" title="View contact details" aria-expanded="false" aria-controls="contact-detail-{{ $contact->id }}" onclick="toggleAdminDetails(this, 'contact-detail-{{ $contact->id }}')"><i class="fa-regular fa-eye" aria-hidden="true"></i>View details</button></td>
              </tr>
              <tr id="contact-detail-{{ $contact->id }}" class="admin-detail-row" hidden><td colspan="5"><div class="admin-detail-grid"><div><span>Phone</span><a href="tel:{{ $contact->phone }}">{{ $contact->phone }}</a></div><div><span>Company address</span><strong>{{ $contact->company_address ?: 'Not provided' }}</strong></div><div><span>Website</span>@if($contact->website_url)<a href="{{ \Illuminate\Support\Str::startsWith($contact->website_url, ['http://', 'https://']) ? $contact->website_url : 'https://'.$contact->website_url }}" target="_blank" rel="noopener">{{ $contact->website_url }}</a>@else<strong>Not provided</strong>@endif</div><div><span>Referral source</span><strong>{{ $contact->referral_source ?: 'Not specified' }}</strong></div><div class="admin-detail-message"><span>Message</span><p>{{ $contact->message ?: 'No message provided.' }}</p></div></div></td></tr>
            @empty
              <tr><td colspan="5" class="admin-table-empty"><span class="admin-empty-icon"><i class="fa-regular fa-envelope-open"></i></span><strong>Your inbox is clear</strong><span>New website enquiries will appear here as soon as someone contacts you.</span></td></tr>
            @endforelse
          </tbody>
        </table></div>

        <div class="admin-insights-grid admin-insights-expanded" style="margin-top: 1.5rem;">
          <article class="admin-insight-panel"><div class="admin-insight-heading"><div><span class="admin-section-eyebrow">SERVICE INTEREST</span><h2>Requests by service</h2><p>Most common services selected on the contact form.</p></div><span class="admin-insight-icon"><i class="fa-solid fa-list-check"></i></span></div>
            @if($contactServices->isNotEmpty())<div class="admin-breakdown-list">@foreach($contactServices->take(5) as $service => $count)@php($share = $contacts->count() ? round($count / $contacts->count() * 100) : 0)<div class="admin-breakdown-item"><div><strong>{{ $service }}</strong><span>{{ $count }} · {{ $share }}%</span></div><div class="admin-breakdown-track"><span style="width: {{ $share }}%"></span></div></div>@endforeach</div>@else<p class="admin-insight-empty">Service interest analysis will appear as enquiries arrive.</p>@endif
          </article>
          <article class="admin-insight-panel"><div class="admin-insight-heading"><div><span class="admin-section-eyebrow">REFERRAL SOURCES</span><h2>Where visitors found you</h2><p>Responses selected in the contact form.</p></div><span class="admin-insight-icon is-blue"><i class="fa-solid fa-share-nodes"></i></span></div>
            @if($contactSources->isNotEmpty())<div class="admin-source-chips">@foreach($contactSources as $source => $count)<span>{{ $source }} <b>{{ $count }}</b></span>@endforeach</div>@else<p class="admin-insight-empty">Referral source responses will appear here.</p>@endif
            <div class="admin-insight-foot"><span><i class="fa-regular fa-building"></i> Company enquiries</span><strong>{{ $companyEnquiries }}</strong></div>
          </article>
        </div>
    </section>

    <section id="section-blogs" class="admin-dashboard-section" role="tabpanel" aria-label="Blog articles" hidden>
        <div class="admin-section-heading admin-blog-section-heading">
          <div><span class="admin-section-eyebrow">CONTENT LIBRARY</span><h2>Blog articles</h2><p>Keep your audience informed with useful insights and company updates.</p></div>
          <div style="display:flex;align-items:center;gap:0.75rem;">
            <span class="admin-section-total"><i class="fa-regular fa-newspaper"></i> {{ $blogs->count() }} total</span>
            @can('blogs.create')
            <a href="{{ route('admin.blog.create') }}" class="admin-action-button" aria-label="Create article" title="Create article"><i class="fa-solid fa-plus" aria-hidden="true" style="margin-right: 0.45rem;"></i>Create article</a>
            @endcan
          </div>
        </div>

        <div class="admin-dashboard-metrics admin-insight-metrics" style="margin-bottom: 1.5rem;">
          <article class="admin-metric-card">
            <div class="admin-metric-icon is-green"><i class="fa-solid fa-circle-check"></i></div>
            <div>
              <span class="admin-metric-label">Publishing rate</span>
              <strong>{{ $publicationRate }}%</strong>
              <small>{{ $publishedBlogs }} published</small>
            </div>
          </article>
          <article class="admin-metric-card">
            <div class="admin-metric-icon is-blue"><i class="fa-solid fa-calendar-check"></i></div>
            <div>
              <span class="admin-metric-label">Draft articles</span>
              <strong>{{ $draftBlogs }}</strong>
              <small>Not published</small>
            </div>
          </article>
          <article class="admin-metric-card">
            <div class="admin-metric-icon is-violet"><i class="fa-solid fa-users"></i></div>
            <div>
              <span class="admin-metric-label">Contributing authors</span>
              <strong>{{ $blogAuthors->count() }}</strong>
              <small>Distinct author names</small>
            </div>
          </article>
          <article class="admin-metric-card">
            <div class="admin-metric-icon is-amber"><i class="fa-solid fa-align-left"></i></div>
            <div>
              <span class="admin-metric-label">With article content</span>
              <strong>{{ $blogContentCount }}</strong>
              <small>Articles with formatted text</small>
            </div>
          </article>
        </div>

        <div class="admin-table-scroll"><table class="admin-data-table">
          <thead><tr><th>Article</th><th>Author</th><th>Status</th><th>Updated</th><th>Actions</th></tr></thead>
          <tbody>
            @forelse($blogs as $blog)
              @php($blogStatusLabel = $blog->is_published ? 'Published' : 'Draft')
              <tr>
                <td><div class="admin-article-cell">@if($blog->image_path)<img src="{{ $blog->image_url }}" alt="" loading="lazy">@else<span class="admin-article-placeholder"><i class="fa-regular fa-image"></i></span>@endif<div class="admin-article-title-wrap"><strong>{{ $blog->title }}</strong><button class="admin-article-title-button" type="button" aria-label="Toggle details for {{ $blog->title }}" title="Toggle article details" aria-expanded="false" aria-controls="blog-detail-{{ $blog->id }}" onclick="toggleAdminDetails(this, 'blog-detail-{{ $blog->id }}')"><span>Details</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button></div></div></td>
                <td><strong>{{ $blog->author_name }}</strong></td>
                <td><span class="admin-status-badge {{ $blog->is_published ? '' : 'is-draft' }}"><span></span>{{ $blogStatusLabel }}</span></td>
                <td><strong class="admin-date-primary">{{ $blog->updated_at?->format('M d, Y') }}</strong><span class="admin-date-secondary">{{ $blog->updated_at?->diffForHumans() }}</span></td>
                <td><div class="admin-row-actions">@if($blog->is_published)<a href="{{ route('blog.show', $blog->slug) }}" class="admin-secondary-button" aria-label="View {{ $blog->title }}" title="View article"><i class="fa-regular fa-eye" aria-hidden="true"></i>View</a>@else<a href="{{ route('admin.blog.preview', $blog) }}" class="admin-secondary-button" aria-label="Preview {{ $blog->title }}" title="Preview draft"><i class="fa-regular fa-eye" aria-hidden="true"></i>Preview</a>@endif @can('blogs.edit')<a href="{{ route('admin.blog.edit', $blog) }}" class="admin-secondary-button" aria-label="Edit {{ $blog->title }}" title="Edit article"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>Edit</a>@endcan @can('blogs.delete')<form action="{{ route('admin.blog.destroy', $blog) }}" method="POST" onsubmit="return confirm('Delete this post and its uploaded images? This cannot be undone.');">@csrf @method('DELETE')<button type="submit" class="admin-delete-button" aria-label="Delete {{ $blog->title }}" title="Delete article"><i class="fa-regular fa-trash-can" aria-hidden="true"></i>Delete</button></form>@endcan</div></td>
              </tr>
              <tr id="blog-detail-{{ $blog->id }}" class="admin-detail-row" hidden><td colspan="5"><div class="admin-blog-detail">@if($blog->excerpt)<p class="admin-blog-detail-excerpt">{{ $blog->excerpt }}</p>@endif<div class="admin-blog-detail-meta"><span>Slug: {{ $blog->slug }}</span><span>Status: {{ $blogStatusLabel }}</span>@if($blog->category)<span>Category: {{ $blog->category }}</span>@endif @if($blog->tags)<span>Tags: {{ implode(', ', $blog->tags) }}</span>@endif<span>Published: {{ $blog->published_at?->format('M d, Y') ?? 'Not published' }}</span>@if($blog->author_designation)<span>Author role: {{ $blog->author_designation }}</span>@endif @if($blog->reading_time)<span>Read time: {{ $blog->reading_time }} min</span>@endif<span>Comments: {{ $blog->comment_status ? 'Enabled' : 'Disabled' }}</span></div>@if(filled($blog->content_html))<div class="admin-blog-detail-content">{!! $blog->content_html !!}</div>@endif</div></td></tr>
            @empty
              <tr><td colspan="5" class="admin-table-empty">No blog posts have been created yet.</td></tr>
            @endforelse
          </tbody>
        </table></div>

        @if($blogAuthors->isNotEmpty())
          <article class="admin-insight-panel admin-author-panel" style="margin-top: 1.5rem; max-width: 100%;">
            <div class="admin-insight-heading"><div><span class="admin-section-eyebrow">AUTHOR CONTRIBUTIONS</span><h2>Articles by author</h2><p>Counts include drafts and published articles.</p></div><span class="admin-insight-icon is-violet"><i class="fa-solid fa-pen-nib"></i></span></div>
            <div class="admin-breakdown-list">@foreach($blogAuthors as $author => $count)@php($share = $blogs->count() ? round($count / $blogs->count() * 100) : 0)<div class="admin-breakdown-item"><div><strong>{{ $author }}</strong><span>{{ $count }} {{ \Illuminate\Support\Str::plural('article', $count) }} · {{ $share }}%</span></div><div class="admin-breakdown-track is-violet"><span style="width: {{ $share }}%"></span></div></div>@endforeach</div>
          </article>
        @endif
    </section>

    <section id="section-webpage" class="admin-dashboard-section" role="tabpanel" aria-label="Webpage" hidden>
      <div class="admin-section-heading admin-blog-section-heading">
        <div><span class="admin-section-eyebrow">CONTENT LIBRARY</span><h2>Webpages</h2><p>Manage website pages, their URL sections, and editable content.</p></div>
        <div style="display:flex;align-items:center;gap:0.75rem;">
          <span class="admin-section-total"><i class="fa-regular fa-window-maximize" aria-hidden="true"></i> {{ $servicePages->count() + $industriesCount }} total</span>
          <a href="{{ route('admin.webpages.create') }}" class="admin-action-button" aria-label="Create webpage" title="Create webpage"><i class="fa-solid fa-plus" aria-hidden="true" style="margin-right: 0.45rem;"></i>Create webpage</a>
        </div>
      </div>
      @if(session('success'))<p class="admin-success-message">{{ session('success') }}</p>@endif

      <div style="display:flex;align-items:center;justify-content:space-between;gap:1rem;margin:0 0 1rem;flex-wrap:wrap;">
        <div style="display:flex;gap:0.5rem;" role="tablist" aria-label="Webpage record types">
          <button type="button" class="admin-inline-link webpage-record-tab is-active" data-webpage-record="services" role="tab" aria-selected="true" aria-controls="webpage-record-services" style="border:1px solid #cfe0d3;background:#27623c;color:#fff;padding:0.55rem 0.85rem;border-radius:8px;"><i class="fa-solid fa-screwdriver-wrench" style="margin-right:0.4rem;"></i>Services <span>({{ $servicePages->where('page_section', 'services')->count() }})</span></button>
          @can('industries.view')
          <button type="button" class="admin-inline-link webpage-record-tab" data-webpage-record="industries" role="tab" aria-selected="false" aria-controls="webpage-record-industries" style="border:1px solid #cfe0d3;background:#fff;color:#27623c;padding:0.55rem 0.85rem;border-radius:8px;"><i class="fa-solid fa-industry" style="margin-right:0.4rem;"></i>Industries <span>({{ $industriesCount }})</span></button>
          @endcan
          <button type="button" class="admin-inline-link webpage-record-tab" data-webpage-record="others" role="tab" aria-selected="false" aria-controls="webpage-record-others" style="border:1px solid #cfe0d3;background:#fff;color:#27623c;padding:0.55rem 0.85rem;border-radius:8px;"><i class="fa-solid fa-layer-group" style="margin-right:0.4rem;"></i>Others <span>({{ $servicePages->where('page_section', '!=', 'services')->count() }})</span></button>
        </div>
        <label style="position:relative;width:min(320px,100%);" for="webpage-record-search">
          <i class="fa-solid fa-magnifying-glass" style="position:absolute;left:0.85rem;top:50%;transform:translateY(-50%);color:#789081;"></i>
          <input id="webpage-record-search" type="search" placeholder="Search pages and industries..." aria-label="Search current page records" style="width:100%;box-sizing:border-box;padding:0.65rem 0.85rem 0.65rem 2.35rem;border:1px solid #cfe0d3;border-radius:8px;background:#fff;color:#173622;">
        </label>
      </div>

      <div id="webpage-record-services" class="webpage-record-panel">
      <div class="admin-table-scroll"><table class="admin-data-table" data-search-table="webpage-record-services">
        <thead><tr><th>Webpage</th><th>Section</th><th>URL</th><th>Updated</th><th>Actions</th></tr></thead>
        <tbody>
          @forelse($servicePages->where('page_section', 'services') as $page)
            <tr>
              <td><div class="admin-article-cell"><x-service-thumbnail :page="$page" /><div class="admin-article-title-wrap"><strong class="admin-article-name" title="{{ $page->title }}">{{ $page->display_name }}</strong><button class="admin-article-title-button" type="button" aria-label="Toggle details for {{ $page->display_name }}" title="Toggle webpage details" aria-expanded="false" aria-controls="webpage-detail-{{ $page->id }}" onclick="toggleAdminDetails(this, 'webpage-detail-{{ $page->id }}')"><span>Details</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button></div></div></td>
              <td>{{ $pageSectionLabels[$page->page_section] ?? ucfirst($page->page_section) }}</td>
              <td><code>/{{ $page->page_section }}/{{ $page->slug }}</code></td>
              <td><strong class="admin-date-primary">{{ $page->updated_at?->format('M d, Y') }}</strong><span class="admin-date-secondary">{{ $page->updated_at?->diffForHumans() }}</span></td>
              <td><div class="admin-row-actions"><a href="{{ route('webpages.show', ['section' => $page->page_section, 'slug' => $page->slug]) }}" class="admin-secondary-button" target="_blank" rel="noopener" aria-label="View {{ $page->title }}" title="View webpage"><i class="fa-regular fa-eye" aria-hidden="true"></i>View</a><a href="{{ route('admin.webpages.edit', $page) }}" class="admin-secondary-button" aria-label="Edit {{ $page->title }} settings" title="Edit webpage"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>Edit</a><a href="{{ route('admin.webpages.editor', $page) }}" class="admin-secondary-button" aria-label="Edit {{ $page->title }} sections" title="Edit webpage sections"><i class="fa-solid fa-layer-group" aria-hidden="true"></i>Sections</a><form action="{{ route('admin.webpages.destroy', $page) }}" method="POST" onsubmit="return confirm('Delete this webpage and all its sections? This cannot be undone.');">@csrf @method('DELETE')<button type="submit" class="admin-delete-button" aria-label="Delete {{ $page->title }}" title="Delete webpage"><i class="fa-regular fa-trash-can" aria-hidden="true"></i>Delete</button></form></div></td>
            </tr>
              <tr id="webpage-detail-{{ $page->id }}" class="admin-detail-row" hidden><td colspan="5"><div class="admin-blog-detail"><p class="admin-blog-detail-excerpt">{{ $page->meta_description }}</p><div class="admin-blog-detail-meta"><span>URL: /{{ $page->page_section }}/{{ $page->slug }}</span><span>Section: {{ $pageSectionLabels[$page->page_section] ?? ucfirst($page->page_section) }}</span><span>{{ $page->sections_count }} content sections</span><span>Page title: {{ $page->title }}</span>@if($page->meta_title)<span>Meta title: {{ $page->meta_title }}</span>@endif @if($page->meta_description)<span>Meta description: {{ $page->meta_description }}</span>@endif @if($page->meta_keywords)<span>Meta keywords: {{ $page->meta_keywords }}</span>@endif</div></div></td></tr>
          @empty
            <tr><td colspan="5" class="admin-table-empty">No webpages have been created yet.</td></tr>
          @endforelse
        </tbody>
      </table></div>
      </div>

      <div id="webpage-record-others" class="webpage-record-panel" role="tabpanel" aria-label="Other page records" hidden>
        <div class="admin-section-heading" style="margin:0.25rem 0 1rem;padding:0;border:0;">
          <div><span class="admin-section-eyebrow">OTHER PAGE RECORDS</span><h2 style="font-size:1.15rem;">Others</h2><p>Insights and other non-service pages are listed here.</p></div>
        </div>
        <div class="admin-table-scroll">
          <table class="admin-data-table" data-search-table="webpage-record-others">
            <thead><tr><th>Page</th><th>Section</th><th>URL</th><th>Updated</th><th>Actions</th></tr></thead>
            <tbody>
              @forelse($servicePages->where('page_section', '!=', 'services') as $page)
                <tr>
                  <td><div class="admin-article-cell"><x-service-thumbnail :page="$page" /><div class="admin-article-title-wrap"><strong class="admin-article-name" title="{{ $page->title }}">{{ $page->display_name }}</strong><button class="admin-article-title-button" type="button" aria-label="Toggle details for {{ $page->display_name }}" title="Toggle webpage details" aria-expanded="false" aria-controls="webpage-detail-other-{{ $page->id }}" onclick="toggleAdminDetails(this, 'webpage-detail-other-{{ $page->id }}')"><span>Details</span><i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button></div></div></td>
                  <td>{{ $pageSectionLabels[$page->page_section] ?? ucfirst($page->page_section) }}</td>
                  <td><code>/{{ $page->page_section }}/{{ $page->slug }}</code></td>
                  <td><strong class="admin-date-primary">{{ $page->updated_at?->format('M d, Y') }}</strong><span class="admin-date-secondary">{{ $page->updated_at?->diffForHumans() }}</span></td>
                  <td><div class="admin-row-actions"><a href="{{ route('webpages.show', ['section' => $page->page_section, 'slug' => $page->slug]) }}" class="admin-secondary-button" target="_blank" rel="noopener" aria-label="View {{ $page->title }}" title="View page"><i class="fa-regular fa-eye" aria-hidden="true"></i>View</a><a href="{{ route('admin.webpages.edit', $page) }}" class="admin-secondary-button" aria-label="Edit {{ $page->title }} settings" title="Edit page"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>Edit</a><a href="{{ route('admin.webpages.editor', $page) }}" class="admin-secondary-button" aria-label="Edit {{ $page->title }} sections" title="Edit page sections"><i class="fa-solid fa-layer-group" aria-hidden="true"></i>Sections</a><form action="{{ route('admin.webpages.destroy', $page) }}" method="POST" onsubmit="return confirm('Delete this webpage and all its sections? This cannot be undone.');">@csrf @method('DELETE')<button type="submit" class="admin-delete-button" aria-label="Delete {{ $page->title }}" title="Delete page"><i class="fa-regular fa-trash-can" aria-hidden="true"></i>Delete</button></form></div></td>
                </tr>
                <tr id="webpage-detail-other-{{ $page->id }}" class="admin-detail-row" hidden><td colspan="5"><div class="admin-blog-detail"><p class="admin-blog-detail-excerpt">{{ $page->meta_description }}</p><div class="admin-blog-detail-meta"><span>URL: /{{ $page->page_section }}/{{ $page->slug }}</span><span>Section: {{ $pageSectionLabels[$page->page_section] ?? ucfirst($page->page_section) }}</span><span>{{ $page->sections_count }} content sections</span><span>Page title: {{ $page->title }}</span>@if($page->meta_title)<span>Meta title: {{ $page->meta_title }}</span>@endif @if($page->meta_description)<span>Meta description: {{ $page->meta_description }}</span>@endif @if($page->meta_keywords)<span>Meta keywords: {{ $page->meta_keywords }}</span>@endif</div></div></td></tr>
              @empty
                <tr><td colspan="5" class="admin-table-empty">No other pages have been created yet.</td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </div>

      @can('industries.view')
      <div id="webpage-record-industries" class="webpage-record-panel" hidden>
      <div class="admin-section-heading" style="margin:0.25rem 0 1rem;padding:0;border:0;">
        <div><span class="admin-section-eyebrow">INDUSTRY PAGE RECORDS</span><h2 style="font-size:1.15rem;">Industries</h2><p>Manage industry landing pages and their visual sections.</p></div>
        @can('industries.create')
        <a href="{{ route('admin.industries.create') }}" class="admin-action-button" aria-label="Add Industry" title="Add Industry"><i class="fa-solid fa-plus" style="margin-right:0.45rem;"></i>Add Industry</a>
        @endcan
      </div>
      <div class="admin-table-scroll">
        <table class="admin-data-table" data-search-table="webpage-record-industries">
          <thead><tr><th>Industry</th><th>Live URL</th><th>Status</th><th>Updated</th><th>Actions</th></tr></thead>
          <tbody>
            @forelse($industries as $industry)
              <tr>
                <td><div class="admin-person-cell"><span class="admin-person-avatar" style="background:#eaf6ec;color:#2f6f46;"><i class="{{ $industry->icon ?: 'fa-solid fa-industry' }}"></i></span><div><strong>{{ $industry->name }}</strong>@if($industry->short_description)<span style="display:block;font-size:0.8rem;color:#64748b;max-width:340px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $industry->short_description }}</span>@endif</div></div></td>
                <td><code>/who-we-serve/{{ $industry->slug }}</code></td>
                <td><span class="admin-status-badge {{ $industry->is_published ? '' : 'is-draft' }}"><span></span>{{ $industry->is_published ? 'Published' : 'Draft' }}</span></td>
                <td><strong class="admin-date-primary">{{ $industry->updated_at?->format('M d, Y') ?? '—' }}</strong><span class="admin-date-secondary">{{ $industry->updated_at?->diffForHumans() }}</span></td>
                <td><div class="admin-row-actions">@if($industry->is_published)<a href="{{ route('industries.show', ['slug' => $industry->slug]) }}" target="_blank" rel="noopener" class="admin-secondary-button"><i class="fa-regular fa-eye"></i>View</a>@endif @can('industries.edit')<a href="{{ route('admin.industries.edit', $industry) }}" class="admin-secondary-button"><i class="fa-regular fa-pen-to-square"></i>Edit</a><a href="{{ route('admin.industries.editor', $industry) }}" class="admin-secondary-button"><i class="fa-solid fa-layer-group"></i>Sections</a>@endcan @can('industries.delete')<form action="{{ route('admin.industries.destroy', $industry) }}" method="POST" onsubmit="return confirm('Delete this industry? This cannot be undone.');">@csrf @method('DELETE')<button type="submit" class="admin-delete-button"><i class="fa-regular fa-trash-can"></i>Delete</button></form>@endcan</div></td>
              </tr>
            @empty
              <tr><td colspan="5" class="admin-table-empty"><strong>No industries yet</strong><span>Select “Add Industry” to create a page.</span></td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      </div>
      @endcan
    </section>

    <section id="section-testimonials" class="admin-dashboard-section" role="tabpanel" aria-label="Testimonials" hidden>
      <div class="admin-section-heading admin-blog-section-heading">
        <div>
          <span class="admin-section-eyebrow">CUSTOMER VOICES</span>
          <h2>Customer Testimonials</h2>
          <p>Verified client reviews stored in the database and showcased live in the marquee on the home page.</p>
        </div>
        <div style="display:flex; align-items:center; gap:0.75rem;">
          <span class="admin-section-total"><i class="fa-regular fa-star"></i> {{ $testimonialsCount }} total</span>
          @can('testimonials.create')
          <a href="{{ route('admin.testimonials.create') }}" class="admin-action-button" aria-label="Add testimonial" title="Add testimonial">
            <i class="fa-solid fa-plus" aria-hidden="true" style="margin-right: 0.45rem;"></i>Add testimonial
          </a>
          @endcan
        </div>
      </div>

      <div class="admin-dashboard-metrics admin-insight-metrics" style="margin-bottom: 1.5rem;">
        <article class="admin-metric-card">
          <div class="admin-metric-icon is-amber"><i class="fa-solid fa-star"></i></div>
          <div>
            <span class="admin-metric-label">Average Rating</span>
            <strong>{{ $averageRating }} <small style="font-size:0.8rem; font-weight:500; color:#6b7280;">/ 5.0</small></strong>
            <small>Across {{ $testimonialsCount }} verified reviews</small>
          </div>
        </article>
        <article class="admin-metric-card">
          <div class="admin-metric-icon is-green"><i class="fa-solid fa-award"></i></div>
          <div>
            <span class="admin-metric-label">5-Star Reviews</span>
            <strong>{{ $fiveStarCount }}</strong>
            <small>{{ $testimonialsCount > 0 ? round(($fiveStarCount / $testimonialsCount) * 100) : 0 }}% top-tier satisfaction</small>
          </div>
        </article>
        <article class="admin-metric-card">
          <div class="admin-metric-icon is-blue"><i class="fa-solid fa-comments"></i></div>
          <div>
            <span class="admin-metric-label">Total Testimonials</span>
            <strong>{{ $testimonialsCount }}</strong>
            <small>Stored in database</small>
          </div>
        </article>
        <article class="admin-metric-card">
          <div class="admin-metric-icon is-violet"><i class="fa-solid fa-display"></i></div>
          <div>
            <span class="admin-metric-label">Website Visibility</span>
            <strong style="color: #397b4e;">Live</strong>
            <small>Displaying on Home Page marquee</small>
          </div>
        </article>
      </div>

      <div class="admin-table-scroll">
        <table class="admin-data-table">
          <thead>
            <tr>
              <th>Customer</th>
              <th>Location / Company</th>
              <th>Rating</th>
              <th>Review Excerpt</th>
              <th>Added</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse($testimonials as $testimonial)
              <tr>
                <td>
                  <div class="admin-person-cell">
                    @if($testimonial->image)
                      <img src="{{ \App\Support\ImageUrl::resolve($testimonial->image) }}" alt="{{ $testimonial->name }}" style="width: 42px; height: 42px; border-radius: 50%; object-fit: cover; flex-shrink: 0; border: 1px solid #d1d5db;">
                    @else
                      <span class="admin-person-avatar" style="width: 42px; height: 42px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; background: #eaf6ec; color: #397b4e; flex-shrink: 0;">{{ mb_strtoupper(mb_substr($testimonial->name, 0, 1)) }}</span>
                    @endif
                    <div>
                      <strong>{{ $testimonial->name }}</strong>
                    </div>
                  </div>
                </td>
                <td>
                  <span class="admin-service-tag">{{ $testimonial->location ?: 'Not specified' }}</span>
                </td>
                <td>
                  <span class="admin-status-badge" style="background-color: #fff7ed; color: #ea580c; border: 1px solid #fed7aa; font-weight: 600;">
                    <i class="fa-solid fa-star" style="font-size: 0.72rem; margin-right: 0.25rem;"></i>{{ number_format((float) $testimonial->rating, 1) }} / 5
                  </span>
                </td>
                <td>
                  <div style="max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #4b5563;" title="{{ $testimonial->content }}">
                    “{{ $testimonial->content }}”
                  </div>
                </td>
                <td>
                  <strong class="admin-date-primary">{{ $testimonial->created_at ? $testimonial->created_at->format('M d, Y') : '—' }}</strong>
                  <span class="admin-date-secondary">{{ $testimonial->created_at ? $testimonial->created_at->diffForHumans() : '' }}</span>
                </td>
                <td>
                  <div class="admin-row-actions">
                    <button class="admin-secondary-button" type="button" aria-label="Toggle details for {{ $testimonial->name }}" title="Toggle full review" aria-expanded="false" aria-controls="testimonial-detail-{{ $testimonial->id }}" onclick="toggleAdminDetails(this, 'testimonial-detail-{{ $testimonial->id }}')">
                      <i class="fa-regular fa-eye" aria-hidden="true"></i>Details
                    </button>
                    @can('testimonials.edit')
                    <a href="{{ route('admin.testimonials.edit', $testimonial) }}" class="admin-secondary-button" aria-label="Edit {{ $testimonial->name }}" title="Edit testimonial">
                      <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>Edit
                    </a>
                    @endcan
                    @can('testimonials.delete')
                    <form action="{{ route('admin.testimonials.destroy', $testimonial) }}" method="POST" onsubmit="return confirm('Delete this testimonial? This cannot be undone.');" style="display:inline-block; margin:0;">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="admin-delete-button" aria-label="Delete {{ $testimonial->name }}" title="Delete testimonial">
                        <i class="fa-regular fa-trash-can" aria-hidden="true"></i>Delete
                      </button>
                    </form>
                    @endcan
                  </div>
                </td>
              </tr>
              <tr id="testimonial-detail-{{ $testimonial->id }}" class="admin-detail-row" hidden>
                <td colspan="6">
                  <div class="admin-detail-grid">
                    <div><span>Customer Name</span><strong>{{ $testimonial->name }}</strong></div>
                    <div><span>Location / Company</span><strong>{{ $testimonial->location ?: 'Not specified' }}</strong></div>
                    <div><span>Star Rating</span><strong style="color: #ea580c;">★ {{ number_format((float) $testimonial->rating, 1) }} out of 5.0</strong></div>
                    <div><span>Date Recorded</span><strong>{{ $testimonial->created_at ? $testimonial->created_at->format('M d, Y · g:i A') : '—' }}</strong></div>
                    <div class="admin-detail-message" style="grid-column: 1 / -1;">
                      <span>Full Customer Testimonial</span>
                      <p style="font-size: 0.95rem; line-height: 1.6; color: #374151;">“{{ $testimonial->content }}”</p>
                    </div>
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="admin-table-empty">
                  <span class="admin-empty-icon"><i class="fa-regular fa-star"></i></span>
                  <strong>No testimonials found in database</strong>
                  <span>Click "Add testimonial" above to record customer feedback.</span>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    <section id="section-faqs" class="admin-dashboard-section" role="tabpanel" aria-label="FAQs" hidden>
      <div class="admin-section-heading admin-blog-section-heading">
        <div>
          <span class="admin-section-eyebrow">HELP CENTER CONTENT</span>
          <h2>Frequently Asked Questions</h2>
          <p>Manage answers to common questions shown to your website visitors.</p>
        </div>
        <div style="display:flex; align-items:center; gap:0.75rem;">
          <span class="admin-section-total"><i class="fa-regular fa-circle-question"></i> {{ $faqsCount }} total</span>
          @can('faqs.create')
          <a href="{{ route('admin.faqs.create') }}" class="admin-action-button" aria-label="Add FAQ" title="Add FAQ">
            <i class="fa-solid fa-plus" aria-hidden="true" style="margin-right: 0.45rem;"></i>Add FAQ
          </a>
          @endcan
        </div>
      </div>

      <div class="admin-table-scroll">
        <table class="admin-data-table">
          <thead>
            <tr>
              <th>Question</th>
              <th>Category</th>
              <th>Status</th>
              <th>Updated</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse($faqs as $faq)
              <tr>
                <td><strong>{{ $faq->question }}</strong></td>
                <td><span class="admin-service-tag">{{ $faq->category ?: 'Uncategorized' }}</span></td>
                <td>
                  <span class="admin-status-badge {{ $faq->is_published ? '' : 'is-draft' }}">
                    <span></span>{{ $faq->is_published ? 'Published' : 'Draft' }}
                  </span>
                </td>
                <td>
                  <strong class="admin-date-primary">{{ $faq->updated_at?->format('M d, Y') ?? '—' }}</strong>
                  <span class="admin-date-secondary">{{ $faq->updated_at?->diffForHumans() }}</span>
                </td>
                <td>
                  <div class="admin-row-actions">
                    @can('faqs.edit')
                    <a href="{{ route('admin.faqs.edit', $faq) }}" class="admin-secondary-button" aria-label="Edit FAQ: {{ $faq->question }}" title="Edit FAQ">
                      <i class="fa-regular fa-pen-to-square" aria-hidden="true"></i>Edit
                    </a>
                    @endcan
                    @can('faqs.delete')
                    <form action="{{ route('admin.faqs.destroy', $faq) }}" method="POST" onsubmit="return confirm('Delete this FAQ? This cannot be undone.');" style="display:inline-block; margin:0;">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="admin-delete-button" aria-label="Delete FAQ: {{ $faq->question }}" title="Delete FAQ">
                        <i class="fa-regular fa-trash-can" aria-hidden="true"></i>Delete
                      </button>
                    </form>
                    @endcan
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="admin-table-empty">
                  <span class="admin-empty-icon"><i class="fa-regular fa-circle-question"></i></span>
                  <strong>No FAQs yet</strong>
                  <span>Select “Add FAQ” to create your first answer.</span>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    {{-- ================= ROLES & PERMISSIONS SECTION (SPATIE RBAC) ================= --}}
    @can('roles.view')
    <section id="section-roles" class="admin-dashboard-section" role="tabpanel" aria-label="Roles & Permissions" hidden>
      <div class="admin-section-heading admin-blog-section-heading">
        <div>
          <span class="admin-section-eyebrow">ACCESS CONTROL &amp; SECURITY</span>
          <h2>Roles &amp; Permissions (Spatie RBAC)</h2>
          <p>Manage role hierarchies, assign granular CRUD permissions, and control user access across the admin panel.</p>
        </div>
        <div style="display:flex; align-items:center; gap:0.75rem;">
          <span class="admin-section-total"><i class="fa-solid fa-shield-halved"></i> {{ $roles->count() }} roles</span>
          @can('roles.create')
          <a href="{{ route('admin.roles.index') }}#createRoleCard" class="admin-action-button" aria-label="Create Role" title="Create Role">
            <i class="fa-solid fa-plus" aria-hidden="true" style="margin-right: 0.45rem;"></i>Create Role
          </a>
          @endcan
        </div>
      </div>

      <div class="admin-dashboard-metrics admin-insight-metrics" style="margin-bottom: 1.5rem;">
        <article class="admin-metric-card">
          <div class="admin-metric-icon is-green"><i class="fa-solid fa-user-shield"></i></div>
          <div>
            <span class="admin-metric-label">System Roles</span>
            <strong>{{ $roles->count() }}</strong>
            <small>Configured roles</small>
          </div>
        </article>
        <article class="admin-metric-card">
          <div class="admin-metric-icon is-blue"><i class="fa-solid fa-key"></i></div>
          <div>
            <span class="admin-metric-label">CRUD Permissions</span>
            <strong>{{ \Spatie\Permission\Models\Permission::count() }}</strong>
            <small>Fine-grained abilities</small>
          </div>
        </article>
        <article class="admin-metric-card">
          <div class="admin-metric-icon is-violet"><i class="fa-solid fa-users-gear"></i></div>
          <div>
            <span class="admin-metric-label">Admin Accounts</span>
            <strong>{{ $allUsers->count() }}</strong>
            <small>Configured staff users</small>
          </div>
        </article>
        <article class="admin-metric-card">
          <div class="admin-metric-icon is-amber"><i class="fa-solid fa-lock"></i></div>
          <div>
            <span class="admin-metric-label">RBAC Security Status</span>
            <strong style="color: #397b4e; font-size: 1.15rem;">Spatie Shield Active</strong>
            <small>All CRUD routes protected</small>
          </div>
        </article>
      </div>

      {{-- Roles Table --}}
      <div class="admin-card" style="background:#fff; border-radius:12px; border:1px solid #e2eae2; padding:1.5rem; margin-bottom:1.5rem; box-shadow:0 2px 8px rgba(0,0,0,0.02);">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1.25rem;">
          <h3 style="margin:0; font-size:1.1rem; color:#1a2e20; font-weight:750;">
            <i class="fa-solid fa-shield-halved" style="color:#398158; margin-right:0.4rem;"></i> Defined Roles &amp; Permissions
          </h3>
          <a href="{{ route('admin.roles.index') }}" class="admin-secondary-button" style="text-decoration:none;">
            <i class="fa-solid fa-arrow-up-right-from-square"></i> Full Roles Manager
          </a>
        </div>

        <div class="admin-table-scroll">
          <table class="admin-data-table">
            <thead>
              <tr>
                <th>Role Name</th>
                <th>Guard</th>
                <th>Users</th>
                <th>Assigned Permissions</th>
                <th style="text-align: right;">Actions</th>
              </tr>
            </thead>
            <tbody>
              @foreach($roles as $role)
                <tr>
                  <td>
                    <div style="display:flex; align-items:center; gap:0.55rem;">
                      <span style="display:inline-flex; align-items:center; justify-content:center; width:28px; height:28px; border-radius:6px; background:{{ in_array($role->name, ['super-admin', 'admin']) ? '#ecfdf5' : '#eff6ff' }}; color:{{ in_array($role->name, ['super-admin', 'admin']) ? '#059669' : '#2563eb' }}; font-size:0.85rem;">
                        <i class="fa-solid {{ in_array($role->name, ['super-admin', 'admin']) ? 'fa-crown' : 'fa-user-tag' }}"></i>
                      </span>
                      <div>
                        <strong style="font-size:0.92rem; color:#1e293b; text-transform:capitalize;">{{ str_replace('-', ' ', $role->name) }}</strong>
                        @if(in_array($role->name, ['super-admin', 'admin']))
                          <small style="display:block; font-size:0.7rem; color:#059669; font-weight:600;">System Protected</small>
                        @endif
                      </div>
                    </div>
                  </td>
                  <td><span style="font-family:monospace; font-size:0.8rem; background:#f1f5f9; padding:0.2rem 0.5rem; border-radius:4px; color:#475569;">{{ $role->guard_name }}</span></td>
                  <td><span style="font-weight:600; color:#334155; font-size:0.88rem;">{{ $role->users->count() }} user(s)</span></td>
                  <td>
                    <div style="display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap; max-width:550px;">
                      @if($role->name === 'super-admin')
                        <span style="display:inline-flex; align-items:center; gap:0.3rem; font-size:0.75rem; font-weight:700; background:#dcfce7; color:#15803d; padding:0.25rem 0.6rem; border-radius:9999px;">
                          <i class="fa-solid fa-asterisk" style="font-size:0.65rem;"></i> All System Permissions (Wildcard)
                        </span>
                      @else
                        <span style="font-weight:700; color:#0f766e; background:#ccfbf1; padding:0.2rem 0.55rem; border-radius:9999px; font-size:0.75rem;">
                          {{ $role->permissions->count() }} permissions
                        </span>
                        @foreach($role->permissions->take(4) as $perm)
                          <span style="font-size:0.72rem; background:#f1f5f9; color:#475569; border:1px solid #e2e8f0; padding:0.15rem 0.45rem; border-radius:4px;">{{ $perm->name }}</span>
                        @endforeach
                        @if($role->permissions->count() > 4)
                          <span style="font-size:0.72rem; color:#64748b; font-weight:600;">+{{ $role->permissions->count() - 4 }} more</span>
                        @endif
                      @endif
                    </div>
                  </td>
                  <td style="text-align: right;">
                    <div class="admin-row-actions" style="justify-content: flex-end;">
                      @can('roles.edit')
                      <a href="{{ route('admin.roles.index') }}" class="admin-secondary-button" title="Configure permissions">
                        <i class="fa-solid fa-sliders"></i> Permissions
                      </a>
                      @endcan
                      @can('roles.delete')
                      @if(!in_array($role->name, ['super-admin', 'admin']))
                        <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" onsubmit="return confirm('Delete this role?');" style="display:inline-block; margin:0;">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="admin-delete-button" title="Delete role"><i class="fa-regular fa-trash-can"></i></button>
                        </form>
                      @endif
                      @endcan
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>

      {{-- User Role Assignment --}}
      <div class="admin-card" style="background:#fff; border-radius:12px; border:1px solid #e2eae2; padding:1.5rem; margin-bottom:1.5rem; box-shadow:0 2px 8px rgba(0,0,0,0.02);">
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1.25rem;">
          <div>
            <h3 style="margin:0; font-size:1.1rem; color:#1a2e20; font-weight:750;">
              <i class="fa-solid fa-users-gear" style="color:#2563eb; margin-right:0.4rem;"></i> User Role Assignment
            </h3>
            <p style="margin:0.25rem 0 0; font-size:0.85rem; color:#64748b;">Grant or update roles for administrator staff users.</p>
          </div>
        </div>

        <div class="admin-table-scroll">
          <table class="admin-data-table">
            <thead>
              <tr>
                <th>User</th>
                <th>Current Role</th>
                <th>Admin Flag</th>
                <th>Update Role</th>
              </tr>
            </thead>
            <tbody>
              @foreach($allUsers as $usr)
                <tr>
                  <td>
                    <div class="admin-person-cell">
                      <span class="admin-person-avatar" style="background:linear-gradient(135deg, #10b981 0%, #047857 100%); color:#fff; font-weight:750;">
                        {{ mb_strtoupper(mb_substr($usr->name, 0, 1)) }}
                      </span>
                      <div>
                        <strong style="color:#1e293b;">{{ $usr->name }}</strong>
                        <a href="mailto:{{ $usr->email }}" style="color:#64748b; font-size:0.8rem; text-decoration:none;">{{ $usr->email }}</a>
                      </div>
                    </div>
                  </td>
                  <td>
                    @php($primaryRole = $usr->roles->pluck('name')->first() ?: ($usr->is_admin ? 'super-admin' : 'None'))
                    <span style="display:inline-flex; align-items:center; gap:0.35rem; font-size:0.8rem; font-weight:700; padding:0.25rem 0.65rem; border-radius:9999px; background:{{ in_array($primaryRole, ['super-admin', 'admin']) ? '#ecfdf5' : '#eff6ff' }}; color:{{ in_array($primaryRole, ['super-admin', 'admin']) ? '#059669' : '#1d4ed8' }}; border:1px solid {{ in_array($primaryRole, ['super-admin', 'admin']) ? '#a7f3d0' : '#bfdbfe' }};">
                      <i class="fa-solid fa-shield"></i> {{ ucwords(str_replace('-', ' ', $primaryRole)) }}
                    </span>
                  </td>
                  <td>
                    <span style="font-size:0.8rem; font-weight:600; color:{{ $usr->is_admin ? '#059669' : '#64748b' }};">
                      <i class="fa-solid {{ $usr->is_admin ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i> {{ $usr->is_admin ? 'Yes (Admin)' : 'No' }}
                    </span>
                  </td>
                  <td>
                    @can('users.manage')
                    <form action="{{ route('admin.roles.assign-user') }}" method="POST" style="display:flex; align-items:center; gap:0.5rem; margin:0;">
                      @csrf
                      <input type="hidden" name="user_id" value="{{ $usr->id }}">
                      <select name="role" style="padding:0.4rem 0.65rem; border:1px solid #cbd5e1; border-radius:6px; font-size:0.82rem; background:#fff; color:#1e293b; min-width:140px;">
                        @foreach($roles as $r)
                          <option value="{{ $r->name }}" {{ $usr->hasRole($r->name) ? 'selected' : '' }}>
                            {{ ucwords(str_replace('-', ' ', $r->name)) }}
                          </option>
                        @endforeach
                      </select>
                      <button type="submit" class="admin-secondary-button" style="padding:0.4rem 0.65rem; font-size:0.8rem;">
                        Save
                      </button>
                    </form>
                    @else
                    <span style="font-size:0.8rem; color:#94a3b8;">Restricted</span>
                    @endcan
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </section>
    @endcan
    
<script>
  document.addEventListener('DOMContentLoaded', () => {
    const recordButtons = document.querySelectorAll('.webpage-record-tab');
    const searchInput = document.getElementById('webpage-record-search');

    function showWebpageRecord(recordName) {
      recordButtons.forEach((button) => {
        const selected = button.dataset.webpageRecord === recordName;
        button.classList.toggle('is-active', selected);
        button.style.background = selected ? '#27623c' : '#fff';
        button.style.color = selected ? '#fff' : '#27623c';
        button.setAttribute('aria-selected', String(selected));
      });

      document.querySelectorAll('.webpage-record-panel').forEach((panel) => {
        panel.hidden = panel.id !== `webpage-record-${recordName}`;
      });

      if (searchInput) {
        searchInput.value = '';
        filterWebpageRecords('');
      }

      const url = new URL(window.location.href);
      url.searchParams.set('record', recordName);
      window.history.replaceState({}, '', url);
    }

    function filterWebpageRecords(query) {
      const visiblePanel = document.querySelector('.webpage-record-panel:not([hidden])');
      if (!visiblePanel) return;
      const table = visiblePanel.querySelector('[data-search-table]');
      if (!table) return;

      const term = query.trim().toLowerCase();
      table.querySelectorAll('tbody tr').forEach((row) => {
        if (row.classList.contains('admin-detail-row')) return;
        row.hidden = term !== '' && !row.textContent.toLowerCase().includes(term);
      });
    }

    recordButtons.forEach((button) => button.addEventListener('click', () => showWebpageRecord(button.dataset.webpageRecord)));
    if (searchInput) searchInput.addEventListener('input', (event) => filterWebpageRecords(event.target.value));

    const urlParams = new URLSearchParams(window.location.search);
    const requestedRecord = ['industries', 'others'].includes(urlParams.get('record')) || urlParams.get('record') === 'services'
      ? urlParams.get('record')
      : (urlParams.get('tab') === 'industries' ? 'industries' : 'services');
    showWebpageRecord(requestedRecord);
  });

  function initializeAdminActivityChart() {
    const svg = document.getElementById('adminActivityChart');
    const dataElement = document.getElementById('adminChartData');
    if (!svg || !dataElement) return;

    const chartData = JSON.parse(dataElement.textContent);
    const tooltip = document.getElementById('adminChartTooltip');
    const contactTotal = document.getElementById('chartContactTotal');
    const blogTotal = document.getElementById('chartBlogTotal');
    const enabled = { contacts: true, blogs: true };
    let range = '30d';
    const ns = 'http://www.w3.org/2000/svg';
    const palette = { contacts: '#398158', blogs: '#4d53a0' };
    const names = { contacts: 'Contacts', blogs: 'Blog articles' };
    const create = (tag, attrs = {}) => {
      const el = document.createElementNS(ns, tag);
      Object.entries(attrs).forEach(([key, value]) => el.setAttribute(key, value));
      return el;
    };

    function render() {
      const current = chartData[range];
      const labels = current.labels;
      const chartSeries = ['contacts', 'blogs'].filter((key) => enabled[key]);
      const allValues = chartSeries.flatMap((key) => current[key]);
      const maxValue = Math.max(1, ...allValues);
      const topScale = Math.ceil(maxValue * 1.15);
      const left = 62, right = 22, top = 24, bottom = 48, width = 1000, height = 330;
      const plotWidth = width - left - right, plotHeight = height - top - bottom;
      const x = (index) => left + (labels.length <= 1 ? plotWidth / 2 : index * plotWidth / (labels.length - 1));
      const y = (value) => top + plotHeight - (value / topScale) * plotHeight;
      svg.replaceChildren();

      const defs = create('defs');
      [['contacts', '#398158'], ['blogs', '#4d53a0']].forEach(([key, color]) => {
        const gradient = create('linearGradient', { id: `chart-fill-${key}`, x1: '0', x2: '0', y1: '0', y2: '1' });
        gradient.append(create('stop', { offset: '0%', 'stop-color': color, 'stop-opacity': '0.22' }));
        gradient.append(create('stop', { offset: '100%', 'stop-color': color, 'stop-opacity': '0.015' }));
        defs.append(gradient);
      });
      svg.append(defs);

      for (let tick = 0; tick <= 4; tick++) {
        const value = Math.round(topScale * (4 - tick) / 4);
        const yy = top + plotHeight * tick / 4;
        svg.append(create('line', { x1: left, x2: width - right, y1: yy, y2: yy, class: 'admin-chart-grid-line' }));
        const label = create('text', { x: left - 14, y: yy + 4, 'text-anchor': 'end', class: 'admin-chart-axis-label' });
        label.textContent = value;
        svg.append(label);
      }

      const labelStep = Math.max(1, Math.ceil(labels.length / 7));
      labels.forEach((label, index) => {
        if (index % labelStep !== 0 && index !== labels.length - 1) return;
        const tickLabel = create('text', { x: x(index), y: height - 15, 'text-anchor': 'middle', class: 'admin-chart-axis-label' });
        tickLabel.textContent = label;
        svg.append(tickLabel);
      });

      chartSeries.forEach((key) => {
        const values = current[key];
        const points = values.map((value, index) => ({ x: x(index), y: y(value), value, label: labels[index], index }));
        let linePath = `M ${points[0].x} ${points[0].y}`;
        for (let i = 0; i < points.length - 1; i++) {
          const a = points[i], b = points[i + 1], dx = (b.x - a.x) / 3;
          linePath += ` C ${a.x + dx} ${a.y}, ${b.x - dx} ${b.y}, ${b.x} ${b.y}`;
        }
        const areaPath = `${linePath} L ${points[points.length - 1].x} ${top + plotHeight} L ${points[0].x} ${top + plotHeight} Z`;
        svg.append(create('path', { d: areaPath, fill: `url(#chart-fill-${key})`, class: 'admin-chart-area' }));
        svg.append(create('path', { d: linePath, stroke: palette[key], class: 'admin-chart-line' }));

        points.forEach((point) => {
          const dot = create('circle', { cx: point.x, cy: point.y, r: '5.5', fill: palette[key], class: 'admin-chart-point', tabindex: '0', role: 'img' });
          const tip = `${point.label} · ${names[key]}: ${point.value} · Contacts: ${current.contacts[point.index]} · Blog articles: ${current.blogs[point.index]}`;
          dot.setAttribute('aria-label', tip);
          dot.addEventListener('mouseenter', () => { tooltip.textContent = tip; dot.classList.add('is-highlighted'); });
          dot.addEventListener('mouseleave', () => { dot.classList.remove('is-highlighted'); });
          dot.addEventListener('focus', () => { tooltip.textContent = tip; dot.classList.add('is-highlighted'); });
          dot.addEventListener('blur', () => { dot.classList.remove('is-highlighted'); });
          svg.append(dot);
        });
      });

      contactTotal.textContent = current.contacts.reduce((sum, value) => sum + value, 0);
      blogTotal.textContent = current.blogs.reduce((sum, value) => sum + value, 0);
      tooltip.textContent = chartSeries.length ? 'Hover or focus a graph point to see its details.' : 'Select a data series to display it.';
    }

    document.querySelectorAll('[data-chart-range]').forEach((button) => button.addEventListener('click', () => {
      range = button.dataset.chartRange;
      document.querySelectorAll('[data-chart-range]').forEach((option) => option.setAttribute('aria-pressed', String(option === button)));
      render();
    }));
    document.querySelectorAll('[data-chart-series]').forEach((button) => button.addEventListener('click', () => {
      const key = button.dataset.chartSeries;
      enabled[key] = !enabled[key];
      button.setAttribute('aria-pressed', String(enabled[key]));
      render();
    }));
    render();
  }

  document.addEventListener('DOMContentLoaded', initializeAdminActivityChart);
</script>
@endsection
