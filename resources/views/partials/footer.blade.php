<footer class="site-footer" id="siteFooter">
  <div class="footer-main">
    <div class="footer-inner">
      <div class="footer-grid">

        <div class="footer-brand">
          <a class="footer-logo" href="{{ route('home') }}" aria-label="Retrotech home">
            <img src="{{ asset('assets/images/logo.png') }}"
                 srcset="{{ $logoSources }}"
                 sizes="210px" alt="Retrotech Business Solutions Pvt Ltd" width="3769" height="1013" loading="lazy" decoding="async">
          </a>
          <p class="footer-description">Empowering businesses with cutting-edge digital marketing solutions and proven
            SEO strategies.</p>
          <ul class="footer-contact-list">
            <li>
              <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
              <span>O-126, O-145, O-146 The Shopping Mall, Arjun Marg, DLF Phase 1, Gurugram, Haryana, India,
                122002</span>
            </li>
            <li class="footer-contact-inline">
              <a href="tel:+919910836538" class="footer-contact-item">
                <i class="fa-solid fa-phone" aria-hidden="true"></i>
                <span>+91 99108 36538</span>
              </a>
              <a href="mailto:{{ config('seo.organization.email', 'info@retrotechdigital.com') }}" class="footer-contact-item">
                <i class="fa-solid fa-envelope" aria-hidden="true"></i>
                <span>{{ config('seo.organization.email', 'info@retrotechdigital.com') }}</span>
              </a>
            </li>
          </ul>
        </div>

        <div class="footer-nav-grid">
          <section class="footer-column" aria-labelledby="footer-who-we-are-heading">
          <h2 class="footer-heading" id="footer-who-we-are-heading">Who We Are</h2>
          <ul class="footer-nav">
            <li><a href="{{ route('home') }}">Home</a></li>
            <li><a href="{{ route('services.index') }}">Services</a></li>
            <li><a href="{{ route('industries.index') }}">Industries</a></li>
            <li><a href="{{ route('faqs') }}">FAQs</a></li>
            <li><a href="{{ route('blog') }}">Blog</a></li>
            <li><a href="{{ route('about') }}">About Us</a></li>
            <li><a href="{{ route('careers') }}">Careers</a></li>
            <li><a href="{{ route('contact.page') }}#contact">Contact Us</a></li>
          </ul>
        </section>

        <section class="footer-column" aria-labelledby="footer-our-services-heading">
          <h2 class="footer-heading" id="footer-our-services-heading">Our Services</h2>
          <ul class="footer-nav">
            <li><a href="{{ route('services.index') }}#studio-marketing">Digital Marketing</a></li>
            <li><a href="{{ route('services.seo') }}">Search Engine Optimization</a></li>
            <li><a href="{{ route('webpages.show', ['section' => 'services', 'slug' => 'social-media-marketing']) }}">Social Media Marketing</a></li>
            <li><a href="{{ route('webpages.show', ['section' => 'services', 'slug' => 'paid-marketing']) }}">Paid Marketing</a></li>
            <li><a href="{{ route('webpages.show', ['section' => 'services', 'slug' => 'email-marketing']) }}">Email Marketing</a></li>
            <li><a href="{{ route('webpages.show', ['section' => 'services', 'slug' => 'video-marketing']) }}">Video Marketing</a></li>
            <li><a href="{{ route('webpages.show', ['section' => 'services', 'slug' => 'content-marketing']) }}">Content Marketing</a></li>
            <li><a href="{{ route('webpages.show', ['section' => 'services', 'slug' => 'orm-services']) }}">ORM Services</a></li>
          </ul>
        </section>

        <section class="footer-column" aria-labelledby="footer-technology-solutions-heading">
          <h2 class="footer-heading" id="footer-technology-solutions-heading">Technology Solutions</h2>
          <ul class="footer-nav">
            <li><a href="{{ route('webpages.show', ['section' => 'services', 'slug' => 'web-development']) }}">Web Development</a></li>
            <li><a href="{{ route('webpages.show', ['section' => 'services', 'slug' => 'mobile-app-development']) }}">App Development</a>
            </li>
            <li><a href="{{ route('webpages.show', ['section' => 'services', 'slug' => 'custom-application']) }}">Custom Application</a>
            </li>
            <li><a href="{{ route('webpages.show', ['section' => 'services', 'slug' => 'salesforce-erpnext-services']) }}">Salesforce Solutions</a>
            </li>
            <li><a href="{{ route('webpages.show', ['section' => 'services', 'slug' => 'whatsapp-integration']) }}">Whatsapp
                Integration</a></li>
            <li><a href="{{ route('webpages.show', ['section' => 'services', 'slug' => 'salesforce-erpnext-services']) }}">CRM Development</a></li>
          </ul>
        </section>

        <section class="footer-column" aria-labelledby="footer-our-industries-heading">
          <h2 class="footer-heading" id="footer-our-industries-heading">Our Industries</h2>
          <ul class="footer-nav">
            <li><a href="{{ route('industries.show', ['slug' => 'ecommerce-multivendor']) }}">Ecommerce &amp; Multivendor</a></li>
            <li><a href="{{ route('industries.show', ['slug' => 'real-estate-and-construction']) }}">Real Estate &amp;
                Construction</a></li>
            <li><a href="{{ route('industries.show', ['slug' => 'manufacturing']) }}">Manufacturing</a></li>
            <li><a href="{{ route('industries.show', ['slug' => 'personal-beauty-care']) }}">Personal Beauty Care</a></li>
            <li><a href="{{ route('industries.show', ['slug' => 'medical-and-healthcare']) }}">Medical &amp; Healthcare</a></li>
            <li><a href="{{ route('industries.show', ['slug' => 'oil-and-gas']) }}">Oil &amp; Gas</a></li>
            <li><a href="{{ route('industries.show', ['slug' => 'finance-and-insurance']) }}">Finance &amp; Insurance</a></li>
          </ul>

          <div class="footer-socials" aria-label="Social media">
            <a href="https://www.pinterest.com/retrotechdigital/" class="footer-social-icon is-pinterest" aria-label="Pinterest"><i
                class="fa-brands fa-pinterest-p" aria-hidden="true"></i></a>
            <a href="https://www.facebook.com/people/Retrotech-Digital/61592197780253/" class="footer-social-icon is-facebook" aria-label="Facebook"><i class="fa-brands fa-facebook-f"
                aria-hidden="true"></i></a>
            <a href="https://www.linkedin.com/company/retrotech-digital/" class="footer-social-icon is-linkedin" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in"
                aria-hidden="true"></i></a>
            <a href="https://www.instagram.com/retrotech_digital/" class="footer-social-icon is-instagram" aria-label="Instagram"><i class="fa-brands fa-instagram"
                aria-hidden="true"></i></a>
            <a href="https://www.youtube.com/@RetrotechBusinessSolutions" class="footer-social-icon is-youtube" aria-label="YouTube"><i class="fa-brands fa-youtube"
                aria-hidden="true"></i></a>
          </div>
        </section>
        </div>

      </div>
    </div>
  </div>

  <div class="footer-bottom">
    <div class="footer-inner footer-bottom-inner">
      <p>&copy; {{ date('Y') }} {{ config('seo.organization.legal_name', 'Retrotech Business Solutions Pvt Ltd') }} | All Rights Reserved</p>
      <nav class="footer-legal-links" aria-label="Legal">
        <a href="{{ route('privacy-policy') }}">Privacy Policy</a>
        <a href="{{ route('terms') }}">Terms &amp; Conditions</a>
      </nav>
    </div>
  </div>
</footer>
