(function () {
  'use strict';

  var ALLOWED_CHIP_CLASSES = ['chip-sage', 'chip-sun', 'chip-peach', 'chip-sky'];
  var MONTHS_ID = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
  ];

  function escapeHtml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function safeChipClass(chipClass) {
    return ALLOWED_CHIP_CLASSES.indexOf(chipClass) !== -1 ? chipClass : 'chip-sage';
  }

  function safeImageUrl(url) {
    if (typeof url !== 'string') return '';
    var trimmed = url.trim();
    if (!trimmed || /[\u0000-\u001f\u007f]/.test(trimmed) || trimmed.indexOf('..') !== -1) return '';
    return /^(https?:\/\/|assets\/images\/|\/assets\/images\/|\/api\/media\/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$)/i.test(
      trimmed
    )
      ? trimmed
      : '';
  }

  function safeArticleHref(slug) {
    return 'detail-berita.html?slug=' + encodeURIComponent(String(slug || ''));
  }

  function formatDateId(isoDate) {
    if (!isoDate || typeof isoDate !== 'string') return '';
    var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(isoDate.trim());
    if (!match) return isoDate;
    var year = match[1];
    var mIdx = parseInt(match[2], 10) - 1;
    var day = parseInt(match[3], 10);
    var monthName = MONTHS_ID[mIdx] || match[2];
    return day + ' ' + monthName + ' ' + year;
  }

  function refreshIcons(rootNode) {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      if (rootNode) {
        window.lucide.createIcons({ nodes: [rootNode] });
      } else {
        window.lucide.createIcons();
      }
    }
  }

  function renderArticleMedia(article, extraClass, eager) {
    var imgUrl = safeImageUrl(article && article.imageUrl);
    if (imgUrl) {
      var loadAttr = eager ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"';
      var altText = escapeHtml((article && (article.imageAlt || article.title)) || 'Foto dokumentasi sekolah');
      return (
        '<img src="' +
        escapeHtml(imgUrl) +
        '" alt="' +
        altText +
        '" width="1200" height="896" ' +
        loadAttr +
        ' class="w-full aspect-[4/3] object-cover ' +
        escapeHtml(extraClass || '') +
        '">'
      );
    }

    var placeholderText = escapeHtml((article && article.placeholderLabel) || 'Foto Dokumentasi');
    return (
      '<div class="w-full aspect-[4/3] bg-cream border-b border-sage-100 flex flex-col items-center justify-center p-5 text-center">' +
      '<i data-lucide="image" class="w-7 h-7 text-sage-600" aria-hidden="true"></i>' +
      '<span class="mt-2 text-xs font-medium text-muted">' +
      placeholderText +
      '</span>' +
      '</div>'
    );
  }

  function renderCompactHomeMedia(article) {
    var imgUrl = safeImageUrl(article && article.imageUrl);
    if (imgUrl) {
      var altText = escapeHtml((article && (article.imageAlt || article.title)) || 'Foto dokumentasi sekolah');
      return (
        '<img src="' +
        escapeHtml(imgUrl) +
        '" alt="' +
        altText +
        '" width="1200" height="896" loading="lazy" decoding="async" class="w-full aspect-[4/3] object-cover">'
      );
    }
    return '';
  }

  // Page 0: index.html (#home-news-grid)
  var homeGrid = document.getElementById('home-news-grid');
  if (homeGrid) {
    var loadHomeNews = async function () {
      if (!window.ABA_API) {
        homeGrid.innerHTML =
          '<div class="lg:col-span-12 card p-8 text-center bg-cream/60" role="alert">' +
          '<p class="text-sm text-muted">Layanan berita belum siap dimuat.</p>' +
          '</div>';
        return;
      }

      homeGrid.setAttribute('aria-busy', 'true');
      homeGrid.innerHTML =
        '<div class="lg:col-span-12 card p-8 text-center bg-cream/60 text-sm text-muted">Memuat berita terbaru...</div>';

      try {
        var res = await window.ABA_API.getNews({ limit: 3, includeFeatured: true });
        var items = Array.isArray(res && res.data) ? res.data : [];
        var featured = (res && res.meta && res.meta.featured) || items[0] || null;

        if (!featured && items.length === 0) {
          homeGrid.innerHTML =
            '<div class="lg:col-span-12 card p-8 text-center bg-cream/60">' +
            '<p class="text-sm text-muted">Belum ada berita atau pengumuman yang dipublikasikan.</p>' +
            '</div>';
          return;
        }

        var featHref = escapeHtml(safeArticleHref(featured.slug));
        var featChip = escapeHtml(safeChipClass(featured.chipClass));
        var featDateIso = escapeHtml(featured.publishedDate || '');
        var featDateText = escapeHtml(formatDateId(featured.publishedDate));

        var leftHtml =
          '<article class="lg:col-span-7 card card-hover overflow-hidden flex flex-col">' +
          '  <a href="' + featHref + '" class="block overflow-hidden">' +
          renderArticleMedia(featured, '', false) +
          '  </a>' +
          '  <div class="p-6 sm:p-7 flex-1 flex flex-col justify-between">' +
          '    <div>' +
          '      <div class="flex flex-wrap items-center gap-3 text-xs">' +
          '        <span class="chip ' + featChip + '">' + escapeHtml(featured.category) + '</span>' +
          '        <time datetime="' + featDateIso + '" class="text-muted font-medium">' + featDateText + '</time>' +
          '      </div>' +
          '      <h3 class="mt-3 text-xl sm:text-2xl font-bold">' +
          '        <a href="' + featHref + '" class="hover:text-sage-700 transition-colors">' + escapeHtml(featured.title) + '</a>' +
          '      </h3>' +
          '      <p class="mt-2.5 text-sm sm:text-base text-muted">' + escapeHtml(featured.excerpt) + '</p>' +
          '    </div>' +
          '    <div class="mt-5 pt-4 border-t border-sage-100">' +
          '      <a href="' + featHref + '" class="inline-flex items-center min-h-[44px] text-sm font-semibold text-sage-700 underline underline-offset-4 decoration-sage-300 hover:text-ink">' +
          '        Buka berita selengkapnya' +
          '      </a>' +
          '    </div>' +
          '  </div>' +
          '</article>';

        var compactItems = items
          .filter(function (item) {
            return item && item.id !== featured.id && item.slug !== featured.slug;
          })
          .slice(0, 2);

        var rightCardsHtml = compactItems
          .map(function (art) {
            var artHref = escapeHtml(safeArticleHref(art.slug));
            var artChip = escapeHtml(safeChipClass(art.chipClass));
            var artDateIso = escapeHtml(art.publishedDate || '');
            var artDateText = escapeHtml(formatDateId(art.publishedDate));
            var imgTag = renderCompactHomeMedia(art);

            var mediaAnchorHtml = imgTag
              ? '<a href="' +
                artHref +
                '" class="w-full sm:w-40 lg:w-full xl:w-40 shrink-0 rounded-sm overflow-hidden">' +
                imgTag +
                '</a>'
              : '<a href="' +
                artHref +
                '" class="w-full sm:w-40 lg:w-full xl:w-40 shrink-0 rounded-sm overflow-hidden bg-cream border border-sage-200 aspect-[4/3] flex flex-col items-center justify-center p-3 text-center">' +
                '<i data-lucide="image" class="w-6 h-6 text-sage-600" aria-hidden="true"></i>' +
                '<span class="mt-1.5 text-[11px] font-medium text-muted leading-tight">' +
                escapeHtml(art.placeholderLabel || 'Foto Dokumentasi') +
                '</span>' +
                '</a>';

            return (
              '<article class="card card-hover p-5 flex flex-col sm:flex-row lg:flex-col xl:flex-row gap-4 items-start">' +
              mediaAnchorHtml +
              '  <div class="flex-1">' +
              '    <div class="flex flex-wrap items-center gap-2.5 text-xs">' +
              '      <span class="chip ' + artChip + '">' + escapeHtml(art.category) + '</span>' +
              '      <time datetime="' + artDateIso + '" class="text-muted font-medium">' + artDateText + '</time>' +
              '    </div>' +
              '    <h3 class="mt-2.5 text-base sm:text-lg font-bold leading-snug">' +
              '      <a href="' + artHref + '" class="hover:text-sage-700 transition-colors">' + escapeHtml(art.title) + '</a>' +
              '    </h3>' +
              '    <p class="mt-1.5 text-sm text-muted">' + escapeHtml(art.excerpt) + '</p>' +
              '  </div>' +
              '</article>'
            );
          })
          .join('');

        var rightHtml = compactItems.length
          ? '<div class="lg:col-span-5 flex flex-col gap-6">' + rightCardsHtml + '</div>'
          : '';

        homeGrid.innerHTML = leftHtml + rightHtml;
        refreshIcons(homeGrid);
      } catch (err) {
        homeGrid.innerHTML =
          '<div class="lg:col-span-12 card p-8 text-center bg-cream/60" role="alert">' +
          '<p class="text-sm font-semibold text-ink">Gagal memuat berita terbaru.</p>' +
          '<p class="mt-1 text-xs text-muted">' + escapeHtml((err && err.message) || 'Terjadi gangguan koneksi ke server.') + '</p>' +
          '<button type="button" id="home-news-retry-btn" class="btn btn-secondary btn-sm mt-4 min-h-[44px]">Muat Ulang</button>' +
          '</div>';
        var retryBtn = document.getElementById('home-news-retry-btn');
        if (retryBtn) {
          retryBtn.addEventListener('click', loadHomeNews);
        }
      } finally {
        homeGrid.removeAttribute('aria-busy');
      }
    };

    loadHomeNews();
  }

  // Page 1: berita.html (featured + filter + search + pagination)
  var listRoot = document.getElementById('news-grid');
  if (listRoot) {
    var featuredRoot = document.getElementById('news-featured');
    var searchInput = document.getElementById('news-search');
    var catButtons = Array.prototype.slice.call(document.querySelectorAll('[data-news-category]'));
    var paginationRoot = document.getElementById('news-pagination');
    var emptyState = document.getElementById('news-empty');
    var resetBtn = document.getElementById('news-reset-btn');
    var countInfo = document.getElementById('news-count-info');

    var errorBanner = document.createElement('div');
    errorBanner.id = 'news-error';
    errorBanner.setAttribute('role', 'alert');
    errorBanner.className = 'card p-8 text-center bg-cream/60';
    errorBanner.hidden = true;
    if (listRoot.parentNode) {
      listRoot.parentNode.insertBefore(errorBanner, emptyState || listRoot.nextSibling);
    }

    var PER_PAGE = 4;
    var activeCategory = 'Semua';
    var searchQuery = '';
    var currentPage = 1;
    var requestSeq = 0;
    var featuredLoaded = false;
    var searchDebounceTimer = null;

    function renderFeaturedArticle(feat) {
      if (!featuredRoot) return;
      if (!feat) {
        featuredRoot.innerHTML = '';
        return;
      }

      var featHref = escapeHtml(safeArticleHref(feat.slug));
      var featChip = escapeHtml(safeChipClass(feat.chipClass));
      var featDateIso = escapeHtml(feat.publishedDate || '');
      var featDateText = escapeHtml(formatDateId(feat.publishedDate));

      featuredRoot.innerHTML =
        '<article class="card card-hover overflow-hidden grid grid-cols-1 lg:grid-cols-12">' +
        '  <a href="' + featHref + '" class="lg:col-span-6 block overflow-hidden">' +
        renderArticleMedia(feat, 'h-full', true) +
        '  </a>' +
        '  <div class="lg:col-span-6 p-6 sm:p-8 flex flex-col justify-between">' +
        '    <div>' +
        '      <div class="flex flex-wrap items-center gap-3 text-xs">' +
        '        <span class="chip ' + featChip + '">' + escapeHtml(feat.category) + '</span>' +
        '        <span class="chip chip-white">Artikel Pilihan</span>' +
        '        <time datetime="' + featDateIso + '" class="text-muted font-medium">' + featDateText + '</time>' +
        '      </div>' +
        '      <h2 class="mt-4 text-2xl sm:text-3xl font-bold leading-snug">' +
        '        <a href="' + featHref + '" class="hover:text-sage-700 transition-colors">' + escapeHtml(feat.title) + '</a>' +
        '      </h2>' +
        '      <p class="mt-3 text-sm sm:text-base text-muted">' + escapeHtml(feat.excerpt) + '</p>' +
        '    </div>' +
        '    <div class="mt-6 pt-4 border-t border-sage-100">' +
        '      <a href="' + featHref + '" class="inline-flex items-center min-h-[44px] text-sm font-semibold text-sage-700 underline underline-offset-4 decoration-sage-300 hover:text-ink">' +
        '        Buka artikel lengkap' +
        '      </a>' +
        '    </div>' +
        '  </div>' +
        '</article>';
      refreshIcons(featuredRoot);
    }

    function renderPagination(totalPages) {
      if (!paginationRoot) return;
      if (totalPages <= 1) {
        paginationRoot.innerHTML = '';
        return;
      }

      var buttonsHtml =
        '<button type="button" data-page-move="prev" ' +
        (currentPage === 1 ? 'disabled ' : '') +
        'class="btn btn-secondary btn-sm">Sebelumnya</button>';

      for (var p = 1; p <= totalPages; p++) {
        var isCur = p === currentPage;
        buttonsHtml +=
          '<button type="button" data-page-num="' +
          p +
          '" ' +
          (isCur ? 'aria-current="page" ' : '') +
          'class="w-11 h-11 rounded-full text-sm font-semibold border transition-colors ' +
          (isCur
            ? 'bg-sage-600 text-white border-sage-600'
            : 'bg-white text-ink border-sage-200 hover:bg-sage-50') +
          '">' +
          p +
          '</button>';
      }

      buttonsHtml +=
        '<button type="button" data-page-move="next" ' +
        (currentPage === totalPages ? 'disabled ' : '') +
        'class="btn btn-secondary btn-sm">Berikutnya</button>';

      paginationRoot.innerHTML = buttonsHtml;

      paginationRoot.querySelectorAll('[data-page-num]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          currentPage = Number(btn.getAttribute('data-page-num'));
          fetchNewsList();
        });
      });

      var prevB = paginationRoot.querySelector('[data-page-move="prev"]');
      var nextB = paginationRoot.querySelector('[data-page-move="next"]');
      if (prevB) {
        prevB.addEventListener('click', function () {
          if (currentPage > 1) {
            currentPage -= 1;
            fetchNewsList();
          }
        });
      }
      if (nextB) {
        nextB.addEventListener('click', function () {
          if (currentPage < totalPages) {
            currentPage += 1;
            fetchNewsList();
          }
        });
      }
    }

    async function fetchNewsList() {
      var seq = ++requestSeq;

      errorBanner.hidden = true;
      if (emptyState) emptyState.hidden = true;
      listRoot.hidden = false;
      listRoot.setAttribute('aria-busy', 'true');
      listRoot.innerHTML =
        '<div class="md:col-span-2 card p-8 text-center bg-cream/60 text-sm text-muted">Memuat daftar artikel berita...</div>';

      if (!featuredLoaded && featuredRoot) {
        featuredRoot.innerHTML =
          '<div class="card p-8 text-center bg-cream/60 text-sm text-muted">Memuat artikel pilihan...</div>';
      }

      if (countInfo) {
        countInfo.textContent = 'Memuat artikel...';
      }

      if (!window.ABA_API) {
        listRoot.removeAttribute('aria-busy');
        listRoot.hidden = true;
        errorBanner.hidden = false;
        errorBanner.innerHTML =
          '<p class="text-sm font-semibold text-ink">Layanan API tidak tersedia.</p>';
        return;
      }

      try {
        var params = {
          page: currentPage,
          limit: PER_PAGE,
        };
        if (activeCategory && activeCategory !== 'Semua') {
          params.category = activeCategory;
        }
        if (searchQuery.trim()) {
          params.search = searchQuery.trim();
        }
        if (!featuredLoaded) {
          params.includeFeatured = true;
        }

        var res = await window.ABA_API.getNews(params);
        if (seq !== requestSeq) return;

        var items = Array.isArray(res && res.data) ? res.data : [];
        var meta = (res && res.meta) || {};
        var total = typeof meta.total === 'number' ? meta.total : items.length;
        var totalPages = typeof meta.totalPages === 'number'
          ? meta.totalPages
          : (total === 0 ? 0 : Math.ceil(total / PER_PAGE));

        if (!featuredLoaded) {
          var feat = meta.featured || (items.length > 0 ? items[0] : null);
          renderFeaturedArticle(feat);
          featuredLoaded = true;
        }

        if (totalPages > 0 && currentPage > totalPages) {
          currentPage = totalPages;
          fetchNewsList();
          return;
        }

        if (countInfo) {
          countInfo.textContent = 'Menampilkan ' + total + ' artikel';
        }

        if (total === 0) {
          listRoot.innerHTML = '';
          listRoot.hidden = true;
          if (emptyState) emptyState.hidden = false;
          if (paginationRoot) paginationRoot.innerHTML = '';
          refreshIcons();
          return;
        }

        listRoot.hidden = false;
        if (emptyState) emptyState.hidden = true;

        listRoot.innerHTML = items
          .map(function (art) {
            var artHref = escapeHtml(safeArticleHref(art.slug));
            var artChip = escapeHtml(safeChipClass(art.chipClass));
            var artDateIso = escapeHtml(art.publishedDate || '');
            var artDateText = escapeHtml(formatDateId(art.publishedDate));

            return (
              '<article class="card card-hover overflow-hidden flex flex-col">' +
              '  <a href="' + artHref + '" class="block overflow-hidden">' +
              renderArticleMedia(art) +
              '  </a>' +
              '  <div class="p-6 flex-1 flex flex-col justify-between">' +
              '    <div>' +
              '      <div class="flex flex-wrap items-center gap-2.5 text-xs">' +
              '        <span class="chip ' + artChip + '">' + escapeHtml(art.category) + '</span>' +
              '        <time datetime="' + artDateIso + '" class="text-muted font-medium">' + artDateText + '</time>' +
              '      </div>' +
              '      <h3 class="mt-3 text-lg font-bold leading-snug">' +
              '        <a href="' + artHref + '" class="hover:text-sage-700 transition-colors">' + escapeHtml(art.title) + '</a>' +
              '      </h3>' +
              '      <p class="mt-2 text-sm text-muted">' + escapeHtml(art.excerpt) + '</p>' +
              '    </div>' +
              '    <div class="mt-5 pt-4 border-t border-sage-100">' +
              '      <a href="' + artHref + '" class="inline-flex items-center min-h-[44px] text-sm font-semibold text-sage-700 underline underline-offset-4 decoration-sage-300 hover:text-ink">' +
              '        Buka berita' +
              '      </a>' +
              '    </div>' +
              '  </div>' +
              '</article>'
            );
          })
          .join('');

        renderPagination(totalPages);
        refreshIcons();
      } catch (err) {
        if (seq !== requestSeq) return;

        if (!featuredLoaded && featuredRoot) {
          featuredRoot.innerHTML = '';
        }
        listRoot.innerHTML = '';
        listRoot.hidden = true;
        if (emptyState) emptyState.hidden = true;
        if (paginationRoot) paginationRoot.innerHTML = '';
        if (countInfo) {
          countInfo.textContent = 'Gagal memuat artikel';
        }

        errorBanner.hidden = false;
        errorBanner.innerHTML =
          '<i data-lucide="alert-triangle" class="w-10 h-10 mx-auto text-sage-600" aria-hidden="true"></i>' +
          '<h3 class="mt-4">Gagal memuat berita</h3>' +
          '<p class="mt-1.5 text-sm text-muted">' + escapeHtml((err && err.message) || 'Terjadi gangguan saat mengambil data berita.') + '</p>' +
          '<button type="button" id="news-retry-btn" class="btn btn-primary btn-sm mt-5 min-h-[44px]">Muat Ulang</button>';
        var retryBtn = document.getElementById('news-retry-btn');
        if (retryBtn) {
          retryBtn.addEventListener('click', fetchNewsList);
        }
        refreshIcons(errorBanner);
      } finally {
        if (seq === requestSeq) {
          listRoot.removeAttribute('aria-busy');
        }
      }
    }

    catButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        if (searchDebounceTimer) {
          clearTimeout(searchDebounceTimer);
          searchDebounceTimer = null;
        }
        if (searchInput) {
          searchQuery = searchInput.value;
        }
        activeCategory = btn.getAttribute('data-news-category') || 'Semua';
        currentPage = 1;
        catButtons.forEach(function (b) {
          var active = b === btn;
          b.setAttribute('aria-pressed', String(active));
          b.classList.toggle('btn-primary', active);
          b.classList.toggle('btn-secondary', !active);
        });
        fetchNewsList();
      });
    });

    if (searchInput) {
      searchInput.addEventListener('input', function () {
        if (searchDebounceTimer) {
          clearTimeout(searchDebounceTimer);
        }
        searchDebounceTimer = setTimeout(function () {
          searchDebounceTimer = null;
          searchQuery = searchInput.value;
          currentPage = 1;
          fetchNewsList();
        }, 250);
      });
    }

    if (resetBtn) {
      resetBtn.addEventListener('click', function () {
        if (searchDebounceTimer) {
          clearTimeout(searchDebounceTimer);
          searchDebounceTimer = null;
        }
        activeCategory = 'Semua';
        searchQuery = '';
        currentPage = 1;
        if (searchInput) searchInput.value = '';
        catButtons.forEach(function (b) {
          var active = b.getAttribute('data-news-category') === 'Semua';
          b.setAttribute('aria-pressed', String(active));
          b.classList.toggle('btn-primary', active);
          b.classList.toggle('btn-secondary', !active);
        });
        fetchNewsList();
      });
    }

    fetchNewsList();
  }

  // Page 2: detail-berita.html
  var detailTitle = document.getElementById('detail-title');
  if (detailTitle) {
    var detailBreadcrumb = document.getElementById('detail-breadcrumb');
    var detailCategory = document.getElementById('detail-category');
    var detailDate = document.getElementById('detail-date');
    var detailAuthor = document.getElementById('detail-author');
    var detailMedia = document.getElementById('detail-media');
    var detailBody = document.getElementById('detail-body');
    var relatedRoot = document.getElementById('detail-related');

    function setDetailLoadingState() {
      detailTitle.textContent = 'Memuat artikel...';
      if (detailBreadcrumb) detailBreadcrumb.textContent = 'Memuat...';
      if (detailCategory) {
        detailCategory.textContent = 'Berita';
        detailCategory.className = 'chip chip-sage';
      }
      if (detailDate) {
        detailDate.textContent = '';
        detailDate.removeAttribute('datetime');
      }
      if (detailAuthor) detailAuthor.textContent = '';
      if (detailMedia) {
        detailMedia.hidden = false;
        detailMedia.innerHTML =
          '<div class="w-full aspect-[4/3] bg-cream flex items-center justify-center p-8 text-sm text-muted">Memuat media artikel...</div>';
      }
      if (detailBody) {
        detailBody.innerHTML = '<p class="text-base text-muted">Memuat isi artikel berita...</p>';
      }
      if (relatedRoot) {
        relatedRoot.innerHTML = '';
      }
    }

    function renderDetailNotFound() {
      document.title = 'Artikel Tidak Ditemukan | Berita Bustanul Athfal Aisyiyah Pacitan';
      detailTitle.textContent = 'Artikel berita tidak ditemukan';
      if (detailBreadcrumb) detailBreadcrumb.textContent = 'Artikel tidak ditemukan';
      if (detailCategory) {
        detailCategory.textContent = 'Info';
        detailCategory.className = 'chip chip-white';
      }
      if (detailDate) {
        detailDate.textContent = '';
        detailDate.removeAttribute('datetime');
      }
      if (detailAuthor) detailAuthor.textContent = '';
      if (detailMedia) {
        detailMedia.innerHTML = '';
        detailMedia.hidden = true;
      }
      if (detailBody) {
        detailBody.innerHTML =
          '<div class="card p-8 bg-cream/60 text-center">' +
          '<p class="text-base font-semibold text-ink">Maaf, artikel yang Anda cari tidak tersedia atau belum dipublikasikan.</p>' +
          '<p class="mt-2 text-sm text-muted">Silakan kembali ke halaman daftar berita untuk melihat kabar sekolah terbaru.</p>' +
          '<a href="berita.html" class="btn btn-primary btn-sm mt-5 min-h-[44px]">Lihat Daftar Berita</a>' +
          '</div>';
      }
      if (relatedRoot) {
        relatedRoot.innerHTML = '';
      }
      refreshIcons();
    }

    function renderDetailError(err) {
      detailTitle.textContent = 'Gagal memuat artikel berita';
      if (detailBreadcrumb) detailBreadcrumb.textContent = 'Gagal memuat';
      if (detailMedia) {
        detailMedia.innerHTML = '';
        detailMedia.hidden = true;
      }
      if (detailBody) {
        detailBody.innerHTML =
          '<div class="card p-8 bg-cream/60 text-center" role="alert">' +
          '<p class="text-base font-semibold text-ink">Tidak dapat memuat isi artikel saat ini.</p>' +
          '<p class="mt-2 text-sm text-muted">' + escapeHtml((err && err.message) || 'Terjadi gangguan jaringan ke server.') + '</p>' +
          '<button type="button" id="detail-retry-btn" class="btn btn-primary btn-sm mt-5 min-h-[44px]">Muat Ulang</button>' +
          '</div>';
        var retryBtn = document.getElementById('detail-retry-btn');
        if (retryBtn) {
          retryBtn.addEventListener('click', loadDetail);
        }
      }
      refreshIcons();
    }

    async function loadDetail() {
      setDetailLoadingState();

      if (!window.ABA_API) {
        renderDetailError({ message: 'Layanan API belum tersedia.' });
        return;
      }

      try {
        var params = new URLSearchParams(window.location.search);
        var slug = (params.get('slug') || '').trim();

        if (!slug) {
          var latestRes = await window.ABA_API.getNews({ limit: 1 });
          var latestItems = Array.isArray(latestRes && latestRes.data) ? latestRes.data : [];
          if (latestItems.length === 0 || !latestItems[0].slug) {
            renderDetailNotFound();
            return;
          }
          slug = latestItems[0].slug;
        }

        var detailRes = await window.ABA_API.getNewsBySlug(slug);
        var data = (detailRes && detailRes.data) || {};
        var article = data.article;
        var related = Array.isArray(data.related) ? data.related : [];

        if (!article) {
          renderDetailNotFound();
          return;
        }

        document.title = article.title + ' | Berita Bustanul Athfal Aisyiyah Pacitan';

        detailTitle.textContent = article.title;
        if (detailBreadcrumb) detailBreadcrumb.textContent = article.title;
        if (detailCategory) {
          detailCategory.textContent = article.category;
          detailCategory.className = 'chip ' + safeChipClass(article.chipClass);
        }
        if (detailDate) {
          detailDate.textContent = formatDateId(article.publishedDate);
          detailDate.setAttribute('datetime', String(article.publishedDate || ''));
        }
        if (detailAuthor) {
          detailAuthor.textContent = article.authorName || 'Tim Publikasi Bustanul Athfal Aisyiyah Pacitan';
        }

        if (detailMedia) {
          detailMedia.hidden = false;
          var imgUrl = safeImageUrl(article.imageUrl);
          if (imgUrl) {
            detailMedia.innerHTML =
              '<img src="' +
              escapeHtml(imgUrl) +
              '" alt="' +
              escapeHtml(article.imageAlt || article.title) +
              '" width="1200" height="896" class="w-full aspect-[4/3] object-cover">';
          } else {
            detailMedia.innerHTML =
              '<div class="w-full aspect-[4/3] bg-cream flex flex-col items-center justify-center p-8 text-center">' +
              '<i data-lucide="image" class="w-10 h-10 text-sage-600" aria-hidden="true"></i>' +
              '<p class="mt-3 text-sm font-semibold text-ink">' + escapeHtml(article.placeholderLabel || 'Foto Kegiatan') + '</p>' +
              '</div>';
          }
        }

        if (detailBody) {
          var paragraphs = Array.isArray(article.paragraphs) ? article.paragraphs : [];
          detailBody.innerHTML = paragraphs
            .map(function (p) {
              return '<p class="text-base sm:text-lg text-ink/90 leading-relaxed">' + escapeHtml(p) + '</p>';
            })
            .join('');
        }

        if (relatedRoot) {
          if (related.length === 0) {
            relatedRoot.innerHTML =
              '<p class="text-sm text-muted md:col-span-3">Belum ada berita terkait lainnya.</p>';
          } else {
            relatedRoot.innerHTML = related
              .map(function (rel) {
                var relHref = escapeHtml(safeArticleHref(rel.slug));
                var relChip = escapeHtml(safeChipClass(rel.chipClass));
                var relDateIso = escapeHtml(rel.publishedDate || '');
                var relDateText = escapeHtml(formatDateId(rel.publishedDate));

                return (
                  '<article class="card card-hover overflow-hidden flex flex-col">' +
                  '  <a href="' + relHref + '" class="block overflow-hidden">' +
                  renderArticleMedia(rel) +
                  '  </a>' +
                  '  <div class="p-5">' +
                  '    <div class="flex items-center gap-2 text-xs">' +
                  '      <span class="chip ' + relChip + '">' + escapeHtml(rel.category) + '</span>' +
                  '      <time datetime="' + relDateIso + '" class="text-muted">' + relDateText + '</time>' +
                  '    </div>' +
                  '    <h3 class="mt-2.5 text-base font-bold leading-snug">' +
                  '      <a href="' + relHref + '" class="hover:text-sage-700 transition-colors">' + escapeHtml(rel.title) + '</a>' +
                  '    </h3>' +
                  '  </div>' +
                  '</article>'
                );
              })
              .join('');
          }
        }

        refreshIcons();
      } catch (err) {
        if (err && (err.status === 404 || err.status === 400)) {
          renderDetailNotFound();
        } else {
          renderDetailError(err);
        }
      }
    }

    loadDetail();
  }
})();
