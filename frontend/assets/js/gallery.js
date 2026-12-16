(function () {
  'use strict';

  var CATEGORY_META = {
    keagamaan: { label: 'Keagamaan', chip: 'chip-sun' },
    belajar: { label: 'Belajar', chip: 'chip-sage' },
    kreativitas: { label: 'Kreativitas', chip: 'chip-peach' },
    fasilitas: { label: 'Fasilitas', chip: 'chip-white' },
    kegiatan: { label: 'Kegiatan', chip: 'chip-sage' },
    ekstrakurikuler: { label: 'Ekstrakurikuler', chip: 'chip-peach' },
    prestasi: { label: 'Prestasi', chip: 'chip-sun' },
    parenting: { label: 'Parenting', chip: 'chip-peach' }
  };

  function getCategoryMeta(slug) {
    var key = String(slug || '').trim().toLowerCase();
    if (CATEGORY_META[key]) return CATEGORY_META[key];
    var label = key
      .split('-')
      .filter(Boolean)
      .map(function (part) {
        return part.charAt(0).toUpperCase() + part.slice(1);
      })
      .join(' ');
    return { label: label || 'Kegiatan', chip: 'chip-sage' };
  }

  var filterGroupEl = document.getElementById('gallery-filter-group');
  var gridEl = document.getElementById('gallery-grid');
  var filterBtns = Array.prototype.slice.call(document.querySelectorAll('[data-gallery-filter]'));
  var items = Array.prototype.slice.call(document.querySelectorAll('[data-gallery-item]'));
  var countEl = document.getElementById('gallery-count');

  var lightbox = document.getElementById('gallery-lightbox');
  var lbImg = document.getElementById('lightbox-image');
  var lbCat = document.getElementById('lightbox-category');
  var lbTitle = document.getElementById('lightbox-title');
  var lbDesc = document.getElementById('lightbox-caption');
  var lbCounter = document.getElementById('lightbox-counter');
  var lbPrev = document.getElementById('lightbox-prev');
  var lbNext = document.getElementById('lightbox-next');
  var lbClose = document.getElementById('lightbox-close');

  if (!gridEl && items.length === 0) return;

  var activeFilter = 'semua';
  var currentIndex = 0;
  var lastTrigger = null;

  function escapeHtml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function safeImageUrl(url) {
    if (typeof url !== 'string') return '';
    var trimmed = url.trim();
    if (!trimmed || /[\u0000-\u001f\u007f]/.test(trimmed) || trimmed.indexOf('..') !== -1) {
      return '';
    }
    return /^(https?:\/\/|assets\/images\/|\/assets\/images\/|\/api\/media\/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$)/i.test(
      trimmed
    )
      ? trimmed
      : '';
  }

  function getVisibleItems() {
    return items.filter(function (item) {
      return !item.hidden;
    });
  }

  function applyFilter(category) {
    activeFilter = category || 'semua';

    filterBtns.forEach(function (btn) {
      var isSelected = btn.getAttribute('data-gallery-filter') === activeFilter;
      btn.setAttribute('aria-pressed', String(isSelected));
      btn.classList.toggle('btn-primary', isSelected);
      btn.classList.toggle('btn-secondary', !isSelected);
    });

    items.forEach(function (item) {
      var itemCat = item.getAttribute('data-category');
      item.hidden = activeFilter !== 'semua' && itemCat !== activeFilter;
    });

    var visible = getVisibleItems();
    if (countEl) {
      countEl.textContent = 'Menampilkan ' + visible.length + ' foto dokumentasi';
    }
  }

  function renderLightbox(index) {
    var visible = getVisibleItems();
    if (visible.length === 0) return;

    currentIndex = (index + visible.length) % visible.length;
    var item = visible[currentIndex];
    var img = item.querySelector('img');
    var title = item.getAttribute('data-title') || '';
    var caption = item.getAttribute('data-caption') || '';
    var catLabel = item.getAttribute('data-category-label') || '';

    if (lbImg && img) {
      lbImg.src = img.getAttribute('src');
      lbImg.alt = img.getAttribute('alt') || title;
    }
    if (lbCat) lbCat.textContent = catLabel;
    if (lbTitle) lbTitle.textContent = title;
    if (lbDesc) lbDesc.textContent = caption;
    if (lbCounter) lbCounter.textContent = currentIndex + 1 + ' / ' + visible.length;
  }

  function openLightbox(item) {
    if (!lightbox) return;
    var visible = getVisibleItems();
    var idx = visible.indexOf(item);
    if (idx === -1) return;

    lastTrigger = item.querySelector('button') || item;
    renderLightbox(idx);
    lightbox.hidden = false;
    document.body.style.overflow = 'hidden';
    if (lbClose) lbClose.focus();
  }

  function closeLightbox() {
    if (!lightbox || lightbox.hidden) return;
    lightbox.hidden = true;
    document.body.style.overflow = '';
    if (lastTrigger && typeof lastTrigger.focus === 'function') {
      lastTrigger.focus();
    }
  }

  function bindItemTriggers() {
    items.forEach(function (item) {
      var trigger = item.querySelector('[data-lightbox-trigger]');
      if (trigger && !trigger.dataset.boundLightbox) {
        trigger.dataset.boundLightbox = '1';
        trigger.addEventListener('click', function () {
          openLightbox(item);
        });
      }
    });
  }

  function bindFilterButtons() {
    filterBtns = Array.prototype.slice.call(document.querySelectorAll('[data-gallery-filter]'));
    filterBtns.forEach(function (btn) {
      if (!btn.dataset.boundFilter) {
        btn.dataset.boundFilter = '1';
        btn.addEventListener('click', function () {
          applyFilter(btn.getAttribute('data-gallery-filter'));
        });
      }
    });
  }

  bindFilterButtons();

  if (lbPrev) {
    lbPrev.addEventListener('click', function () {
      renderLightbox(currentIndex - 1);
    });
  }

  if (lbNext) {
    lbNext.addEventListener('click', function () {
      renderLightbox(currentIndex + 1);
    });
  }

  if (lbClose) {
    lbClose.addEventListener('click', closeLightbox);
  }

  if (lightbox) {
    lightbox.addEventListener('click', function (e) {
      if (e.target === lightbox) closeLightbox();
    });

    document.addEventListener('keydown', function (e) {
      if (lightbox.hidden) return;
      if (e.key === 'Escape') {
        e.preventDefault();
        closeLightbox();
      } else if (e.key === 'ArrowLeft') {
        e.preventDefault();
        renderLightbox(currentIndex - 1);
      } else if (e.key === 'ArrowRight') {
        e.preventDefault();
        renderLightbox(currentIndex + 1);
      }
    });
  }

  function renderDynamicGallery(galleryData) {
    if (!gridEl || !Array.isArray(galleryData) || galleryData.length === 0) return;

    var valid = galleryData.filter(function (row) {
      return row && safeImageUrl(row.imageUrl);
    });
    if (valid.length === 0) return;

    if (filterGroupEl) {
      var seen = {};
      var cats = [];
      valid.forEach(function (row) {
        var slug = String(row.category || '').trim().toLowerCase();
        if (slug && !seen[slug]) {
          seen[slug] = true;
          cats.push(slug);
        }
      });
      if (activeFilter !== 'semua' && !seen[activeFilter]) {
        activeFilter = 'semua';
      }
      filterGroupEl.innerHTML =
        '<button type="button" data-gallery-filter="semua" aria-pressed="' +
        String(activeFilter === 'semua') +
        '" class="btn ' +
        (activeFilter === 'semua' ? 'btn-primary' : 'btn-secondary') +
        ' btn-sm">Semua</button>' +
        cats
          .map(function (slug) {
            var meta = getCategoryMeta(slug);
            var isSel = activeFilter === slug;
            return (
              '<button type="button" data-gallery-filter="' +
              escapeHtml(slug) +
              '" aria-pressed="' +
              String(isSel) +
              '" class="btn ' +
              (isSel ? 'btn-primary' : 'btn-secondary') +
              ' btn-sm">' +
              escapeHtml(meta.label) +
              '</button>'
            );
          })
          .join('');
      bindFilterButtons();
    }

    gridEl.innerHTML = valid
      .map(function (row, idx) {
        var meta = getCategoryMeta(row.category);
        var imgUrl = escapeHtml(safeImageUrl(row.imageUrl));
        var title = escapeHtml(row.title || 'Dokumentasi Kegiatan');
        var shortDesc = escapeHtml(row.shortDescription || row.caption || '');
        var caption = escapeHtml(row.caption || row.shortDescription || '');
        var alt = escapeHtml(row.imageAlt || row.title || 'Foto dokumentasi sekolah');
        var loadAttr = idx === 0 ? 'fetchpriority="high" decoding="async"' : 'loading="lazy" decoding="async"';

        return (
          '<figure data-gallery-item data-category="' +
          escapeHtml(row.category || 'belajar') +
          '" data-category-label="' +
          escapeHtml(meta.label) +
          '" data-title="' +
          title +
          '" data-caption="' +
          caption +
          '" class="card card-hover overflow-hidden group">' +
          '<button type="button" data-lightbox-trigger class="block w-full text-left focus-ring">' +
          '<div class="relative overflow-hidden">' +
          '<img src="' +
          imgUrl +
          '" alt="' +
          alt +
          '" width="1200" height="896" ' +
          loadAttr +
          ' class="w-full aspect-[4/3] object-cover transition-transform duration-300 group-hover:scale-[1.03]">' +
          '<span class="chip ' +
          escapeHtml(meta.chip) +
          ' absolute top-3 left-3">' +
          escapeHtml(meta.label) +
          '</span>' +
          '</div>' +
          '<figcaption class="p-5">' +
          '<h2 class="text-base font-bold">' +
          title +
          '</h2>' +
          '<p class="mt-1 text-sm text-muted">' +
          shortDesc +
          '</p>' +
          '</figcaption>' +
          '</button>' +
          '</figure>'
        );
      })
      .join('');

    items = Array.prototype.slice.call(gridEl.querySelectorAll('[data-gallery-item]'));
    bindItemTriggers();
    applyFilter(activeFilter);
  }

  bindItemTriggers();
  applyFilter('semua');

  if (gridEl && window.ABA_API && typeof window.ABA_API.getGallery === 'function') {
    window.ABA_API.getGallery()
      .then(function (res) {
        if (res && Array.isArray(res.data) && res.data.length > 0) {
          renderDynamicGallery(res.data);
        }
      })
      .catch(function () {
        // Fallback ke item HTML statis jika server tidak tersedia
      });
  }
})();
