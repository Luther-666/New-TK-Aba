(function () {
  'use strict';

  var header = document.getElementById('site-header');
  var dropdownTrigger = document.getElementById('nav-profil-trigger');
  var dropdownMenu = document.getElementById('nav-profil-menu');
  var mobileToggle = document.getElementById('mobile-menu-toggle');
  var mobileDrawer = document.getElementById('mobile-menu-drawer');
  var mobileBackdrop = document.getElementById('mobile-menu-backdrop');
  var mobileClose = document.getElementById('mobile-menu-close');
  var mobileAccordionBtn = document.getElementById('mobile-profil-trigger');
  var mobileAccordionPanel = document.getElementById('mobile-profil-panel');

  // 1. Active navigation highlight from body[data-page]
  function setActiveNav() {
    var currentPage = document.body.getAttribute('data-page');
    if (!currentPage) return;

    var navItems = document.querySelectorAll('[data-nav]');
    navItems.forEach(function (el) {
      if (el.getAttribute('data-nav') === currentPage) {
        el.setAttribute('aria-current', 'page');
      } else {
        el.removeAttribute('aria-current');
      }
    });
  }

  // 2. Sticky header scroll state
  function updateHeaderOnScroll() {
    if (!header) return;
    if (window.scrollY > 8) {
      header.classList.add('is-scrolled');
    } else {
      header.classList.remove('is-scrolled');
    }
  }

  // 3. Desktop Profil dropdown (WAI-ARIA disclosure pattern)
  function isDropdownOpen() {
    return dropdownTrigger && dropdownTrigger.getAttribute('aria-expanded') === 'true';
  }

  function openDropdown() {
    if (!dropdownTrigger || !dropdownMenu) return;
    dropdownTrigger.setAttribute('aria-expanded', 'true');
    dropdownMenu.hidden = false;
    var chevron = dropdownTrigger.querySelector('[data-chevron]');
    if (chevron) chevron.style.transform = 'rotate(180deg)';
  }

  function closeDropdown(returnFocus) {
    if (!dropdownTrigger || !dropdownMenu) return;
    dropdownTrigger.setAttribute('aria-expanded', 'false');
    dropdownMenu.hidden = true;
    var chevron = dropdownTrigger.querySelector('[data-chevron]');
    if (chevron) chevron.style.transform = '';
    if (returnFocus) dropdownTrigger.focus();
  }

  if (dropdownTrigger && dropdownMenu) {
    dropdownTrigger.addEventListener('click', function (e) {
      e.stopPropagation();
      if (isDropdownOpen()) {
        closeDropdown(false);
      } else {
        openDropdown();
      }
    });

    document.addEventListener('click', function (e) {
      if (isDropdownOpen() && !dropdownMenu.contains(e.target) && !dropdownTrigger.contains(e.target)) {
        closeDropdown(false);
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && isDropdownOpen()) {
        e.preventDefault();
        closeDropdown(true);
      }
    });

    dropdownMenu.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        closeDropdown(false);
      });
    });
  }

  // 4. Mobile drawer navigation
  function isMobileMenuOpen() {
    return mobileToggle && mobileToggle.getAttribute('aria-expanded') === 'true';
  }

  function openMobileMenu() {
    if (!mobileToggle || !mobileDrawer || !mobileBackdrop) return;
    mobileToggle.setAttribute('aria-expanded', 'true');
    mobileDrawer.hidden = false;
    mobileBackdrop.hidden = false;

    // Trigger CSS transition on next frame
    requestAnimationFrame(function () {
      mobileDrawer.classList.add('is-open');
      mobileBackdrop.classList.add('is-open');
    });

    document.body.style.overflow = 'hidden';

    var firstLink = mobileDrawer.querySelector('a, button');
    if (firstLink) {
      setTimeout(function () {
        firstLink.focus();
      }, 60);
    }
  }

  function closeMobileMenu(returnFocus) {
    if (!mobileToggle || !mobileDrawer || !mobileBackdrop) return;
    mobileToggle.setAttribute('aria-expanded', 'false');
    mobileDrawer.classList.remove('is-open');
    mobileBackdrop.classList.remove('is-open');
    document.body.style.overflow = '';

    setTimeout(function () {
      if (!isMobileMenuOpen()) {
        mobileDrawer.hidden = true;
        mobileBackdrop.hidden = true;
      }
    }, 240);

    if (returnFocus) {
      mobileToggle.focus();
    }
  }

  if (mobileToggle && mobileDrawer && mobileBackdrop) {
    mobileToggle.addEventListener('click', function () {
      if (isMobileMenuOpen()) {
        closeMobileMenu(true);
      } else {
        openMobileMenu();
      }
    });

    if (mobileClose) {
      mobileClose.addEventListener('click', function () {
        closeMobileMenu(true);
      });
    }

    mobileBackdrop.addEventListener('click', function () {
      closeMobileMenu(true);
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && isMobileMenuOpen()) {
        e.preventDefault();
        closeMobileMenu(true);
      }
    });

    mobileDrawer.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        closeMobileMenu(false);
      });
    });

    window.addEventListener('resize', function () {
      if (window.innerWidth >= 1024 && isMobileMenuOpen()) {
        closeMobileMenu(false);
      }
    });
  }

  // 5. Mobile submenu accordion
  if (mobileAccordionBtn && mobileAccordionPanel) {
    mobileAccordionBtn.addEventListener('click', function () {
      var expanded = mobileAccordionBtn.getAttribute('aria-expanded') === 'true';
      mobileAccordionBtn.setAttribute('aria-expanded', String(!expanded));
      mobileAccordionPanel.hidden = expanded;
      var icon = mobileAccordionBtn.querySelector('[data-chevron]');
      if (icon) icon.style.transform = expanded ? '' : 'rotate(180deg)';
    });
  }

  // 6. Smooth scroll with sticky header offset for same-page hash anchors
  document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
    anchor.addEventListener('click', function (e) {
      var targetId = anchor.getAttribute('href');
      if (!targetId || targetId === '#') return;
      var target = document.querySelector(targetId);
      if (!target) return;

      e.preventDefault();
      var reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      var headerOffset = header ? header.offsetHeight + 16 : 80;
      var top = target.getBoundingClientRect().top + window.scrollY - headerOffset;

      window.scrollTo({
        top: Math.max(0, top),
        behavior: reducedMotion ? 'auto' : 'smooth',
      });
    });
  });

  setActiveNav();
  updateHeaderOnScroll();
  window.addEventListener('scroll', updateHeaderOnScroll, { passive: true });
})();
