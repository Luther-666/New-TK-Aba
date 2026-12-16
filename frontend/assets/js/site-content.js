(function () {
  'use strict';

  var ALLOWED_ICONS = ['trees', 'school', 'book-open', 'sparkles', 'building-2', 'sun', 'heart'];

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

  function safeIconName(name) {
    return ALLOWED_ICONS.indexOf(name) !== -1 ? name : 'trees';
  }

  function refreshIcons(node) {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      if (node) {
        window.lucide.createIcons({ nodes: [node] });
      } else {
        window.lucide.createIcons();
      }
    }
  }

  function renderHeroHeadingHtml(headingText) {
    var trimmed = String(headingText || '').trim();
    if (!trimmed) return '';
    var escaped = escapeHtml(trimmed);
    var hasSlogan =
      /\bbisa\b/i.test(trimmed) &&
      /\bhebat\b/i.test(trimmed) &&
      /\bgembira\b/i.test(trimmed);
    if (!hasSlogan) {
      return escaped;
    }
    return escaped.replace(
      /\b(Siap\s+Bersekolah\.?|Bisa,?|Hebat,?|Gembira,?)/gi,
      function (match) {
        var lower = match.toLowerCase();
        if (lower.indexOf('bisa') === 0) return '<span class="slogan-bisa">' + match + '</span>';
        if (lower.indexOf('hebat') === 0) return '<span class="slogan-hebat">' + match + '</span>';
        if (lower.indexOf('gembira') === 0) return '<span class="slogan-gembira">' + match + '</span>';
        if (lower.indexOf('siap') === 0) return '<span class="slogan-siap">' + match + '</span>';
        return match;
      }
    );
  }

  function renderHeroSection(hero, heroSlides) {
    var headingEl = document.getElementById('hero-heading');
    var subtitleEl = document.getElementById('hero-subtitle');
    var primaryCtaEl = document.getElementById('hero-cta-primary');
    var secondaryCtaEl = document.getElementById('hero-cta-secondary');
    var infoLineEl = document.getElementById('hero-info-line');
    var stackEl = document.getElementById('hero-bg-stack');

    if (hero) {
      if (headingEl && hero.heading) headingEl.innerHTML = renderHeroHeadingHtml(hero.heading);
      if (subtitleEl && hero.subtitle) subtitleEl.textContent = hero.subtitle;
      if (primaryCtaEl && hero.primaryCtaLabel) primaryCtaEl.textContent = hero.primaryCtaLabel;
      if (secondaryCtaEl && hero.secondaryCtaLabel) secondaryCtaEl.textContent = hero.secondaryCtaLabel;
      if (infoLineEl && hero.infoLine) infoLineEl.textContent = hero.infoLine;
    }

    if (stackEl && Array.isArray(heroSlides) && heroSlides.length > 0) {
      var validSlides = heroSlides.filter(function (s) {
        return s && safeImageUrl(s.imageUrl);
      });

      if (validSlides.length > 0) {
        var slidesHtml = validSlides
          .map(function (slide, idx) {
            var imgUrl = escapeHtml(safeImageUrl(slide.imageUrl));
            var alt = escapeHtml(slide.altText || 'Sorotan Bustanul Athfal Aisyiyah Pacitan');
            var loadAttr = idx === 0 ? 'fetchpriority="high"' : 'decoding="async"';
            var activeClass = idx === 0 ? ' is-active' : '';
            return (
              '<img data-hero-bg src="' +
              imgUrl +
              '" alt="' +
              alt +
              '" width="1200" height="896" ' +
              loadAttr +
              ' class="hero-bg-img' +
              activeClass +
              '">'
            );
          })
          .join('');

        stackEl.innerHTML = slidesHtml + '<div class="hero-bg-scrim"></div>';

        if (window.ABA && typeof window.ABA.refreshHeroCarousel === 'function') {
          window.ABA.refreshHeroCarousel();
        }
      }
    }
  }

  function renderHomePrincipal(principal) {
    if (!principal) return;
    var photoSlot = document.getElementById('principal-photo-slot');
    var headingEl = document.getElementById('principal-heading');
    var salutationEl = document.getElementById('principal-salutation');
    var bodyEl = document.getElementById('principal-body');
    var nameEl = document.getElementById('principal-name');
    var roleEl = document.getElementById('principal-role');

    if (headingEl && principal.heading) headingEl.textContent = principal.heading;
    if (salutationEl && principal.salutation) salutationEl.textContent = principal.salutation;
    if (nameEl && principal.name) nameEl.textContent = principal.name;
    if (roleEl && principal.role) roleEl.textContent = principal.role;

    if (bodyEl && Array.isArray(principal.paragraphs) && principal.paragraphs.length > 0) {
      bodyEl.innerHTML = principal.paragraphs
        .map(function (p) {
          return '<p class="mt-4 text-muted">' + escapeHtml(p) + '</p>';
        })
        .join('');
    }

    if (photoSlot) {
      var imgUrl = safeImageUrl(principal.photoUrl);
      if (imgUrl) {
        var alt = escapeHtml(principal.photoAlt || principal.name || 'Foto Kepala Sekolah');
        photoSlot.innerHTML =
          '<div class="aspect-[4/5] max-w-sm mx-auto rounded-lg overflow-hidden border border-sage-200 bg-cream shadow-soft">' +
          '<img src="' +
          escapeHtml(imgUrl) +
          '" alt="' +
          alt +
          '" width="800" height="1000" loading="lazy" decoding="async" class="w-full h-full object-cover">' +
          '</div>';
      } else {
        photoSlot.innerHTML =
          '<div class="aspect-[4/5] max-w-sm mx-auto rounded-lg bg-cream border border-sage-200 p-8 flex flex-col items-center justify-center text-center">' +
          '<div class="w-20 h-20 rounded-full bg-white border border-sage-200 flex items-center justify-center text-sage-600">' +
          '<i data-lucide="user-round" class="w-9 h-9" aria-hidden="true"></i>' +
          '</div>' +
          '<p class="mt-5 font-display font-bold text-lg text-ink">' +
          escapeHtml(principal.name || 'Pimpinan Sekolah') +
          '</p>' +
          '<p class="mt-1.5 text-sm text-muted max-w-xs">' +
          escapeHtml(principal.role || 'Kepala Bustanul Athfal Aisyiyah Pacitan') +
          '</p>' +
          '</div>';
        refreshIcons(photoSlot);
      }
    }
  }

  function renderProfilePrincipal(principal) {
    if (!principal) return;
    var cardEl = document.getElementById('profil-principal-card');
    if (!cardEl) return;

    var imgUrl = safeImageUrl(principal.photoUrl);
    var avatarHtml = imgUrl
      ? '<img src="' +
        escapeHtml(imgUrl) +
        '" alt="' +
        escapeHtml(principal.photoAlt || principal.name || 'Foto Kepala Sekolah') +
        '" width="192" height="192" loading="lazy" decoding="async" class="w-24 h-24 rounded-full object-cover border border-sage-200">'
      : '<div class="w-24 h-24 rounded-full bg-cream border border-sage-200 flex items-center justify-center text-sage-600">' +
        '<i data-lucide="user-round" class="w-10 h-10" aria-hidden="true"></i>' +
        '</div>';

    var summaryText =
      (Array.isArray(principal.paragraphs) && principal.paragraphs[0]) ||
      'Memimpin pengelolaan pembelajaran Kurikulum Merdeka, pembinaan nilai keislaman, serta koordinasi layanan wali murid bersama tim pendidik.';

    cardEl.innerHTML =
      avatarHtml +
      '<h3 class="mt-4">' +
      escapeHtml(principal.name || 'Pimpinan Sekolah') +
      '</h3>' +
      '<p class="text-xs font-semibold text-sage-700 mt-1">' +
      escapeHtml(principal.role || 'Kepala Bustanul Athfal Aisyiyah Pacitan') +
      '</p>' +
      '<p class="mt-3 text-sm text-muted">' +
      escapeHtml(summaryText) +
      '</p>';

    refreshIcons(cardEl);
  }

  function renderFacilityCard(item, variant) {
    var imgUrl = safeImageUrl(item.imageUrl);
    var title = escapeHtml(item.title || 'Fasilitas Sekolah');
    var desc = escapeHtml(item.description || '');
    var alt = escapeHtml(item.imageAlt || item.title || 'Fasilitas Sekolah');
    var icon = safeIconName(item.placeholderIcon);
    var isHome = variant === 'home';

    var mediaHtml = imgUrl
      ? '<img src="' +
        escapeHtml(imgUrl) +
        '" alt="' +
        alt +
        '" width="1200" height="896" loading="lazy" decoding="async" class="w-full aspect-[4/3] object-cover">'
      : '<div class="w-full aspect-[4/3] bg-cream border-b border-sage-100 flex flex-col items-center justify-center p-6 text-center">' +
        '<span class="w-12 h-12 rounded-full bg-white border border-sage-200 text-sage-600 flex items-center justify-center">' +
        '<i data-lucide="' +
        icon +
        '" class="w-6 h-6" aria-hidden="true"></i>' +
        '</span>' +
        '<p class="mt-3 text-sm font-semibold text-ink">' +
        title +
        '</p>' +
        '<p class="mt-1 text-xs text-muted max-w-[14rem]">' +
        desc +
        '</p>' +
        '</div>';

    var cardClass = isHome ? 'facility-slide card overflow-hidden' : 'card overflow-hidden';
    var headingTag = isHome ? '<h3>' + title + '</h3>' : '<h3 class="text-base">' + title + '</h3>';

    return (
      '<article class="' +
      cardClass +
      '">' +
      mediaHtml +
      '<div class="p-5">' +
      headingTag +
      '<p class="mt-1.5 text-sm text-muted">' +
      desc +
      '</p>' +
      '</div>' +
      '</article>'
    );
  }

  function renderFacilities(facilities) {
    if (!Array.isArray(facilities) || facilities.length === 0) return;

    var homeTrack = document.getElementById('facilities-track');
    if (homeTrack) {
      homeTrack.innerHTML = facilities
        .map(function (item) {
          return renderFacilityCard(item, 'home');
        })
        .join('');
      refreshIcons(homeTrack);
      if (window.ABA && typeof window.ABA.refreshFacilitiesSlider === 'function') {
        window.ABA.refreshFacilitiesSlider();
      }
    }

    var profileGrid = document.getElementById('profil-facilities-grid');
    if (profileGrid) {
      profileGrid.innerHTML = facilities
        .map(function (item) {
          return renderFacilityCard(item, 'profile');
        })
        .join('');
      refreshIcons(profileGrid);
    }
  }

  function categoryBadgeLabel(category) {
    var map = {
      keagamaan: 'Kegiatan Keagamaan',
      belajar: 'Kegiatan Belajar',
      kreativitas: 'Kreativitas Anak',
      fasilitas: 'Fasilitas Sekolah',
      kegiatan: 'Kegiatan Sekolah',
      ekstrakurikuler: 'Ekstrakurikuler',
      prestasi: 'Prestasi Siswa',
      parenting: 'Parenting Class'
    };
    var key = String(category || '').trim().toLowerCase();
    if (map[key]) return map[key];
    var formatted = key
      .split('-')
      .filter(Boolean)
      .map(function (part) {
        return part.charAt(0).toUpperCase() + part.slice(1);
      })
      .join(' ');
    return formatted || 'Kegiatan Sekolah';
  }

  function renderHomeActivities(activities) {
    var grid = document.getElementById('home-activities-grid');
    if (!grid || !Array.isArray(activities) || activities.length === 0) return;

    var valid = activities.filter(function (item) {
      return item && safeImageUrl(item.imageUrl);
    });
    if (valid.length === 0) return;

    var html = valid
      .slice(0, 5)
      .map(function (item, idx) {
        var imgUrl = escapeHtml(safeImageUrl(item.imageUrl));
        var title = escapeHtml(item.title || 'Dokumentasi Kegiatan');
        var alt = escapeHtml(item.imageAlt || item.title || 'Dokumentasi Kegiatan');

        if (idx === 0) {
          var badge = escapeHtml(item.homeBadge || categoryBadgeLabel(item.category));
          var summary = escapeHtml(item.caption || item.shortDescription || '');
          return (
            '<figure class="sm:col-span-2 md:col-span-2 md:row-span-2 relative rounded-lg overflow-hidden group">' +
            '<img src="' +
            imgUrl +
            '" alt="' +
            alt +
            '" width="1200" height="896" loading="lazy" decoding="async" class="w-full h-full min-h-[280px] aspect-[4/3] md:aspect-auto object-cover transition-transform duration-300 group-hover:scale-[1.03]">' +
            '<figcaption class="activity-overlay absolute inset-0 flex flex-col justify-end p-6">' +
            '<span class="chip chip-sun self-start">' +
            badge +
            '</span>' +
            '<h3 class="mt-2.5 text-xl font-bold text-white">' +
            title +
            '</h3>' +
            (summary ? '<p class="mt-1 text-sm text-white/90">' + summary + '</p>' : '') +
            '</figcaption>' +
            '</figure>'
          );
        }

        return (
          '<figure class="relative rounded-md overflow-hidden group">' +
          '<img src="' +
          imgUrl +
          '" alt="' +
          alt +
          '" width="1200" height="896" loading="lazy" decoding="async" class="w-full aspect-[4/3] object-cover transition-transform duration-300 group-hover:scale-[1.03]">' +
          '<figcaption class="activity-overlay absolute inset-0 flex flex-col justify-end p-4">' +
          '<h3 class="text-base font-bold text-white">' +
          title +
          '</h3>' +
          '</figcaption>' +
          '</figure>'
        );
      })
      .join('');

    grid.innerHTML = html;
  }

  function renderHallwaySection(hallway) {
    if (!hallway) return;

    var titleEls = document.querySelectorAll('[data-hallway-title]');
    var subtitleEls = document.querySelectorAll('[data-hallway-subtitle]');
    var photoSlots = document.querySelectorAll('[data-hallway-photo-slot]');
    var roomsGrids = document.querySelectorAll('[data-hallway-rooms-grid]');

    titleEls.forEach(function (el) {
      if (hallway.title) el.textContent = hallway.title;
    });
    subtitleEls.forEach(function (el) {
      if (hallway.subtitle) el.textContent = hallway.subtitle;
    });

    var imgUrl = safeImageUrl(hallway.photoUrl);
    photoSlots.forEach(function (slot) {
      if (imgUrl) {
        var alt = escapeHtml(hallway.photoAlt || hallway.title || 'Foto Lorong Sekolah');
        slot.innerHTML =
          '<img src="' +
          escapeHtml(imgUrl) +
          '" alt="' +
          alt +
          '" width="1200" height="800" loading="lazy" decoding="async" class="w-full h-full object-cover">';
      } else {
        slot.innerHTML =
          '<div class="w-full h-full min-h-[260px] bg-gradient-to-br from-peach/70 via-sun-soft/55 to-sage-100/80 p-8 flex flex-col items-center justify-center text-center">' +
          '<span class="w-16 h-16 rounded-2xl bg-white border border-sage-200 shadow-soft text-sage-700 flex items-center justify-center">' +
          '<i data-lucide="camera" class="w-8 h-8" aria-hidden="true"></i>' +
          '</span>' +
          '<span class="mt-4 chip chip-white">Slot Foto Asli Sekolah</span>' +
          '<p class="mt-3 font-display font-bold text-lg text-ink">Foto Lorong Sekolah Siap Ditampilkan</p>' +
          '<p class="mt-1.5 text-sm text-muted max-w-md">Dokumentasi asli lorong dan lingkungan sekolah akan tampil di sini segera setelah diunggah melalui Panel Admin sekolah.</p>' +
          '</div>';
        refreshIcons(slot);
      }
    });

    if (Array.isArray(hallway.rooms) && hallway.rooms.length > 0) {
      var chipClasses = ['chip-sun', 'chip-sage', 'chip-peach'];
      var iconNames = ['door-open', 'sparkles', 'book-open', 'trees', 'building-2', 'school'];
      var roomsHtml = hallway.rooms
        .map(function (room, idx) {
          var chipClass = chipClasses[idx % chipClasses.length];
          var iconName = iconNames[idx % iconNames.length];
          return (
            '<article class="card card-hover p-5 flex flex-col justify-between">' +
            '  <div>' +
            '    <div class="flex items-center justify-between gap-2">' +
            '      <span class="w-10 h-10 rounded-sm bg-sage-50 border border-sage-200 text-sage-700 flex items-center justify-center shrink-0">' +
            '        <i data-lucide="' +
            iconName +
            '" class="w-5 h-5" aria-hidden="true"></i>' +
            '      </span>' +
            (room.tag
              ? '<span class="chip ' + chipClass + '">' + escapeHtml(room.tag) + '</span>'
              : '') +
            '    </div>' +
            '    <h3 class="mt-4 text-base font-bold text-ink">' +
            escapeHtml(room.name) +
            '</h3>' +
            '    <p class="mt-1.5 text-sm text-muted">' +
            escapeHtml(room.description) +
            '</p>' +
            '  </div>' +
            '</article>'
          );
        })
        .join('');

      roomsGrids.forEach(function (grid) {
        grid.innerHTML = roomsHtml;
        refreshIcons(grid);
      });
    }
  }

  function renderAchievementsPage(achievements) {
    var grid = document.getElementById('prestasi-grid');
    var emptyEl = document.getElementById('prestasi-empty');
    var countEl = document.getElementById('prestasi-count');
    if (!grid) return;

    var list = Array.isArray(achievements) ? achievements : [];
    if (countEl) {
      countEl.textContent =
        list.length > 0
          ? 'Menampilkan ' + list.length + ' dokumentasi prestasi sekolah'
          : 'Menunggu dokumentasi prestasi resmi sekolah';
    }

    if (list.length === 0) {
      grid.innerHTML = '';
      grid.hidden = true;
      if (emptyEl) emptyEl.hidden = false;
      return;
    }

    if (emptyEl) emptyEl.hidden = true;
    grid.hidden = false;
    grid.innerHTML = list
      .map(function (item) {
        var imgUrl = safeImageUrl(item.imageUrl);
        var title = escapeHtml(item.title || 'Prestasi Sekolah');
        var desc = escapeHtml(item.description || '');
        var year = escapeHtml(item.achievementYear || '');
        var category = escapeHtml(item.category || 'Prestasi Sekolah');
        var alt = escapeHtml(item.imageAlt || item.title || 'Dokumentasi prestasi sekolah');

        var mediaHtml = imgUrl
          ? '<img src="' +
            escapeHtml(imgUrl) +
            '" alt="' +
            alt +
            '" width="1200" height="896" loading="lazy" decoding="async" class="w-full aspect-[4/3] object-cover">'
          : '<div class="w-full aspect-[4/3] bg-gradient-to-br from-sun-soft/70 via-cream to-sage-100/70 border-b border-sage-100 flex flex-col items-center justify-center p-6 text-center">' +
            '<span class="w-14 h-14 rounded-2xl bg-white border border-sage-200 text-accent-600 flex items-center justify-center shadow-soft">' +
            '<i data-lucide="trophy" class="w-7 h-7" aria-hidden="true"></i>' +
            '</span>' +
            '<span class="mt-3 text-xs font-semibold text-sage-800">Dokumentasi Penghargaan</span>' +
            '</div>';

        return (
          '<article class="card card-hover overflow-hidden flex flex-col">' +
          mediaHtml +
          '<div class="p-6 flex-1 flex flex-col justify-between">' +
          '  <div>' +
          '    <div class="flex flex-wrap items-center justify-between gap-2">' +
          '      <span class="chip chip-sun">' +
          category +
          '</span>' +
          '      <span class="chip chip-sage">' +
          year +
          '</span>' +
          '    </div>' +
          '    <h3 class="mt-3.5 text-lg font-bold text-ink">' +
          title +
          '</h3>' +
          '    <p class="mt-2 text-sm text-muted">' +
          desc +
          '</p>' +
          '  </div>' +
          '</div>' +
          '</article>'
        );
      })
      .join('');

    refreshIcons(grid);
  }

  function renderAboutSection(about) {
    if (!about) return;
    var primaryImg = document.getElementById('about-photo-primary');
    var secondaryImg = document.getElementById('about-photo-secondary');
    var headingEl = document.getElementById('about-heading');
    var descEl = document.getElementById('about-description');
    var highlightsEl = document.getElementById('about-highlights');
    var ctaEl = document.getElementById('about-cta');

    if (primaryImg) {
      var url1 = safeImageUrl(about.primaryPhotoUrl);
      if (url1) primaryImg.src = url1;
      if (about.primaryPhotoAlt) primaryImg.alt = about.primaryPhotoAlt;
    }
    if (secondaryImg) {
      var url2 = safeImageUrl(about.secondaryPhotoUrl);
      if (url2) secondaryImg.src = url2;
      if (about.secondaryPhotoAlt) secondaryImg.alt = about.secondaryPhotoAlt;
    }
    if (headingEl && about.heading) headingEl.textContent = about.heading;
    if (descEl && about.description) descEl.textContent = about.description;
    if (ctaEl && about.ctaLabel) ctaEl.textContent = about.ctaLabel;

    if (highlightsEl && Array.isArray(about.highlights) && about.highlights.length > 0) {
      highlightsEl.innerHTML = about.highlights
        .map(function (item, idx) {
          var num = idx + 1 < 10 ? '0' + (idx + 1) : String(idx + 1);
          return (
            '<div class="py-4 flex items-start gap-4">' +
            '<span class="font-display font-extrabold text-sm text-sage-700 mt-0.5 shrink-0">' +
            num +
            '</span>' +
            '<div>' +
            '<h3 class="text-base font-bold">' +
            escapeHtml(item.title || '') +
            '</h3>' +
            '<p class="mt-1 text-sm text-muted">' +
            escapeHtml(item.description || '') +
            '</p>' +
            '</div>' +
            '</div>'
          );
        })
        .join('');
    }
  }

  function renderFeaturedPrograms(featured) {
    if (!featured) return;
    var headingEls = document.querySelectorAll('[data-featured-programs-heading]');
    var subtitleEls = document.querySelectorAll('[data-featured-programs-subtitle]');
    var grids = document.querySelectorAll('[data-featured-programs-grid]');

    if (!headingEls.length && !subtitleEls.length && !grids.length) return;

    headingEls.forEach(function (el) {
      if (featured.heading) el.textContent = featured.heading;
    });
    subtitleEls.forEach(function (el) {
      if (featured.subtitle) el.textContent = featured.subtitle;
    });

    if (!Array.isArray(featured.programs) || featured.programs.length === 0) return;

    var themeMap = {
      sage: {
        border: 'border-sage-200/90',
        mediaBg: 'bg-sage-50',
        chip: 'chip-sage',
        iconBg: 'bg-sage-100 text-sage-700',
        tagline: 'text-sage-700',
        badgeIcon: 'flask-conical',
        cardIcon: 'sprout',
        footerChip: 'chip-sun'
      },
      peach: {
        border: 'border-sun/90',
        mediaBg: 'bg-peach/40',
        chip: 'chip-peach',
        iconBg: 'bg-peach text-accent-700',
        tagline: 'text-accent-700',
        badgeIcon: 'book-heart',
        cardIcon: 'sparkles',
        footerChip: 'chip-sage'
      },
      sun: {
        border: 'border-sun/90',
        mediaBg: 'bg-sun-soft/60',
        chip: 'chip-sun',
        iconBg: 'bg-sun-soft text-ink',
        tagline: 'text-sage-800',
        badgeIcon: 'star',
        cardIcon: 'sun',
        footerChip: 'chip-peach'
      }
    };

    grids.forEach(function (grid) {
      var variant = grid.getAttribute('data-featured-programs-grid') || 'home';
      grid.innerHTML = featured.programs
        .map(function (prog, idx) {
          var style = themeMap[prog.theme] || (idx % 2 === 0 ? themeMap.sage : themeMap.peach);
          var imgUrl = safeImageUrl(prog.imageUrl);
          var title = escapeHtml(prog.title || 'Program Unggulan');
          var badge = escapeHtml(prog.badge || title);
          var tagline = escapeHtml(prog.tagline || '');
          var alt = escapeHtml(prog.imageAlt || prog.title || 'Foto Program Unggulan');
          var footerTag = escapeHtml(prog.footerTag || 'Program Unggulan');
          var points = Array.isArray(prog.points) ? prog.points : [];

          var pointsHtml = points
            .map(function (pt, pIdx) {
              var checkColor = pIdx % 2 === 0 ? 'text-sage-600' : 'text-accent-600';
              return (
                '<li class="flex items-start gap-2.5">' +
                '<i data-lucide="check-circle-2" class="w-5 h-5 ' +
                checkColor +
                ' shrink-0 mt-0.5" aria-hidden="true"></i>' +
                '<span>' +
                escapeHtml(pt) +
                '</span>' +
                '</li>'
              );
            })
            .join('');

          var mediaHtml = imgUrl
            ? '<img src="' +
              escapeHtml(imgUrl) +
              '" alt="' +
              alt +
              '" width="1200" height="675" loading="lazy" decoding="async" class="w-full h-full object-cover">'
            : '';

          var footerHtml =
            variant === 'home'
              ? '<div class="mt-6 pt-4 border-t border-sage-100 flex items-center justify-between gap-3">' +
                '<span class="chip ' +
                style.footerChip +
                '">' +
                footerTag +
                '</span>' +
                '<a href="akademik.html#program-unggulan" class="inline-flex items-center min-h-[44px] text-sm font-semibold text-sage-700 underline underline-offset-4 decoration-sage-300 hover:text-ink">Detail ' +
                title +
                '</a>' +
                '</div>'
              : '<div class="mt-5 pt-4 border-t border-sage-100 flex flex-wrap gap-2">' +
                '<span class="chip ' +
                style.chip +
                '">' +
                footerTag +
                '</span>' +
                (tagline ? '<span class="chip ' + style.footerChip + '">' + tagline + '</span>' : '') +
                '</div>';

          return (
            '<article class="card card-hover overflow-hidden flex flex-col border-2 ' +
            style.border +
            '">' +
            '<div class="relative aspect-[16/9] overflow-hidden ' +
            style.mediaBg +
            '">' +
            mediaHtml +
            '<div class="absolute top-4 left-4 flex items-center gap-2">' +
            '<span class="chip ' +
            style.chip +
            ' shadow-soft">' +
            '<i data-lucide="' +
            style.badgeIcon +
            '" class="w-4 h-4" aria-hidden="true"></i>' +
            '<span>' +
            badge +
            '</span>' +
            '</span>' +
            '</div>' +
            '</div>' +
            '<div class="p-6 sm:p-8 flex-1 flex flex-col justify-between bg-white">' +
            '<div>' +
            '<div class="flex items-center gap-3">' +
            '<span class="w-12 h-12 rounded-md ' +
            style.iconBg +
            ' flex items-center justify-center shrink-0">' +
            '<i data-lucide="' +
            style.cardIcon +
            '" class="w-6 h-6" aria-hidden="true"></i>' +
            '</span>' +
            '<div>' +
            '<h3 class="text-xl font-extrabold text-ink">' +
            title +
            '</h3>' +
            (tagline
              ? '<p class="text-xs font-semibold ' + style.tagline + '">' + tagline + '</p>'
              : '') +
            '</div>' +
            '</div>' +
            '<ul class="mt-5 space-y-3 text-sm text-muted">' +
            pointsHtml +
            '</ul>' +
            '</div>' +
            footerHtml +
            '</div>' +
            '</article>'
          );
        })
        .join('');

      refreshIcons(grid);
    });
  }

  var teacherOutsideBound = false;

  function bindTeacherCardTapToggle(grid) {
    if (!grid) return;
    grid.querySelectorAll('.teacher-card').forEach(function (card) {
      if (card.dataset.tapBound === '1') return;
      card.dataset.tapBound = '1';
      card.addEventListener('click', function (e) {
        e.stopPropagation();
        var wasOpen = card.classList.contains('is-open');
        grid.querySelectorAll('.teacher-card.is-open').forEach(function (other) {
          if (other !== card) other.classList.remove('is-open');
        });
        card.classList.toggle('is-open', !wasOpen);
      });
    });

    if (!teacherOutsideBound) {
      teacherOutsideBound = true;
      document.addEventListener('click', function () {
        document.querySelectorAll('.teacher-card.is-open').forEach(function (openCard) {
          openCard.classList.remove('is-open');
        });
      });
    }
  }

  function renderTeachersSection(team) {
    var grid = document.getElementById('profil-teachers-grid');
    if (!grid) return;

    bindTeacherCardTapToggle(grid);
    if (!team) return;

    var headingEl = document.getElementById('teachers-heading');
    var subtitleEl = document.getElementById('teachers-subtitle');
    if (headingEl && team.heading) headingEl.textContent = team.heading;
    if (subtitleEl && team.subtitle) subtitleEl.textContent = team.subtitle;

    if (!Array.isArray(team.teachers) || team.teachers.length === 0) return;

    grid.innerHTML = team.teachers
      .map(function (teacher) {
        var imgUrl = safeImageUrl(teacher.photoUrl);
        var name = escapeHtml(teacher.name || 'Tenaga Pendidik');
        var role = escapeHtml(teacher.role || 'Guru Pendamping');
        var desc = escapeHtml(teacher.description || '');
        var alt = escapeHtml(teacher.photoAlt || teacher.name || 'Foto Tenaga Pendidik');

        var mediaHtml = imgUrl
          ? '<img src="' +
            escapeHtml(imgUrl) +
            '" alt="' +
            alt +
            '" width="600" height="750" loading="lazy" decoding="async" class="teacher-card-photo">'
          : '<div class="teacher-card-placeholder">' +
            '<span class="teacher-card-placeholder-icon">' +
            '<i data-lucide="user-round" class="w-8 h-8" aria-hidden="true"></i>' +
            '</span>' +
            '</div>';

        var cardClass = imgUrl ? 'teacher-card' : 'teacher-card teacher-card--no-photo';

        return (
          '<article class="' +
          cardClass +
          '" tabindex="0">' +
          mediaHtml +
          '<div class="teacher-card-overlay">' +
          '<span class="teacher-card-role-pill">' +
          role +
          '</span>' +
          '<h3 class="teacher-card-overlay-name">' +
          name +
          '</h3>' +
          '<span class="teacher-card-overlay-bar" aria-hidden="true"></span>' +
          '<p class="teacher-card-overlay-desc">' +
          desc +
          '</p>' +
          '</div>' +
          '</article>'
        );
      })
      .join('');

    refreshIcons(grid);
    bindTeacherCardTapToggle(grid);
  }

  var CMS_CACHE_KEY = 'aba_site_content_cache_v1';

  function revealPendingCmsSlots(applyFallback) {
    if (applyFallback) {
      document.querySelectorAll('img[data-fallback-src]').forEach(function (img) {
        if (!img.getAttribute('src') || img.getAttribute('src').indexOf('data:image/gif') === 0) {
          img.src = img.getAttribute('data-fallback-src');
        }
      });
    }
    document.querySelectorAll('[data-cms-pending]').forEach(function (el) {
      el.removeAttribute('data-cms-pending');
    });
  }

  function applySiteContentData(data) {
    if (!data) return;
    renderHeroSection(data.hero, data.heroSlides);
    renderHomePrincipal(data.principalGreeting);
    renderProfilePrincipal(data.principalGreeting);
    renderAboutSection(data.aboutSchool);
    renderFeaturedPrograms(data.featuredPrograms);
    renderTeachersSection(data.teachersTeam);
    renderHallwaySection(data.hallwayInfo);
    renderFacilities(data.facilities);
    renderHomeActivities(data.homeActivities);
    renderAchievementsPage(data.achievements);
    revealPendingCmsSlots(true);
  }

  function readCachedSiteContent() {
    try {
      var raw = window.localStorage.getItem(CMS_CACHE_KEY);
      if (!raw) return null;
      return { raw: raw, data: JSON.parse(raw) };
    } catch (e) {
      return null;
    }
  }

  function writeCachedSiteContent(data) {
    try {
      var serialized = JSON.stringify(data);
      window.localStorage.setItem(CMS_CACHE_KEY, serialized);
      return serialized;
    } catch (e) {
      return '';
    }
  }

  async function initSiteContent() {
    if (!window.ABA_API || typeof window.ABA_API.getSiteContent !== 'function') {
      revealPendingCmsSlots(true);
      return;
    }

    var hasTarget =
      document.getElementById('hero-bg-stack') ||
      document.getElementById('principal-photo-slot') ||
      document.getElementById('about-photo-primary') ||
      document.querySelector('[data-featured-programs-grid]') ||
      document.getElementById('facilities-track') ||
      document.getElementById('home-activities-grid') ||
      document.getElementById('profil-principal-card') ||
      document.getElementById('profil-teachers-grid') ||
      document.getElementById('profil-facilities-grid') ||
      document.querySelector('[data-hallway-photo-slot]') ||
      document.getElementById('prestasi-grid');

    if (!hasTarget) return;

    // 1. Render cached dashboard content synchronously (0ms) on refresh/repeat visit
    var cached = readCachedSiteContent();
    if (cached && cached.data) {
      applySiteContentData(cached.data);
    }

    // 2. Fetch fresh data from server and update cache + DOM if changed
    try {
      var res = await window.ABA_API.getSiteContent();
      var data = res && res.data;
      if (!data) {
        revealPendingCmsSlots(true);
        return;
      }
      var freshRaw = writeCachedSiteContent(data);
      if (!cached || cached.raw !== freshRaw) {
        applySiteContentData(data);
      }
    } catch (err) {
      // Pertahankan konten bawaan bila server belum aktif
      revealPendingCmsSlots(true);
    }
  }

  initSiteContent();
})();
