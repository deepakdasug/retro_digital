(function () {
  const root = document.querySelector('.ind-page');
  if (!root) return;

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* 1. Scroll-triggered reveals */
  const revealEls = Array.from(root.querySelectorAll('[data-ind-reveal]'));
  if (reducedMotion || !('IntersectionObserver' in window)) {
    revealEls.forEach((el) => el.classList.add('is-visible'));
  } else {
    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.1, rootMargin: '0px 0px -36px 0px' }
    );
    revealEls.forEach((el) => observer.observe(el));
  }

  /* 2. Subtle inner hero media parallax (moves image inside masked stage frame) */
  const heroStage = root.querySelector('[data-ind-parallax]');
  const heroMediaImg = heroStage?.querySelector('.ind-u-hero-media img');
  if (heroMediaImg && !reducedMotion && window.innerWidth > 1024) {
    let ticking = false;
    window.addEventListener(
      'scroll',
      () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => {
          const y = Math.min(260, window.scrollY || window.pageYOffset || 0);
          heroMediaImg.style.transform = `scale(1.06) translate3d(0, ${Math.round(y * 0.06)}px, 0)`;
          ticking = false;
        });
      },
      { passive: true }
    );
  }

  /* 3. Interactive Split Capabilities Drawer & Spotlight */
  const spotlight = root.querySelector('[data-ind-cap-spotlight]');
  const spotBgNum = spotlight?.querySelector('[data-ind-cap-num]');
  const spotBadge = spotlight?.querySelector('[data-ind-cap-badge]');
  const spotIcon = spotlight?.querySelector('[data-ind-cap-icon] i');
  const spotTitle = spotlight?.querySelector('[data-ind-cap-title]');
  const spotDesc = spotlight?.querySelector('[data-ind-cap-desc]');
  const capItems = Array.from(root.querySelectorAll('[data-ind-cap-item]'));
  let capSwitchTimer = null;

  function selectCapability(item) {
    capItems.forEach((el) => {
      const active = el === item;
      el.classList.toggle('is-active', active);
      el.setAttribute('aria-expanded', String(active));
    });

    if (!spotlight || !item) return;
    if (capSwitchTimer) clearTimeout(capSwitchTimer);
    spotlight.classList.add('is-switching');
    capSwitchTimer = setTimeout(() => {
      if (spotBgNum) spotBgNum.textContent = item.dataset.num || '01';
      if (spotBadge) spotBadge.textContent = item.dataset.num || '01';
      if (spotIcon) spotIcon.className = item.dataset.icon || 'fa-solid fa-cubes';
      if (spotTitle) spotTitle.textContent = item.dataset.title || '';
      if (spotDesc) spotDesc.textContent = item.dataset.desc || '';
      spotlight.classList.remove('is-switching');
      capSwitchTimer = null;
    }, 85);
  }

  capItems.forEach((item) => {
    item.addEventListener('mouseenter', () => {
      if (window.innerWidth > 1024) selectCapability(item);
    });
    item.addEventListener('click', () => selectCapability(item));
  });

  /* 4. Interactive Architecture Tabs */
  const archTabs = Array.from(root.querySelectorAll('[data-ind-arch-tab]'));
  const archDetails = Array.from(root.querySelectorAll('[data-ind-arch-detail]'));

  function selectArchTab(key) {
    archTabs.forEach((tab) => {
      const active = tab.dataset.indArchTab === key;
      tab.classList.toggle('is-active', active);
      tab.setAttribute('aria-selected', String(active));
    });
    archDetails.forEach((detail) => {
      detail.classList.toggle('is-active', detail.dataset.indArchDetail === key);
    });
  }

  archTabs.forEach((tab) => tab.addEventListener('click', () => selectArchTab(tab.dataset.indArchTab)));
})();
