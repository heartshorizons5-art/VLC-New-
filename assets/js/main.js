(() => {
  const body = document.body;
  // One-time accessibility migration: clear only stale Reduce Motion saved by older builds.
  localStorage.removeItem('vlc-reduce-motion');
  if (!sessionStorage.getItem('vlc-a11y-v5-migrated')) {
    sessionStorage.removeItem('vlc-reduce-motion');
    sessionStorage.setItem('vlc-a11y-v5-migrated', '1');
  }
  const header = document.querySelector('.site-header');
  const menuToggle = document.querySelector('.menu-toggle');
  const nav = document.querySelector('.nav-links');

  const syncHeader = () => header?.classList.toggle('scrolled', window.scrollY > 24);
  window.addEventListener('scroll', syncHeader, { passive: true });
  syncHeader();

  /* Mobile navigation + mega menu */
  if (menuToggle && nav) {
    menuToggle.addEventListener('click', () => {
      body.classList.toggle('menu-open');
      const open = body.classList.contains('menu-open');
      menuToggle.setAttribute('aria-expanded', String(open));
      menuToggle.textContent = open ? '×' : '☰';
    });

    document.querySelectorAll('.mega-parent > a').forEach(link => {
      link.addEventListener('click', event => {
        if (window.innerWidth <= 980) {
          const parent = link.closest('.mega-parent');
          if (!parent.classList.contains('open')) {
            event.preventDefault();
            parent.classList.add('open');
          }
        }
      });
    });

    document.querySelectorAll('.mega-menu a, .nav-links > li:not(.mega-parent) > a').forEach(link => {
      link.addEventListener('click', () => {
        if (window.innerWidth <= 980) {
          body.classList.remove('menu-open');
          menuToggle.setAttribute('aria-expanded', 'false');
          menuToggle.textContent = '☰';
        }
      });
    });
  }

    // Close mobile menu reliably
    const closeMenu = () => {
      body.classList.remove('menu-open');
      menuToggle?.setAttribute('aria-expanded', 'false');
      if (menuToggle) menuToggle.textContent = '☰';
    };
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') closeMenu();
    });
    document.addEventListener('click', (event) => {
      if (!body.classList.contains('menu-open')) return;
      if (!nav.contains(event.target) && !menuToggle.contains(event.target)) {
        closeMenu();
      }
    });

  /* Hero slider */
  const slides = [...document.querySelectorAll('.slide')];
  const dots = [...document.querySelectorAll('.slide-dot')];
  const slidePrev = document.querySelector('[data-slide-prev]');
  const slideNext = document.querySelector('[data-slide-next]');
  const slideCurrent = document.querySelector('.slider-current');
  const slideProgress = document.querySelector('.slider-line i');
  let activeSlide = 0;
  let sliderTimer = null;

  const showSlide = index => {
    if (!slides.length) return;
    activeSlide = (index + slides.length) % slides.length;
    slides.forEach((slide, i) => slide.classList.toggle('active', i === activeSlide));
    dots.forEach((dot, i) => dot.classList.toggle('active', i === activeSlide));
    if (slideCurrent) slideCurrent.textContent = String(activeSlide + 1).padStart(2, '0');
    if (slideProgress) slideProgress.style.width = `${((activeSlide + 1) / slides.length) * 100}%`;
  };

  const startSlider = () => {
    clearInterval(sliderTimer);
    if (slides.length > 1 && !body.classList.contains('reduce-motion')) {
      sliderTimer = setInterval(() => showSlide(activeSlide + 1), 6500);
    }
  };

  dots.forEach((dot, i) => dot.addEventListener('click', () => { showSlide(i); startSlider(); }));
  slidePrev?.addEventListener('click', () => { showSlide(activeSlide - 1); startSlider(); });
  slideNext?.addEventListener('click', () => { showSlide(activeSlide + 1); startSlider(); });
  showSlide(0);
  startSlider();

  /* Persistent homepage hero video (independent from text slides) */
  const heroVideos = [...document.querySelectorAll('.hero-video-background video, .hero-video-side-media video')];
  const reducedMotionQuery = window.matchMedia?.('(prefers-reduced-motion: reduce)');
  const syncHeroVideoMotion = () => {
    const pauseVideo = body.classList.contains('reduce-motion') || !!reducedMotionQuery?.matches;
    heroVideos.forEach(video => {
      if (pauseVideo) {
        video.pause();
      } else {
        const playAttempt = video.play();
        if (playAttempt?.catch) playAttempt.catch(() => {});
      }
    });
  };
  reducedMotionQuery?.addEventListener?.('change', syncHeroVideoMotion);

  /* Section reveal animation */
  const revealSelectors = [
    '.mission-layout > *', '.why-card', '.student-feature', '.student-mini',
    '.support-panel > *', '.process-step', '.booklet-viewer > *', '.testimonial',
    '.quote-panel > *', '.page-hero > .container > *', '.split > *', '.value-block',
    '.curriculum-scroll-card', '.contact-grid > *'
  ];
  const revealEls = [...document.querySelectorAll(revealSelectors.join(','))];
  revealEls.forEach((el, i) => {
    el.classList.add('reveal', `reveal-delay-${i % 4}`);
  });
  if ('IntersectionObserver' in window) {
    const revealObserver = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('revealed');
          revealObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
    revealEls.forEach(el => revealObserver.observe(el));
  } else {
    revealEls.forEach(el => el.classList.add('revealed'));
  }

  /* Curriculum sticky visual swaps as cards scroll */
  const curriculumCards = [...document.querySelectorAll('.curriculum-scroll-card')];
  const curriculumVisual = document.getElementById('curriculumVisual');
  const curriculumVisualTitle = document.getElementById('curriculumVisualTitle');
  const curriculumVisualCode = document.getElementById('curriculumVisualCode');
  const visualShell = curriculumVisual?.closest('.curriculum-visual-shell');

  const activateCourse = card => {
    if (!card || !curriculumVisual) return;
    curriculumCards.forEach(item => item.classList.toggle('is-active', item === card));
    const nextSrc = card.dataset.courseImage;
    const nextTitle = card.dataset.courseTitle || '';
    const nextCode = card.dataset.courseCode || '';
    if (curriculumVisual.src !== nextSrc) {
      visualShell?.classList.add('is-switching');
      const preload = new Image();
      preload.onload = () => {
        curriculumVisual.src = nextSrc;
        curriculumVisual.alt = `${nextTitle} online learning`;
        if (curriculumVisualTitle) curriculumVisualTitle.textContent = nextTitle;
        if (curriculumVisualCode) curriculumVisualCode.textContent = nextCode;
        requestAnimationFrame(() => visualShell?.classList.remove('is-switching'));
      };
      preload.onerror = () => visualShell?.classList.remove('is-switching');
      preload.src = nextSrc;
    } else {
      if (curriculumVisualTitle) curriculumVisualTitle.textContent = nextTitle;
      if (curriculumVisualCode) curriculumVisualCode.textContent = nextCode;
    }
  };

  if (curriculumCards.length && 'IntersectionObserver' in window) {
    const courseObserver = new IntersectionObserver(entries => {
      const visible = entries
        .filter(entry => entry.isIntersecting)
        .sort((a, b) => b.intersectionRatio - a.intersectionRatio)[0];
      if (visible) activateCourse(visible.target);
    }, { threshold: [0.25, 0.45, 0.65], rootMargin: '-20% 0px -30% 0px' });
    curriculumCards.forEach(card => courseObserver.observe(card));
  }

  /* Testimonials */
  const testimonialTrack = document.querySelector('.testimonial-track');
  const testPrev = document.querySelector('[data-test-prev]');
  const testNext = document.querySelector('[data-test-next]');
  let testIndex = 0;
  const updateTestimonials = () => {
    if (!testimonialTrack) return;
    const cards = testimonialTrack.querySelectorAll('.testimonial');
    if (!cards.length) return;
    const cardWidth = cards[0].getBoundingClientRect().width + 20;
    const visible = window.innerWidth <= 700 ? 1 : window.innerWidth <= 980 ? 2 : 3;
    testIndex = Math.max(0, Math.min(testIndex, Math.max(0, cards.length - visible)));
    testimonialTrack.style.transform = `translateX(-${testIndex * cardWidth}px)`;
  };
  testPrev?.addEventListener('click', () => { testIndex -= 1; updateTestimonials(); });
  testNext?.addEventListener('click', () => { testIndex += 1; updateTestimonials(); });
  window.addEventListener('resize', updateTestimonials);
  updateTestimonials();

  /* Promo modal */
  const modal = document.getElementById('promoModal');
  const closeModal = () => {
    modal?.classList.remove('open');
    modal?.setAttribute('aria-hidden', 'true');
  };
  document.querySelectorAll('[data-open-promo]').forEach(btn => btn.addEventListener('click', event => {
    event.preventDefault();
    modal?.classList.add('open');
    modal?.setAttribute('aria-hidden', 'false');
  }));
  modal?.querySelector('.modal-close')?.addEventListener('click', closeModal);
  modal?.addEventListener('click', event => { if (event.target === modal) closeModal(); });

  /* Beautiful multi-step contact form */
  const form = document.querySelector('[data-contact-form]');
  if (form) {
    const steps = [...form.querySelectorAll('.form-step')];
    const nextButtons = form.querySelectorAll('[data-form-next]');
    const prevButtons = form.querySelectorAll('[data-form-prev]');
    const currentEl = document.querySelector('[data-form-current]');
    const progressEl = document.querySelector('[data-form-progress]');
    const messageEl = form.querySelector('.form-message');
    let stepIndex = 0;

    const showFormStep = index => {
      stepIndex = Math.max(0, Math.min(index, steps.length - 1));
      steps.forEach((step, i) => step.classList.toggle('is-active', i === stepIndex));
      if (currentEl) currentEl.textContent = String(stepIndex + 1);
      if (progressEl) progressEl.style.width = `${((stepIndex + 1) / steps.length) * 100}%`;
      steps[stepIndex]?.querySelector('input, select, textarea')?.focus({ preventScroll: true });
    };

    const validateStep = step => {
      let valid = true;
      step.querySelectorAll('[required]').forEach(control => {
        const field = control.closest('.field');
        const controlValid = control.checkValidity();
        field?.classList.toggle('invalid', !controlValid);
        if (!controlValid) valid = false;
      });
      if (!valid) {
        step.querySelector(':invalid')?.focus();
      }
      return valid;
    };

    form.addEventListener('input', event => event.target.closest('.field')?.classList.remove('invalid'));
    form.addEventListener('change', event => event.target.closest('.field')?.classList.remove('invalid'));
    nextButtons.forEach(button => button.addEventListener('click', () => {
      if (validateStep(steps[stepIndex])) showFormStep(stepIndex + 1);
    }));
    prevButtons.forEach(button => button.addEventListener('click', () => showFormStep(stepIndex - 1)));

    form.addEventListener('submit', async event => {
      event.preventDefault();
      if (!validateStep(steps[stepIndex])) return;
      const submit = form.querySelector('[type="submit"]');
      const originalText = submit?.textContent || 'Submit Referral';
      if (submit) { submit.disabled = true; submit.textContent = 'Sending…'; }
      if (messageEl) { messageEl.classList.remove('show'); messageEl.textContent = ''; }
      try {
        const endpoint = form.getAttribute('action') || window.VLC_BACKEND?.contactEndpoint || 'api/contact.php';
        const response = await fetch(endpoint, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
        const data = await response.json().catch(() => ({ ok:false, message:'The server returned an invalid response.' }));
        if (!response.ok || !data.ok) throw new Error(data.message || 'Unable to send your enquiry.');
        if (messageEl) { messageEl.textContent = data.message || 'Thank you. Your enquiry has been received.'; messageEl.classList.add('show'); }
        form.reset(); showFormStep(0);
      } catch (error) {
        if (messageEl) { messageEl.textContent = error.message || 'Unable to send your enquiry. Please try again.'; messageEl.classList.add('show'); }
      } finally {
        if (submit) { submit.disabled = false; submit.textContent = originalText; }
      }
    });
    showFormStep(0);
  }

  /* Back to top */
  const back = document.querySelector('.back-top');
  const syncBack = () => back?.classList.toggle('show', window.scrollY > 650);
  window.addEventListener('scroll', syncBack, { passive: true });
  back?.addEventListener('click', () => window.scrollTo({ top: 0, behavior: body.classList.contains('reduce-motion') ? 'auto' : 'smooth' }));
  syncBack();

  /* Searchable language selector + Google Translate */
  const langSwitcher = document.querySelector('.language-switcher');
  const langToggle = document.querySelector('.lang-toggle');
  const langCurrent = document.querySelector('.lang-current');
  const langSearch = document.querySelector('.language-search');
  const langStatus = document.querySelector('[data-translate-status]');
  const langOptions = [...document.querySelectorAll('.language-option')];
  const savedLangName = localStorage.getItem('vlcLanguage') || '';
  const savedLangCode = localStorage.getItem('vlcLanguageCode') || '';

  const setLanguageStatus = text => { if (langStatus) langStatus.textContent = text || ''; };
  const getCookie = name => document.cookie.split('; ').find(row => row.startsWith(`${name}=`))?.split('=').slice(1).join('=') || '';
  const currentTranslateCode = () => {
    const cookie = decodeURIComponent(getCookie('googtrans') || '');
    const match = cookie.match(/^\/[^/]+\/([^/]+)$/);
    return match ? match[1] : '';
  };
  const setTranslateCookie = code => {
    document.cookie = `googtrans=/en/${code};path=/;SameSite=Lax`;
  };
  const clearTranslateCookie = () => {
    const expired = 'expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/;SameSite=Lax';
    document.cookie = `googtrans=;${expired}`;
    const host = window.location.hostname;
    if (host && host.includes('.')) {
      const parts = host.split('.');
      for (let i = 0; i < parts.length - 1; i += 1) {
        const domain = `.${parts.slice(i).join('.')}`;
        document.cookie = `googtrans=;${expired};domain=${domain}`;
      }
    }
  };
  const updateLanguageUi = (name, code) => {
    langOptions.forEach(option => option.classList.toggle('is-active', option.dataset.langCode === code || (!code && option.dataset.lang === name)));
    if (langCurrent) langCurrent.textContent = name || 'Language';
    if (name) localStorage.setItem('vlcLanguage', name);
    if (code) localStorage.setItem('vlcLanguageCode', code);
  };
  const findLanguageByCode = code => langOptions.find(option => option.dataset.langCode === code);
  const waitForGoogleCombo = (timeout = 7000) => new Promise(resolve => {
    const started = Date.now();
    const check = () => {
      const combo = document.querySelector('#google_translate_element select.goog-te-combo, select.goog-te-combo');
      if (combo) return resolve(combo);
      if (Date.now() - started >= timeout) return resolve(null);
      setTimeout(check, 120);
    };
    check();
  });
  const changeGoogleCombo = async code => {
    const combo = await waitForGoogleCombo();
    if (!combo) return false;
    const values = [...combo.options].map(option => option.value);
    const matched = values.find(value => value.toLowerCase() === code.toLowerCase());
    if (!matched) return false;
    combo.value = matched;
    combo.dispatchEvent(new Event('change', { bubbles: true }));
    return true;
  };
  const applyGoogleLanguage = async (name, code, fromUser = false) => {
    if (!code) {
      setLanguageStatus('This language needs a valid Google Translate code in the admin area.');
      return;
    }
    updateLanguageUi(name, code);
    if (code === 'en') {
      clearTranslateCookie();
      setLanguageStatus('Switching back to English…');
      if (fromUser) window.location.reload();
      return;
    }
    setTranslateCookie(code);
    setLanguageStatus('Loading Google Translate…');
    const changed = await changeGoogleCombo(code);
    if (changed) {
      setLanguageStatus(`Translating to ${name}…`);
      setTimeout(() => setLanguageStatus(''), 2200);
    } else {
      setLanguageStatus('Google Translate could not load. Check your internet connection or browser extensions, then try again.');
    }
  };

  const cookieCode = currentTranslateCode();
  const initialCode = cookieCode || savedLangCode;
  const initialOption = initialCode ? findLanguageByCode(initialCode) : langOptions.find(option => option.dataset.lang === savedLangName);
  if (initialOption) updateLanguageUi(initialOption.dataset.lang, initialOption.dataset.langCode);

  langToggle?.addEventListener('click', event => {
    event.stopPropagation();
    langSwitcher?.classList.toggle('open');
    const open = langSwitcher?.classList.contains('open');
    langToggle.setAttribute('aria-expanded', String(Boolean(open)));
    if (open) setTimeout(() => langSearch?.focus(), 30);
  });
  langSearch?.addEventListener('input', () => {
    const query = langSearch.value.trim().toLowerCase();
    langOptions.forEach(option => { option.hidden = !option.dataset.lang.toLowerCase().includes(query); });
  });
  langOptions.forEach(option => option.addEventListener('click', async () => {
    const name = option.dataset.lang || '';
    const code = option.dataset.langCode || '';
    await applyGoogleLanguage(name, code, true);
    langSwitcher?.classList.remove('open');
    langToggle?.setAttribute('aria-expanded', 'false');
  }));

  document.addEventListener('vlc:google-translate-ready', () => {
    const cookieLanguage = currentTranslateCode();
    const code = cookieLanguage || localStorage.getItem('vlcLanguageCode') || '';
    const option = findLanguageByCode(code);
    if (!option || !code) return;
    updateLanguageUi(option.dataset.lang, code);
    if (!cookieLanguage && code !== 'en') applyGoogleLanguage(option.dataset.lang, code, false);
  });

  /* Accessibility panel: persistent, keyboard friendly, speech support */
  const a11yPanel = document.getElementById('accessibilityPanel');
  const a11yStatus = document.getElementById('a11yStatus');
  const a11yOpeners = [...document.querySelectorAll('[data-open-a11y]')];
  const a11yClose = document.querySelector('.a11y-close');
  const readingGuide = document.querySelector('.reading-guide-line');
  const toggleButtons = [...document.querySelectorAll('[data-a11y-toggle]')];
  const fontButtons = [...document.querySelectorAll('[data-font-step]')];
  const toggleKeys = ['theme-dark', 'theme-high-contrast', 'dyslexia-font', 'links-underlined', 'reduce-motion', 'reading-guide'];
  let lastA11yOpener = null;
  const announce = text => { if (a11yStatus) a11yStatus.textContent = text; };

  if (a11yPanel) {
    a11yPanel.setAttribute('role', 'dialog');
    a11yPanel.setAttribute('aria-modal', 'false');
    a11yPanel.setAttribute('aria-label', 'Accessibility tools');
  }

  const setPressed = (button, pressed) => {
    button?.classList.toggle('is-active', pressed);
    button?.setAttribute('aria-pressed', String(pressed));
  };

  const setPanel = (open, restoreFocus = false) => {
    if (!a11yPanel) return;
    a11yPanel.classList.toggle('open', open);
    a11yPanel.setAttribute('aria-hidden', String(!open));
    a11yOpeners.forEach(button => button.setAttribute('aria-expanded', String(open)));
    if (open) {
      requestAnimationFrame(() => a11yClose?.focus({ preventScroll: true }));
    } else if (restoreFocus && lastA11yOpener) {
      lastA11yOpener.focus({ preventScroll: true });
    }
  };

  a11yOpeners.forEach(button => {
    button.setAttribute('aria-expanded', 'false');
    button.addEventListener('click', event => {
      event.stopPropagation();
      lastA11yOpener = button;
      setPanel(!a11yPanel?.classList.contains('open'));
    });
  });
  a11yClose?.addEventListener('click', () => setPanel(false, true));

  const classForKey = key => key === 'reading-guide' ? 'reading-guide-on' : key;
  const storeForKey = key => key === 'reduce-motion' ? sessionStorage : localStorage;

  const syncAccessibilityButtons = () => {
    toggleButtons.forEach(button => {
      const key = button.dataset.a11yToggle;
      setPressed(button, body.classList.contains(classForKey(key)));
    });
    const fontMode = localStorage.getItem('vlc-font-mode') || 'normal';
    fontButtons.forEach(button => {
      const step = Number(button.dataset.fontStep || 0);
      const pressed = (step > 0 && fontMode === 'large') || (step < 0 && fontMode === 'small');
      button.setAttribute('aria-pressed', String(pressed));
    });
  };

  const applyStoredAccessibility = () => {
    toggleKeys.forEach(key => {
      const enabled = storeForKey(key).getItem(`vlc-${key}`) === '1';
      body.classList.toggle(classForKey(key), enabled);
    });
    // Dark mode and high contrast are intentionally mutually exclusive.
    if (body.classList.contains('theme-high-contrast')) body.classList.remove('theme-dark');
    const fontMode = localStorage.getItem('vlc-font-mode');
    body.classList.toggle('user-large-text', fontMode === 'large');
    body.classList.toggle('user-small-text', fontMode === 'small');
    syncAccessibilityButtons();
  };
  applyStoredAccessibility();
  syncHeroVideoMotion();

  toggleButtons.forEach(button => button.addEventListener('click', () => {
    const key = button.dataset.a11yToggle;
    const className = classForKey(key);
    const turningOn = !body.classList.contains(className);

    if (key === 'theme-dark' && turningOn) {
      body.classList.remove('theme-high-contrast');
      localStorage.setItem('vlc-theme-high-contrast', '0');
    }
    if (key === 'theme-high-contrast' && turningOn) {
      body.classList.remove('theme-dark');
      localStorage.setItem('vlc-theme-dark', '0');
    }

    body.classList.toggle(className, turningOn);
    storeForKey(key).setItem(`vlc-${key}`, turningOn ? '1' : '0');
    syncAccessibilityButtons();
    announce(`${button.textContent.trim()} ${turningOn ? 'enabled' : 'disabled'}`);
    if (key === 'reduce-motion') { startSlider(); syncHeroVideoMotion(); }
  }));

  fontButtons.forEach(button => button.addEventListener('click', () => {
    const step = Number(button.dataset.fontStep || 0);
    const current = localStorage.getItem('vlc-font-mode') || 'normal';
    body.classList.remove('user-large-text', 'user-small-text');
    if (step > 0) {
      const next = current === 'large' ? 'normal' : 'large';
      if (next === 'large') body.classList.add('user-large-text');
      if (next === 'normal') localStorage.removeItem('vlc-font-mode'); else localStorage.setItem('vlc-font-mode', next);
      announce(next === 'large' ? 'Larger text enabled' : 'Text size returned to normal');
    } else if (step < 0) {
      const next = current === 'small' ? 'normal' : 'small';
      if (next === 'small') body.classList.add('user-small-text');
      if (next === 'normal') localStorage.removeItem('vlc-font-mode'); else localStorage.setItem('vlc-font-mode', next);
      announce(next === 'small' ? 'Smaller text enabled' : 'Text size returned to normal');
    }
    syncAccessibilityButtons();
  }));

  document.querySelector('[data-a11y-reset]')?.addEventListener('click', () => {
    toggleKeys.forEach(key => {
      localStorage.removeItem(`vlc-${key}`);
      sessionStorage.removeItem(`vlc-${key}`);
    });
    localStorage.removeItem('vlc-font-mode');
    body.classList.remove('theme-dark', 'theme-high-contrast', 'dyslexia-font', 'links-underlined', 'reduce-motion', 'reading-guide-on', 'user-large-text', 'user-small-text');
    window.speechSynthesis?.cancel();
    syncAccessibilityButtons();
    startSlider();
    syncHeroVideoMotion();
    announce('Accessibility settings reset');
  });

  const readButton = document.querySelector('[data-a11y-read]');
  const stopButton = document.querySelector('[data-a11y-stop]');
  readButton?.addEventListener('click', () => {
    if (!('speechSynthesis' in window) || typeof SpeechSynthesisUtterance === 'undefined') {
      announce('Read aloud is not supported by this browser.');
      return;
    }
    window.speechSynthesis.cancel();
    const main = document.getElementById('mainContent');
    const text = (main?.innerText || '').replace(/\s+/g, ' ').trim();
    if (!text) {
      announce('There is no page text available to read.');
      return;
    }
    const utterance = new SpeechSynthesisUtterance(text.slice(0, 16000));
    utterance.rate = 0.92;
    utterance.pitch = 1;
    utterance.onstart = () => announce('Reading page aloud.');
    utterance.onend = () => announce('Finished reading page.');
    utterance.onerror = () => announce('Read aloud stopped because the browser reported an error.');
    window.speechSynthesis.speak(utterance);
  });
  stopButton?.addEventListener('click', () => {
    window.speechSynthesis?.cancel();
    announce('Read aloud stopped.');
  });

  const moveReadingGuide = event => {
    if (!readingGuide || !body.classList.contains('reading-guide-on')) return;
    const y = event.clientY ?? event.touches?.[0]?.clientY;
    if (typeof y === 'number') readingGuide.style.top = `${y}px`;
  };
  window.addEventListener('pointermove', moveReadingGuide, { passive: true });
  window.addEventListener('touchmove', moveReadingGuide, { passive: true });

  document.addEventListener('click', event => {
    if (langSwitcher && !langSwitcher.contains(event.target)) {
      langSwitcher.classList.remove('open');
      langToggle?.setAttribute('aria-expanded', 'false');
    }
    if (a11yPanel?.classList.contains('open')) {
      const insidePanel = a11yPanel.contains(event.target);
      const clickedOpener = a11yOpeners.some(button => button.contains(event.target));
      if (!insidePanel && !clickedOpener) setPanel(false);
    }
  });

  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
      langSwitcher?.classList.remove('open');
      langToggle?.setAttribute('aria-expanded', 'false');
      setPanel(false, true);
      closeModal();
    }
  });
})();


// Google Translate reliability fallback
document.addEventListener('vlc:google-translate-ready', function(){
  window.vlcTranslateReady = true;
});
window.vlcChangeLanguage = function(code){
  var select=document.querySelector('.goog-te-combo');
  if(!select){ return false; }
  select.value=code;
  select.dispatchEvent(new Event('change'));
  return true;
};
