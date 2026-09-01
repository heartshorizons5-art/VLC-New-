(() => {
  'use strict';

  const story = document.querySelector('.curriculum-story');
  const sticky = story?.querySelector('.curriculum-sticky');
  const cards = story?.querySelector('.curriculum-scroll-cards');
  if (!story || !sticky || !cards) return;

  const DESKTOP = 981;
  let ticking = false;

  const clearState = () => {
    sticky.classList.remove('vlc-sticky-fixed', 'vlc-sticky-ended');
    sticky.style.removeProperty('--vlc-sticky-left');
    sticky.style.removeProperty('--vlc-sticky-width');
    sticky.style.removeProperty('--vlc-sticky-top');
  };

  const headerOffset = () => {
    const header = document.querySelector('.site-header');
    if (!header) return 116;
    const rect = header.getBoundingClientRect();
    // Header may include the top bar. Keep a small breathing gap below it.
    return Math.max(96, Math.round(Math.max(0, rect.bottom) + 16));
  };

  const update = () => {
    ticking = false;
    if (window.innerWidth < DESKTOP) {
      clearState();
      return;
    }

    /* Start from natural layout so measurements never inherit an old
       fixed/absolute position. */
    sticky.classList.remove('vlc-sticky-fixed', 'vlc-sticky-ended');

    const storyRect = story.getBoundingClientRect();
    const stickyRect = sticky.getBoundingClientRect();
    const top = headerOffset();
    const scrollY = window.scrollY || window.pageYOffset;
    const storyTop = storyRect.top + scrollY;
    const storyBottom = storyTop + story.offsetHeight;
    const stickyHeight = stickyRect.height;
    const startY = storyTop - top;
    const endY = storyBottom - stickyHeight - top;

    sticky.style.setProperty('--vlc-sticky-left', `${Math.round(stickyRect.left)}px`);
    sticky.style.setProperty('--vlc-sticky-width', `${Math.round(stickyRect.width)}px`);
    sticky.style.setProperty('--vlc-sticky-top', `${top}px`);

    if (scrollY < startY) {
      return;
    }

    if (scrollY >= endY) {
      sticky.classList.add('vlc-sticky-ended');
      return;
    }

    sticky.classList.add('vlc-sticky-fixed');
  };

  const requestUpdate = () => {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(update);
  };

  window.addEventListener('scroll', requestUpdate, { passive: true });
  window.addEventListener('resize', requestUpdate);
  window.addEventListener('load', requestUpdate);
  document.addEventListener('vlc:google-translate-ready', () => setTimeout(requestUpdate, 100));

  if ('ResizeObserver' in window) {
    const ro = new ResizeObserver(requestUpdate);
    ro.observe(story);
    ro.observe(sticky);
    ro.observe(cards);
  }

  requestUpdate();
})();
