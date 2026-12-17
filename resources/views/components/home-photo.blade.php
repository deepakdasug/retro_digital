@props(['photo', 'fallback', 'alt', 'sizes' => '(max-width: 600px) 90vw, (max-width: 1050px) 45vw, 420px'])
@php
    $photoValue = trim((string) $photo);
    $directImage = str_starts_with(strtolower($photoValue), 'assets/')
        || str_starts_with($photoValue, '/')
        || preg_match('#^https?://#i', $photoValue) === 1;
    $url = $directImage
        ? asset(ltrim($photoValue, '/'))
        : 'https://images.unsplash.com/photo-' . $photoValue . '?auto=format&fit=crop&q=78&w=';
@endphp
<img src="{{ $directImage ? $url : $url . '800' }}"
     @if(!$directImage)srcset="{{ $url }}480 480w, {{ $url }}800 800w, {{ $url }}1280 1280w"@endif
     @if(!$directImage)sizes="{{ $sizes }}"@endif alt="{{ $alt }}" loading="lazy" decoding="async"
     data-fallback="{{ asset('assets/images/' . $fallback) }}"
     onerror="this.onerror = null; this.removeAttribute('srcset'); this.src = this.dataset.fallback"
     {{ $attributes }}>
