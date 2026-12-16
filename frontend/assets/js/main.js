(function () {
  'use strict';

  var SCHOOL_CONFIG = {
    name: 'Bustanul Athfal Aisyiyah Pacitan',
    shortName: 'Bustanul Athfal Aisyiyah Pacitan',
    whatsappNumber: '6280000000000', // GANTI dengan nomor WhatsApp resmi sekolah (format 62...)
    waDefaultMessage: "Assalamu'alaikum, saya ingin bertanya tentang Bustanul Athfal Aisyiyah Pacitan.",
  };

  // Expose config & toast utility globally
  var toastRegion = document.getElementById('toast-region');

  function showToast(message, type) {
    if (!toastRegion || !message) return;
    var variant = type || 'info';
    var iconName = variant === 'success' ? 'check-circle-2' : variant === 'warning' ? 'alert-triangle' : 'info';

    var toast = document.createElement('div');
    toast.className = 'toast-item';
    toast.setAttribute('role', 'status');

    var iconWrap = document.createElement('span');
    iconWrap.className = 'mt-0.5 shrink-0 text-sun';
    iconWrap.setAttribute('aria-hidden', 'true');
    iconWrap.innerHTML = '<i data-lucide="' + iconName + '" class="w-5 h-5"></i>';

    var textEl = document.createElement('p');
    textEl.className = 'text-sm leading-snug text-white flex-1';
    textEl.textContent = message;

    var closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'shrink-0 rounded-full p-1 text-white/80 hover:text-white focus:outline-none';
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.innerHTML = '<i data-lucide="x" class="w-4 h-4"></i>';

    function dismiss() {
      if (toast.parentNode) {
        toast.parentNode.removeChild(toast);
      }
    }

    closeBtn.addEventListener('click', dismiss);

    toast.appendChild(iconWrap);
    toast.appendChild(textEl);
    toast.appendChild(closeBtn);
    toastRegion.appendChild(toast);

    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons({ nodes: [toast] });
    }

    setTimeout(dismiss, 3500);
  }

  window.SCHOOL_CONFIG = SCHOOL_CONFIG;
  window.ABA = {
    config: SCHOOL_CONFIG,
    toast: showToast,
  };

  // 1. Initialize Lucide icons
  if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }

  // 2. Wire WhatsApp links dynamically
  document.querySelectorAll('[data-wa]').forEach(function (el) {
    var msg = el.getAttribute('data-wa-message') || SCHOOL_CONFIG.waDefaultMessage;
    el.setAttribute(
      'href',
      'https://wa.me/' + SCHOOL_CONFIG.whatsappNumber + '?text=' + encodeURIComponent(msg)
    );
    el.setAttribute('target', '_blank');
    el.setAttribute('rel', 'noopener noreferrer');
  });

  // 3. Placeholder link/action handler
  document.querySelectorAll('[data-placeholder]').forEach(function (el) {
    el.addEventListener('click', function (e) {
      e.preventDefault();
      var note = el.getAttribute('data-placeholder') || 'Informasi ini belum tersedia.';
      showToast(note, 'info');
    });
  });

  // 4. Footer copyright year
  var currentYear = String(new Date().getFullYear());
  document.querySelectorAll('[data-year]').forEach(function (el) {
    el.textContent = currentYear;
  });

  // 5. Back-to-top button
  var backToTopBtn = document.getElementById('back-to-top');
  if (backToTopBtn) {
    function toggleBackToTop() {
      if (window.scrollY > 600) {
        backToTopBtn.classList.add('is-visible');
      } else {
        backToTopBtn.classList.remove('is-visible');
      }
    }

    backToTopBtn.addEventListener('click', function () {
      var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      window.scrollTo({
        top: 0,
        behavior: reducedMotion ? 'auto' : 'smooth',
      });
    });

    toggleBackToTop();
    window.addEventListener('scroll', toggleBackToTop, { passive: true });
  }

  // 6. Facilities Horizontal Slider
  var facilitiesTrack = document.getElementById('facilities-track');
  var facilityPrev = document.getElementById('facility-prev');
  var facilityNext = document.getElementById('facility-next');

  if (facilitiesTrack && facilityPrev && facilityNext) {
    function updateFacilityButtons() {
      var maxScroll = facilitiesTrack.scrollWidth - facilitiesTrack.clientWidth;
      facilityPrev.disabled = facilitiesTrack.scrollLeft <= 4;
      facilityNext.disabled = facilitiesTrack.scrollLeft >= maxScroll - 4;
    }

    function getFacilityStep() {
      var firstSlide = facilitiesTrack.querySelector('.facility-slide');
      if (!firstSlide) return 320;
      var style = window.getComputedStyle(facilitiesTrack);
      var gap = parseFloat(style.columnGap || style.gap) || 20;
      return firstSlide.getBoundingClientRect().width + gap;
    }

    facilityPrev.addEventListener('click', function () {
      facilitiesTrack.scrollBy({ left: -getFacilityStep(), behavior: 'smooth' });
    });

    facilityNext.addEventListener('click', function () {
      facilitiesTrack.scrollBy({ left: getFacilityStep(), behavior: 'smooth' });
    });

    facilitiesTrack.addEventListener('scroll', updateFacilityButtons, { passive: true });
    window.addEventListener('resize', updateFacilityButtons);
    updateFacilityButtons();

    window.ABA.refreshFacilitiesSlider = function () {
      facilitiesTrack.scrollLeft = 0;
      updateFacilityButtons();
    };
  }

  // 7. Hero Background Slideshow Carousel (3s Auto-Advance)
  var heroCarousel = document.getElementById('hero-carousel');
  if (heroCarousel) {
    var heroSlides = heroCarousel.querySelectorAll('[data-hero-bg]');
    var heroPrev = document.getElementById('hero-prev');
    var heroNext = document.getElementById('hero-next');
    var heroCounter = document.getElementById('hero-counter');
    var currentSlide = 0;
    var autoplayTimer = null;
    var touchStartX = 0;
    var prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function goToSlide(index) {
      if (heroSlides.length === 0) return;
      currentSlide = ((index % heroSlides.length) + heroSlides.length) % heroSlides.length;

      heroSlides.forEach(function (slide, idx) {
        var active = idx === currentSlide;
        slide.classList.toggle('is-active', active);
        slide.setAttribute('aria-hidden', active ? 'false' : 'true');
      });

      if (heroCounter) {
        heroCounter.textContent = (currentSlide + 1) + ' / ' + heroSlides.length;
      }
    }

    function stopAutoplay() {
      if (autoplayTimer) {
        clearInterval(autoplayTimer);
        autoplayTimer = null;
      }
    }

    function startAutoplay() {
      if (prefersReduced || heroSlides.length < 2) return;
      stopAutoplay();
      autoplayTimer = setInterval(function () {
        goToSlide(currentSlide + 1);
      }, 3000);
    }

    function resetAutoplay() {
      stopAutoplay();
      startAutoplay();
    }

    function refreshHeroCarousel() {
      stopAutoplay();
      heroSlides = heroCarousel.querySelectorAll('[data-hero-bg]');
      currentSlide = 0;
      goToSlide(0);
      startAutoplay();
    }

    window.ABA.refreshHeroCarousel = refreshHeroCarousel;

    if (heroPrev) {
      heroPrev.addEventListener('click', function () {
        goToSlide(currentSlide - 1);
        resetAutoplay();
      });
    }

    if (heroNext) {
      heroNext.addEventListener('click', function () {
        goToSlide(currentSlide + 1);
        resetAutoplay();
      });
    }

    heroCarousel.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') {
        e.preventDefault();
        goToSlide(currentSlide - 1);
        resetAutoplay();
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        goToSlide(currentSlide + 1);
        resetAutoplay();
      }
    });

    heroCarousel.addEventListener('touchstart', function (e) {
      if (e.changedTouches && e.changedTouches[0]) {
        touchStartX = e.changedTouches[0].clientX;
      }
    }, { passive: true });

    heroCarousel.addEventListener('touchend', function (e) {
      if (!e.changedTouches || !e.changedTouches[0]) return;
      var dx = e.changedTouches[0].clientX - touchStartX;
      if (Math.abs(dx) >= 45) {
        goToSlide(dx < 0 ? currentSlide + 1 : currentSlide - 1);
        resetAutoplay();
      }
    }, { passive: true });

    heroCarousel.addEventListener('mouseenter', stopAutoplay);
    heroCarousel.addEventListener('mouseleave', startAutoplay);
    heroCarousel.addEventListener('focusin', stopAutoplay);
    heroCarousel.addEventListener('focusout', startAutoplay);

    goToSlide(0);
    startAutoplay();
  }
})();
