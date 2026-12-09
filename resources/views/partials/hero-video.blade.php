<div class="video-content-container" id="videoContainer">
  <video id="heroVideo" autoplay muted loop playsinline preload="auto" src="{{ asset('assets/videos/retro_light.mp4') }}" data-light-src="{{ asset('assets/videos/retro_light.mp4') }}" data-dark-src="{{ asset('assets/videos/retro_dark.mp4') }}">
    <source src="{{ asset('assets/videos/retro_light.mp4') }}" type="video/mp4">
    Your browser does not support HTML5 video.
  </video>
  <div class="video-dark-overlay" id="videoDarkOverlay" aria-hidden="true"></div>
</div>
