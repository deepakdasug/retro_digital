<div class="video-content-container" id="videoContainer">
  {{-- Choose one source before the preload scanner can request the wrong theme. --}}
  <video id="heroVideo" autoplay muted loop playsinline preload="auto" width="1280" height="720"
         data-light-src="{{ asset('assets/videos/retro_light.mp4') }}"
         data-dark-src="{{ asset('assets/videos/retro_dark.mp4') }}"
         data-light-poster="{{ asset('assets/images/responsive/retro-light.webp') }}"
         data-dark-poster="{{ asset('assets/images/responsive/retro-dark.webp') }}">
  </video>
  <script>
    (() => {
      const video = document.getElementById('heroVideo');
      const theme = document.documentElement.dataset.theme || 'light';
      video.poster = video.dataset[theme + 'Poster'];
      video.src = video.dataset[theme + 'Src'];
    })();
  </script>
  <noscript>
    <style>#heroVideo { display: none; }</style>
    <video autoplay muted loop playsinline style="width:100%;height:100%;object-fit:cover;filter:brightness(.6)"
           src="{{ asset('assets/videos/retro_light.mp4') }}"></video>
  </noscript>
  <div class="video-dark-overlay" id="videoDarkOverlay" aria-hidden="true"></div>
</div>
