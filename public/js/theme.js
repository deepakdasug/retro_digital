/* Runs in <head> so the saved theme is applied before the first paint. */
(() => {
  'use strict';

  const storageKey = 'retrotech-theme';
  const root = document.documentElement;
  const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');
  const isTheme = (value) => value === 'light' || value === 'dark';
  let preference = null;

  try {
    const saved = localStorage.getItem(storageKey);
    if (isTheme(saved)) preference = saved;
  } catch {
    // Theme selection still works when browser storage is unavailable.
  }

  function updateControls() {
    document.querySelectorAll('[data-theme-choice]').forEach((button) => {
      button.setAttribute('aria-pressed', String(button.dataset.themeChoice === root.dataset.theme));
    });
  }

  function updateVideo() {
    const video = document.getElementById('heroVideo');
    if (!video) return;
    const source = video.dataset[root.dataset.theme + 'Src'];
    if (!source || video.getAttribute('src') === source) return;
    const poster = video.dataset[root.dataset.theme + 'Poster'];
    if (poster) video.poster = poster;
    video.src = source;
    video.play()?.catch(() => {});
  }

  function applyTheme() {
    let inheritedTheme;
    try {
      if (window.parent !== window) inheritedTheme = window.parent.document.documentElement.dataset.theme;
    } catch {}
    const theme = (isTheme(inheritedTheme) && inheritedTheme) || preference || (systemTheme.matches ? 'dark' : 'light');
    root.dataset.theme = theme;
    root.style.colorScheme = theme;
    document.querySelector('meta[name="theme-color"]')?.setAttribute('content', theme === 'dark' ? '#0b1511' : '#f5fbf6');
    updateControls();
    updateVideo();
    window.dispatchEvent(new CustomEvent('retrotech:theme-change', { detail: { theme } }));
  }

  applyTheme();
  try {
    if (window.parent !== window) window.parent.addEventListener('retrotech:theme-change', applyTheme);
  } catch {}
  document.addEventListener('DOMContentLoaded', () => {
    updateControls();
    updateVideo();
  }, { once: true });

  document.addEventListener('click', (event) => {
    const button = event.target.closest?.('[data-theme-choice]');
    if (!button || !isTheme(button.dataset.themeChoice)) return;
    preference = button.dataset.themeChoice;
    try {
      localStorage.setItem(storageKey, preference);
    } catch {
      // Keep the in-memory choice for this page.
    }
    applyTheme();
  });

  systemTheme.addEventListener('change', () => {
    if (!preference) applyTheme();
  });

  window.addEventListener('storage', (event) => {
    if (event.key !== storageKey && event.key !== null) return;
    preference = isTheme(event.newValue) ? event.newValue : null;
    applyTheme();
  });

  // Restore the current preference when returning through the back/forward cache.
  window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    try {
      const saved = localStorage.getItem(storageKey);
      preference = isTheme(saved) ? saved : null;
    } catch {}
    applyTheme();
  });
})();
