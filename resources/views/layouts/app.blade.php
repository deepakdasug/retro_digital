<!DOCTYPE html>
<html lang="en">
@php
  $seoBaseUrl = rtrim((string) (config('seo.canonical_url') ?: config('app.url')), '/');
  $seoPath = trim(request()->path(), '/');
  $defaultCanonical = $seoBaseUrl . '/' . ($seoPath === '' ? '' : $seoPath);
  $seoNoindex = \App\Support\SeoIndexing::shouldNoindex(request()->getHost());
  $defaultRobots = $seoNoindex
      ? 'noindex, nofollow, noarchive, nosnippet'
      : (request()->routeIs('admin.*')
          || request()->is('login', 'register', 'forgot-password', 'reset-password/*', 'two-factor-challenge')
          ? 'noindex, nofollow'
          : 'index, follow, max-image-preview:large');
  $robotsMeta = $seoNoindex
      ? $defaultRobots
      : $__env->yieldContent('robots', $defaultRobots);
  $canonicalUrl = html_entity_decode($__env->yieldContent('canonical', $defaultCanonical), ENT_QUOTES | ENT_HTML5, 'UTF-8');
  // Inline Blade sections have already been escaped. Decode before the final HTML escape.
  $pageTitle = html_entity_decode($__env->yieldContent('title'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
  $pageTitle = trim($pageTitle) ?: 'Retrotech Digital | Software Development & Digital Marketing';
  $pageDescription = html_entity_decode($__env->yieldContent('description'), ENT_QUOTES | ENT_HTML5, 'UTF-8');
  $pageDescription = trim($pageDescription) ?: "Learn more about {$pageTitle} from Retrotech Digital.";
  $organization = config('seo.organization');
  $seoGraph = [
    '@context' => 'https://schema.org',
    '@graph' => [
      [
        '@type' => 'Organization',
        '@id' => $seoBaseUrl . '/#organization',
        'name' => 'Retrotech Digital',
        'legalName' => $organization['legal_name'] ?? null,
        'url' => $seoBaseUrl . '/',
        'logo' => [
          '@type' => 'ImageObject',
          'url' => $seoBaseUrl . '/assets/images/logo.png',
          'width' => 3769,
          'height' => 1013,
        ],
        'image' => $seoBaseUrl . '/assets/images/logo.png',
        'email' => $organization['email'] ?? null,
        'telephone' => $organization['telephone'] ?? null,
        'address' => [
          '@type' => 'PostalAddress',
          'streetAddress' => $organization['street'] ?? null,
          'addressLocality' => $organization['locality'] ?? null,
          'addressRegion' => $organization['region'] ?? null,
          'postalCode' => $organization['postal_code'] ?? null,
          'addressCountry' => $organization['country'] ?? null,
        ],
        'contactPoint' => [
          '@type' => 'ContactPoint',
          'contactType' => 'customer service',
          'telephone' => $organization['telephone'] ?? null,
          'email' => $organization['email'] ?? null,
          'areaServed' => 'IN',
          'availableLanguage' => ['en'],
        ],
        'sameAs' => [
          'https://www.linkedin.com/company/retrotech-digital/',
          'https://www.facebook.com/people/Retrotech-Digital/61592197780253/',
          'https://www.instagram.com/retrotech_digital/',
          'https://www.pinterest.com/retrotechdigital/',
          'https://www.youtube.com/@RetrotechBusinessSolutions',
        ],
      ],
      [
        '@type' => 'WebSite',
        '@id' => $seoBaseUrl . '/#website',
        'name' => 'Retrotech Digital',
        'url' => $seoBaseUrl . '/',
        'inLanguage' => 'en',
        'publisher' => ['@id' => $seoBaseUrl . '/#organization'],
      ],
    ],
  ];
@endphp

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="theme-color" content="#f5fbf6">
  {{-- Apply the saved preference before paint, without a blocking round trip. --}}
  <script>{!! file_get_contents(public_path('js/theme.js')) !!}</script>

  {{-- Primary SEO --}}
  <title>{{ $pageTitle }}</title>
  <meta name="description" content="{{ $pageDescription }}">
  <meta name="robots" content="{{ $robotsMeta }}">
  <link rel="canonical" href="{{ $canonicalUrl }}">
  @unless (str_contains(strtolower($robotsMeta), 'noindex'))
    <link rel="alternate" hreflang="en" href="{{ $canonicalUrl }}">
    <link rel="alternate" hreflang="x-default" href="{{ $canonicalUrl }}">
  @endunless

  @if (config('seo.google_site_verification'))
    <meta name="google-site-verification" content="{{ config('seo.google_site_verification') }}">
  @endif
  @if (config('seo.bing_site_verification'))
    <meta name="msvalidate.01" content="{{ config('seo.bing_site_verification') }}">
  @endif

  {{-- Open Graph / Facebook / LinkedIn / WhatsApp --}}
  <meta property="og:site_name" content="Retrotech Digital">
  <meta property="og:type" content="{{ html_entity_decode($__env->yieldContent('og_type', 'website'), ENT_QUOTES | ENT_HTML5, 'UTF-8') }}">
  <meta property="og:url" content="{{ $canonicalUrl }}">
  <meta property="og:title" content="{{ $pageTitle }}">
  <meta property="og:description" content="{{ $pageDescription }}">
  <meta property="og:image" content="{{ html_entity_decode($__env->yieldContent('og_image', asset('assets/images/logo.png')), ENT_QUOTES | ENT_HTML5, 'UTF-8') }}">
  <meta property="og:image:alt" content="{{ html_entity_decode($__env->yieldContent('og_image_alt', 'Retrotech Digital'), ENT_QUOTES | ENT_HTML5, 'UTF-8') }}">
  <meta property="og:locale" content="en_US">

  {{-- Twitter Card --}}
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:url" content="{{ $canonicalUrl }}">
  <meta name="twitter:title" content="{{ $pageTitle }}">
  <meta name="twitter:description" content="{{ $pageDescription }}">
  <meta name="twitter:image" content="{{ html_entity_decode($__env->yieldContent('og_image', asset('assets/images/logo.png')), ENT_QUOTES | ENT_HTML5, 'UTF-8') }}">
  <meta name="twitter:image:alt" content="{{ html_entity_decode($__env->yieldContent('og_image_alt', 'Retrotech Digital'), ENT_QUOTES | ENT_HTML5, 'UTF-8') }}">

  @unless (request()->routeIs('admin.*'))
    <script type="application/ld+json">@json($seoGraph)</script>
  @endunless

  {{-- Icons --}}
  <link rel="icon" type="image/x-icon" href="{{ asset('assets/images/icon.ico') }}">
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/images/responsive/mark-32.png') }}">
  <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/images/responsive/mark-180.png') }}">

  @unless (request()->routeIs('admin.*'))
    @php
      $homeLogoUrl = request()->routeIs('home') ? '#home' : route('home');
      $logoSources = collect([240, 480, 660])->map(fn ($width) =>
          asset("assets/images/responsive/logo-{$width}.webp")." {$width}w")->implode(', ');
    @endphp
    <link rel="preload" as="image" imagesrcset="{{ $logoSources }}" imagesizes="160px" fetchpriority="high">
  @endunless

  {{-- Fonts & CDN Hints --}}
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
  @php
    $inter = 'https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap';
    $icons = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css';
    $iconIntegrity = 'sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA==';
    // Keep shared libraries available for editors and pages that accept custom HTML.
    $staticPage = request()->routeIs('home', 'about', 'careers', 'contact.page', 'faqs', 'blog',
        'privacy-policy', 'terms', 'services.index', 'industries.index');
  @endphp
  <link rel="stylesheet" href="{{ $inter }}" media="print" onload="this.media='all'">
  <link rel="stylesheet" href="{{ $icons }}" integrity="{{ $iconIntegrity }}" crossorigin="anonymous"
        referrerpolicy="no-referrer" media="print" onload="this.media='all'">
  <noscript>
    <link rel="stylesheet" href="{{ $inter }}">
    <link rel="stylesheet" href="{{ $icons }}" integrity="{{ $iconIntegrity }}" crossorigin="anonymous">
  </noscript>

  @if($staticPage && !is_file(public_path('hot')) && is_file(public_path('build/site/marketing.css')))
    <link rel="stylesheet" href="{{ asset('build/site/marketing.css') }}?v={{ filemtime(public_path('build/site/marketing.css')) }}">
  @else
    @vite($staticPage ? ['resources/css/app.css'] : ['resources/css/app.css', 'resources/js/app.js'])
  @endif

  <link rel="stylesheet" href="{{ \App\Support\SiteAsset::url('css/style.css') }}">
  @include('partials.smooth-scroll')

  {{-- page-specific extras (JSON-LD, preloads, per-page <style>) --}}
  @stack('head')
  @stack('styles')
  <link rel="stylesheet" href="{{ \App\Support\SiteAsset::url('css/theme.css') }}">
</head>

<body class="{{ request()->routeIs('home') ? 'home-page' : 'inner-page' }}">
  <div class="scroll-progress-bar" id="scrollProgressBar" aria-hidden="true"></div>

  @if (request()->routeIs('home'))
    @include('partials.hero-video')
  @endif
  @unless (request()->routeIs('admin.*'))
    @include('partials.header')
    @include('partials.mobile-drawer')
  @endunless

  @yield('content')

  @unless (request()->routeIs('admin.*'))
    @include('partials.contact-section')
    @include('partials.footer')
    @include('partials.whatsapp-widget')
  @endunless

  @unless (request()->routeIs('admin.*'))
    <script defer src="{{ \App\Support\SiteAsset::url('js/main.js') }}"></script>
    @unless($staticPage)
      <script defer src="{{ asset('js/content-studio.js') }}?v={{ filemtime(public_path('js/content-studio.js')) }}"></script>
    @endunless
  @endunless

  @unless($staticPage)
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  @endunless
  <script>
    window.addEventListener('message', function(e) {
      if (e.data && e.data.type === 'resize-custom-frame' && typeof e.data.height === 'number') {
        var targetHeight = Math.ceil(e.data.height);
        document.querySelectorAll('.custom-section-frame').forEach(function(frame) {
          if (frame.contentWindow === e.source) {
            var currentHeight = frame.offsetHeight;
            if (Math.abs(currentHeight - targetHeight) >= 2) {
              frame.style.height = targetHeight + 'px';
            }
          }
        });
      }
    });
  </script>
  @unless (request()->routeIs('admin.*'))
    @if (config('seo.google_analytics_id'))
      <script async src="https://www.googletagmanager.com/gtag/js?id={{ config('seo.google_analytics_id') }}"></script>
      <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '{{ config('seo.google_analytics_id') }}');
      </script>
    @endif
  @endunless
  @stack('scripts')
</body>

</html>
