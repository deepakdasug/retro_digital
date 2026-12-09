@extends('layouts.app')

@section('title', 'Contact Us | Retrotech Digital - Free Project Consultation')
@section('description', 'Get in touch with Retrotech Digital. Speak with our software architects to discuss custom web, app development, cloud infrastructure, and project scopes.')
@section('canonical', route('contact.page'))

@push('head')
<script type="application/ld+json">
{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'ContactPage',
    'name' => 'Contact Retrotech Digital',
    'url' => route('contact.page'),
    'description' => 'Contact Retrotech Digital to discuss custom software, web and mobile development, SaaS architecture, SEO, and digital marketing projects.',
    'mainEntity' => [
        '@type' => 'Organization',
        '@id' => rtrim((string) (config('seo.canonical_url') ?: config('app.url')), '/') . '/#organization',
        'name' => config('seo.organization.name', 'Retrotech Digital'),
        'url' => url('/'),
        'email' => config('seo.organization.email'),
        'telephone' => config('seo.organization.telephone'),
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
</script>
@include('partials.breadcrumb-schema', [
    'items' => [
        ['name' => 'Home', 'url' => route('home')],
        ['name' => 'Contact Us', 'url' => route('contact.page')],
    ],
])
@endpush

@push('styles')
<style>
  .contact-intro { max-width: 920px; margin: 0 auto; padding: 5.5rem 1.5rem 1rem; text-align: center; }
  .contact-intro-eyebrow { display: inline-block; font-size: .8rem; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: #2f7a4d; background: #eaf6ee; border: 1px solid #cfe9d8; border-radius: 999px; padding: .4rem .9rem; }
  .contact-intro h1, .contact-intro h2 { font-size: clamp(1.7rem, 3.4vw, 2.5rem); margin: 1rem 0 .75rem; color: #143021; }
  .contact-intro p { max-width: 680px; margin: 0 auto; color: #4a6152; line-height: 1.7; }
  .contact-intro-steps { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 1rem; margin: 2.25rem 0 0; padding: 0; list-style: none; text-align: left; }
  .contact-intro-steps li { background: #fff; border: 1px solid #e2efe5; border-radius: 14px; padding: 1.1rem 1.2rem; }
  .contact-intro-steps strong { display: block; margin-bottom: .3rem; color: #1c3b28; }
  .contact-intro-steps span { color: #5c7263; font-size: .92rem; line-height: 1.55; }
</style>
@endpush

@section('content')
<main class="contact-page-intro">
  <section class="contact-intro" aria-labelledby="contact-intro-title">
    <span class="contact-intro-eyebrow">Contact Retrotech Digital</span>
    <h1 id="contact-intro-title">Tell us about your project and get a free consultation</h1>
    <p>
      Share a few details about your goals and our software architects will get back to you with a
      practical next step. We help teams with custom web development, mobile apps, SaaS platforms,
      API integrations, SEO, and digital marketing.
    </p>
    <ul class="contact-intro-steps">
      <li>
        <strong>1. Share your requirement</strong>
        <span>Use the form or email us with your scope, timeline, and current stack.</span>
      </li>
      <li>
        <strong>2. Free discovery call</strong>
        <span>A 30-minute consultation to clarify goals, risks, and the right approach.</span>
      </li>
      <li>
        <strong>3. Clear proposal</strong>
        <span>You receive a transparent scope, milestone plan, and delivery timeline.</span>
      </li>
    </ul>
  </section>
</main>
@endsection
