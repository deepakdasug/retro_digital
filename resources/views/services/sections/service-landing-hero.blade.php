@php
    ['url' => $imageUrl, 'fallback' => $fallbackUrl] = \App\Support\ServiceImage::sources($service ?? null, $data['hero_image'] ?? null);
    $hasCustomImage = $imageUrl !== $fallbackUrl;
    $heading = ($data['heading'] ?? '') ?: ($service->title ?? '');
    $body = $data['body'] ?? '';
@endphp

<section class="service-landing-hero">
    <img class="service-landing-hero-image" src="{{ $imageUrl }}" alt="{{ ($data['hero_image_alt'] ?? '') ?: $heading }}" fetchpriority="high" decoding="async"
        @if($hasCustomImage) data-fallback="{{ $fallbackUrl }}" onerror="this.onerror=null;this.src=this.dataset.fallback" @endif>
    <div class="service-landing-hero-copy">
        <h1>{{ $heading }}</h1>
        @if($body !== '')
            <p>{{ $body }}</p>
        @endif
    </div>
</section>
