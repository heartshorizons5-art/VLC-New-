(() => {
  'use strict';

  const frames = [...document.querySelectorAll('[data-home-video]')];
  if (!frames.length) return;

  let apiPromise = null;
  const loadYouTubeApi = () => {
    if (window.YT && typeof window.YT.Player === 'function') return Promise.resolve(window.YT);
    if (apiPromise) return apiPromise;

    apiPromise = new Promise((resolve, reject) => {
      const started = Date.now();
      let script = document.querySelector('script[data-vlc-youtube-api]');
      if (!script) {
        script = document.createElement('script');
        script.src = 'https://www.youtube.com/iframe_api';
        script.async = true;
        script.dataset.vlcYoutubeApi = '1';
        document.head.appendChild(script);
      }
      script.addEventListener('error', () => reject(new Error('YouTube player could not be loaded.')), { once: true });

      const wait = () => {
        if (window.YT && typeof window.YT.Player === 'function') return resolve(window.YT);
        if (Date.now() - started > 10000) return reject(new Error('YouTube player timed out.'));
        window.setTimeout(wait, 100);
      };
      wait();
    });
    return apiPromise;
  };

  frames.forEach(frame => {
    const playerHost = frame.querySelector('[data-home-video-player]');
    const playButton = frame.querySelector('[data-home-video-play]');
    const poster = frame.querySelector('.home-feature-video-poster');
    const status = frame.querySelector('[data-home-video-status]');
    const videoId = frame.dataset.videoId || '';
    let player = null;
    let playTimer = 0;

    if (poster) {
      poster.addEventListener('error', () => {
        const backup = poster.dataset.youtubePoster || '';
        if (backup && poster.src !== backup) poster.src = backup;
      });
    }

    const showFallback = (message = 'Video unavailable — image shown instead') => {
      window.clearTimeout(playTimer);
      frame.classList.remove('is-loading', 'is-playing');
      frame.classList.add('is-fallback');
      if (status) status.textContent = message;
      if (playButton) {
        playButton.disabled = false;
        const label = playButton.querySelector('strong');
        if (label) label.textContent = 'Retry video';
      }
    };

    const markPlaying = () => {
      window.clearTimeout(playTimer);
      frame.classList.remove('is-loading', 'is-fallback');
      frame.classList.add('is-playing');
      if (status) status.textContent = '';
    };

    const start = async () => {
      if (!videoId || !playerHost) return showFallback('Video link is unavailable — image shown instead');
      frame.classList.remove('is-fallback');
      frame.classList.add('is-loading');
      if (playButton) playButton.disabled = true;

      try {
        const YT = await loadYouTubeApi();
        if (player && typeof player.playVideo === 'function') {
          player.playVideo();
        } else {
          player = new YT.Player(playerHost, {
            videoId,
            playerVars: {
              rel: 0,
              playsinline: 1,
              modestbranding: 1,
              origin: window.location.origin
            },
            events: {
              onReady: event => {
                try { event.target.playVideo(); } catch (_) {}
                playTimer = window.setTimeout(() => {
                  if (!frame.classList.contains('is-playing')) showFallback();
                }, 8000);
              },
              onStateChange: event => {
                if (event.data === YT.PlayerState.PLAYING) markPlaying();
              },
              onError: () => showFallback()
            }
          });
        }
      } catch (_) {
        showFallback();
      }
    };

    playButton?.addEventListener('click', start);
  });
})();
