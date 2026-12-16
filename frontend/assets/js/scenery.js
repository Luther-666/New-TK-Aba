(function () {
  'use strict';

  var pageName = document.body ? document.body.getAttribute('data-page') : '';
  if (!document.body || pageName === 'admin') {
    return;
  }

  var SURFACE_HEX = {
    white: '#FFFDF8',
    cream: '#FFFDF8',
    sun: '#FEF7C9',
    mint: '#E6FAEC',
    peach: '#FFEDD8',
    sky: '#E5F4FF',
  };

  function getSurfaceKey(el) {
    if (!el || !el.classList) return 'white';
    var keys = ['sun', 'mint', 'peach', 'sky', 'white'];
    for (var i = 0; i < keys.length; i += 1) {
      if (el.classList.contains('tk-surface-' + keys[i])) {
        return keys[i];
      }
    }
    if (el.classList.contains('bg-cream') || el.classList.contains('bg-dots')) {
      return 'cream';
    }
    return 'white';
  }

  function getSurfaceColor(el) {
    return SURFACE_HEX[getSurfaceKey(el)] || SURFACE_HEX.white;
  }

  function setSectionSurface(sec, key) {
    if (!sec || !SURFACE_HEX[key]) return;
    sec.classList.remove(
      'tk-surface-white',
      'tk-surface-sun',
      'tk-surface-mint',
      'tk-surface-peach',
      'tk-surface-sky'
    );
    sec.classList.add('tk-surface-' + key);
  }

  // 1. Apply balanced pastel surface rhythm across all 9 public pages (zero white-on-white blocks)
  function applyPageSurfaces() {
    var byIdMaps = {
      beranda: {
        sambutan: 'white',
        tentang: 'sun',
        keunggulan: 'white',
        'sekolah-ramah-anak': 'mint',
        'program-unggulan': 'peach',
        'lorong-ruangan': 'white',
        fasilitas: 'mint',
        kegiatan: 'sun',
        berita: 'white',
        testimoni: 'sky',
        'cta-pendaftaran': 'white',
        kontak: 'peach',
      },
      profil: {
        sejarah: 'white',
        'visi-misi': 'sun',
        'sekolah-ramah-anak': 'mint',
        identitas: 'white',
        'tenaga-pendidik': 'peach',
        'lorong-ruangan': 'sun',
        fasilitas: 'mint',
      },
      akademik: {
        'program-unggulan': 'sun',
        kurikulum: 'white',
        'kelompok-belajar': 'mint',
        'jadwal-harian': 'peach',
        ekstrakurikuler: 'white',
      },
      ppdb: {
        'jadwal-ppdb': 'white',
        persyaratan: 'sun',
        'biaya-pembayaran': 'white',
        'alur-pendaftaran': 'mint',
        'formulir-ppdb': 'white',
        'faq-ppdb': 'peach',
      },
    };

    var map = byIdMaps[pageName];
    if (map) {
      Object.keys(map).forEach(function (id) {
        var el = document.getElementById(id);
        if (el) setSectionSurface(el, map[id]);
      });
      return;
    }

    // Single-body inner pages (galeri, prestasi, berita, faq, detail-berita)
    var singlePageSurfaces = {
      galeri: 'mint',
      prestasi: 'sun',
      berita: 'peach',
      faq: 'sky',
    };

    var bodySections = Array.prototype.slice.call(
      document.querySelectorAll('main > section:not(.hero-wash):not(.hero-photo-section)')
    );

    if (singlePageSurfaces[pageName] && bodySections.length > 0) {
      setSectionSurface(bodySections[0], singlePageSurfaces[pageName]);
    } else if (bodySections.length === 1 && pageName === 'berita') {
      setSectionSurface(bodySections[0], 'sun');
    } else if (bodySections.length === 1 && !document.querySelector('main > section.hero-wash')) {
      // detail-berita related news section
      setSectionSurface(bodySections[0], 'sun');
    }
  }

  // 2. Reusable Storybook SVG Generators
  function createCloudSvg(className, fillMain, fillShade) {
    var mainColor = fillMain || '#FFFFFF';
    var shadeColor = fillShade || '#ECFDF5';
    return (
      '<svg class="tk-cloud ' + className + '" viewBox="0 0 180 84" fill="none" aria-hidden="true">' +
        '<path d="M34 72H144C160.569 72 174 58.569 174 42C174 26.8 162.7 14.2 148 12.3C141.6 4.7 132 0 121.2 0C106.5 0 93.8 8.9 88.4 21.6C83.7 18.6 78.1 16.9 72.1 16.9C56.8 16.9 44.2 28.4 42.5 43.2C40.1 42.4 37.6 42 34.9 42C21.1 42 10 53.1 10 66.9C10 68.7 10.2 70.4 10.6 72H34Z" fill="' + mainColor + '"/>' +
        '<path d="M22 72H148C160 72 170 63.4 172.8 52C166.5 60.2 156.5 65 145 65H35C24.5 65 16.2 61 11.4 55.6C10.5 59.2 10 63 10 66.9C10 68.7 10.2 70.4 10.6 72H22Z" fill="' + shadeColor + '" fill-opacity="0.76"/>' +
      '</svg>'
    );
  }

  function createSunSvg() {
    var rays = [];
    for (var i = 0; i < 12; i += 1) {
      var angle = i * 30;
      rays.push(
        '<rect x="57" y="6" width="6" height="16" rx="3" fill="#FACC15" transform="rotate(' + angle + ' 60 60)"/>'
      );
    }
    return (
      '<svg class="tk-sun" viewBox="0 0 120 120" fill="none" aria-hidden="true">' +
        '<circle class="tk-sun-halo" cx="60" cy="60" r="46" fill="#FEF08A" fill-opacity="0.45"/>' +
        '<g class="tk-sun-rays">' + rays.join('') + '</g>' +
        '<circle cx="60" cy="60" r="28" fill="#FDE047"/>' +
        '<circle cx="60" cy="60" r="22" fill="#FACC15"/>' +
        '<circle cx="52" cy="52" r="6" fill="#FEF9C3" fill-opacity="0.7"/>' +
      '</svg>'
    );
  }

  function createPeekCloudSvg(tinted) {
    var mainColor = tinted ? '#E0F2FE' : '#FFFFFF';
    var shadeColor = tinted ? '#BAE6FD' : '#DCFCE7';
    return (
      '<div class="tk-float">' +
        '<svg class="tk-peek-svg tk-peek-svg--cloud" viewBox="0 0 180 84" fill="none" aria-hidden="true">' +
          '<path d="M34 72H144C160.569 72 174 58.569 174 42C174 26.8 162.7 14.2 148 12.3C141.6 4.7 132 0 121.2 0C106.5 0 93.8 8.9 88.4 21.6C83.7 18.6 78.1 16.9 72.1 16.9C56.8 16.9 44.2 28.4 42.5 43.2C40.1 42.4 37.6 42 34.9 42C21.1 42 10 53.1 10 66.9C10 68.7 10.2 70.4 10.6 72H34Z" fill="' + mainColor + '"/>' +
          '<path d="M22 72H148C160 72 170 63.4 172.8 52C166.5 60.2 156.5 65 145 65H35C24.5 65 16.2 61 11.4 55.6C10.5 59.2 10 63 10 66.9C10 68.7 10.2 70.4 10.6 72H22Z" fill="' + shadeColor + '" fill-opacity="0.72"/>' +
        '</svg>' +
      '</div>'
    );
  }

  function createPeekRainbowSvg() {
    return (
      '<div class="tk-float">' +
        '<svg class="tk-peek-svg tk-peek-svg--rainbow" viewBox="0 0 180 112" fill="none" aria-hidden="true">' +
          '<path d="M24 88C24 47.1 55.3 14 94 14C132.7 14 164 47.1 164 88" stroke="#FB923C" stroke-width="11" stroke-linecap="round"/>' +
          '<path d="M38 88C38 54.9 63.1 28 94 28C124.9 28 150 54.9 150 88" stroke="#FACC15" stroke-width="11" stroke-linecap="round"/>' +
          '<path d="M52 88C52 62.6 70.8 42 94 42C117.2 42 136 62.6 136 88" stroke="#4ADE80" stroke-width="11" stroke-linecap="round"/>' +
          '<path d="M16 96H68C74.6 96 80 90.6 80 84C80 78.2 75.8 73.4 70.3 72.3C67.5 66.8 61.8 63 55.2 63C47.7 63 41.4 67.8 39.1 74.5C37.6 73.9 36 73.5 34.3 73.5C27.5 73.5 22 79 22 85.8C18.4 86.7 16 89.9 16 93.7V96Z" fill="#FFFFFF"/>' +
          '<path d="M112 96H168C173.5 96 178 91.5 178 86C178 81.1 174.4 77 169.8 76.2C167.3 71.3 162.3 68 156.5 68C150 68 144.6 72.2 142.6 78C141.3 77.5 139.9 77.2 138.4 77.2C132.5 77.2 127.8 81.9 127.8 87.8C124.5 88.6 122 91.4 122 94.8L112 96Z" fill="#FFFFFF"/>' +
          '<path d="M156 20L158.2 27.8L166 30L158.2 32.2L156 40L153.8 32.2L146 30L153.8 27.8L156 20Z" fill="#FACC15"/>' +
        '</svg>' +
      '</div>'
    );
  }

  function createPeekGrassSvg() {
    return (
      '<svg class="tk-peek-svg tk-peek-svg--grass" viewBox="0 0 184 78" fill="none" aria-hidden="true">' +
        '<ellipse cx="46" cy="70" rx="38" ry="15" fill="#86EFAC"/>' +
        '<circle cx="32" cy="60" r="14" fill="#4ADE80"/>' +
        '<circle cx="56" cy="57" r="17" fill="#22C55E"/>' +
        '<ellipse cx="134" cy="72" rx="34" ry="12" fill="#BBF7D0"/>' +
        '<g class="tk-sway">' +
          '<path d="M96 76C95 62 92 52 88 42" stroke="#15803D" stroke-width="2.8" stroke-linecap="round"/>' +
          '<path d="M94 64C87 60 83 58 78 59C82 64 88 66 94 64Z" fill="#22C55E"/>' +
          '<circle cx="88" cy="36" r="4.6" fill="#FACC15"/>' +
          '<circle cx="82.5" cy="40" r="4.6" fill="#FACC15"/>' +
          '<circle cx="93.5" cy="40" r="4.6" fill="#FACC15"/>' +
          '<circle cx="84.5" cy="45.5" r="4.6" fill="#FACC15"/>' +
          '<circle cx="91.5" cy="45.5" r="4.6" fill="#FACC15"/>' +
          '<circle cx="88" cy="41" r="4" fill="#C2410C"/>' +
        '</g>' +
        '<g class="tk-sway--slow">' +
          '<path d="M128 76C129 66 132 59 135 52" stroke="#166534" stroke-width="2.4" stroke-linecap="round"/>' +
          '<circle cx="135" cy="46.5" r="4" fill="#FB923C"/>' +
          '<circle cx="130.5" cy="50" r="4" fill="#FB923C"/>' +
          '<circle cx="139.5" cy="50" r="4" fill="#FB923C"/>' +
          '<circle cx="132" cy="54.8" r="4" fill="#FB923C"/>' +
          '<circle cx="138" cy="54.8" r="4" fill="#FB923C"/>' +
          '<circle cx="135" cy="51" r="3.4" fill="#FEF08A"/>' +
        '</g>' +
        '<g class="tk-sway">' +
          '<path d="M158 76C156 67 154 61 151 56M160 76C161 65 163 59 167 54M162 76C165 69 168 65 172 62" stroke="#16A34A" stroke-width="2.3" stroke-linecap="round"/>' +
        '</g>' +
      '</svg>'
    );
  }

  function createPeekPlaneSvg() {
    return (
      '<div class="tk-float">' +
        '<svg class="tk-peek-svg tk-peek-svg--plane" viewBox="0 0 160 88" fill="none" aria-hidden="true">' +
          '<path d="M10 74C38 78 58 64 62 48C66 34 52 24 44 34C36 44 50 58 74 52C92 47 104 38 114 28" stroke="#16A34A" stroke-opacity="0.45" stroke-width="2.4" stroke-linecap="round" stroke-dasharray="5 6"/>' +
          '<path d="M116 25L150 12L134 42L127 31L116 25Z" fill="#FB923C"/>' +
          '<path d="M150 12L127 31L125 41L134 35L150 12Z" fill="#C2410C" fill-opacity="0.75"/>' +
          '<circle cx="24" cy="24" r="4" fill="#FACC15"/>' +
          '<circle cx="96" cy="68" r="3.5" fill="#4ADE80"/>' +
        '</svg>' +
      '</div>'
    );
  }

  function createPeekStarsSvg() {
    return (
      '<div class="tk-float">' +
        '<svg class="tk-peek-svg tk-peek-svg--stars" viewBox="0 0 104 96" fill="none" aria-hidden="true">' +
          '<path d="M52 10L57.8 33.2L81 39L57.8 44.8L52 68L46.2 44.8L23 39L46.2 33.2L52 10Z" fill="#FACC15"/>' +
          '<path d="M84 56L86.4 65.6L96 68L86.4 70.4L84 80L81.6 70.4L72 68L81.6 65.6L84 56Z" fill="#FB923C"/>' +
          '<circle cx="24" cy="70" r="6" fill="#4ADE80" fill-opacity="0.8"/>' +
          '<circle cx="82" cy="18" r="4.5" fill="#FDE047"/>' +
        '</svg>' +
      '</div>'
    );
  }

  function createPeekBalloonSvg() {
    return (
      '<div class="tk-float">' +
        '<svg class="tk-peek-svg tk-peek-svg--balloon" viewBox="0 0 132 164" fill="none" aria-hidden="true">' +
          '<path d="M66 14C37 14 18 35 18 62C18 89 41 107 52 122H80C91 107 114 89 114 62C114 35 95 14 66 14Z" fill="#FACC15"/>' +
          '<path d="M66 14C50 14 40 35 40 62C40 88 51 107 57 122H75C81 107 92 88 92 62C92 35 82 14 66 14Z" fill="#FB923C"/>' +
          '<path d="M66 14C58 14 54 35 54 62C54 88 59 107 62 122H70C73 107 78 88 78 62C78 35 74 14 66 14Z" fill="#22C55E"/>' +
          '<path d="M22 72C36 66 51 64 66 64C81 64 96 66 110 72" stroke="#FFFFFF" stroke-opacity="0.72" stroke-width="4" stroke-linecap="round"/>' +
          '<rect x="51" y="120" width="30" height="6" rx="3" fill="#15803D"/>' +
          '<path d="M55 126L57 137M77 126L75 137" stroke="#9A3412" stroke-width="2.4" stroke-linecap="round"/>' +
          '<rect x="53" y="137" width="26" height="17" rx="5" fill="#D97706"/>' +
          '<rect x="53" y="137" width="26" height="5" rx="2.5" fill="#9A3412"/>' +
          '<circle cx="15" cy="28" r="4" fill="#4ADE80" fill-opacity="0.8"/>' +
          '<path d="M114 20L116 26L122 28L116 30L114 36L112 30L106 28L112 26L114 20Z" fill="#FACC15"/>' +
        '</svg>' +
      '</div>'
    );
  }

  function createPeekKiteSvg() {
    return (
      '<div class="tk-flutter">' +
        '<svg class="tk-peek-svg tk-peek-svg--kite" viewBox="0 0 144 156" fill="none" aria-hidden="true">' +
          '<path d="M74 90C64 108 82 118 62 134C48 145 30 144 16 148" stroke="#15803D" stroke-opacity="0.48" stroke-width="2.4" stroke-linecap="round" stroke-dasharray="5 5"/>' +
          '<path d="M68 112L58 107L62 118L68 112ZM68 112L78 116L74 106L68 112Z" fill="#FB923C"/>' +
          '<path d="M46 138L37 133L40 144L46 138ZM46 138L55 142L52 132L46 138Z" fill="#FACC15"/>' +
          '<polygon points="82,12 124,48 74,92 42,50" fill="#FACC15"/>' +
          '<polygon points="82,12 124,48 80,50" fill="#FB923C"/>' +
          '<polygon points="42,50 80,50 74,92" fill="#4ADE80"/>' +
          '<polygon points="80,50 124,48 74,92" fill="#FDE047"/>' +
          '<path d="M82 12L74 92M42 50L124 48" stroke="#FFFFFF" stroke-opacity="0.72" stroke-width="2.2" stroke-linecap="round"/>' +
          '<circle cx="80" cy="50" r="3.5" fill="#15803D"/>' +
          '<circle cx="26" cy="28" r="4" fill="#FB923C" fill-opacity="0.75"/>' +
        '</svg>' +
      '</div>'
    );
  }

  function createPeekButterflySvg() {
    return (
      '<div class="tk-flutter">' +
        '<svg class="tk-peek-svg tk-peek-svg--butterfly" viewBox="0 0 124 112" fill="none" aria-hidden="true">' +
          '<path d="M18 98C36 86 58 84 82 92" stroke="#16A34A" stroke-opacity="0.42" stroke-width="2.4" stroke-linecap="round"/>' +
          '<path d="M36 88C34 78 42 74 48 80C44 86 40 88 36 88Z" fill="#4ADE80"/>' +
          '<path d="M62 87C64 78 72 76 76 82C71 87 66 88 62 87Z" fill="#86EFAC"/>' +
          '<g transform="rotate(-12 66 44)">' +
            '<ellipse cx="52" cy="36" rx="16" ry="12" fill="#FB923C"/>' +
            '<ellipse cx="80" cy="36" rx="16" ry="12" fill="#FB923C"/>' +
            '<ellipse cx="55" cy="52" rx="11" ry="9" fill="#FACC15"/>' +
            '<ellipse cx="77" cy="52" rx="11" ry="9" fill="#FACC15"/>' +
            '<circle cx="50" cy="35" r="3.5" fill="#FEF08A"/>' +
            '<circle cx="82" cy="35" r="3.5" fill="#FEF08A"/>' +
            '<rect x="63.5" y="28" width="5" height="30" rx="2.5" fill="#17251F"/>' +
            '<path d="M65 28C63 22 59 19 56 18M67 28C69 22 73 19 76 18" stroke="#17251F" stroke-width="1.8" stroke-linecap="round"/>' +
          '</g>' +
          '<g transform="translate(22 56) scale(0.54) rotate(14)">' +
            '<ellipse cx="22" cy="18" rx="14" ry="10" fill="#4ADE80"/>' +
            '<ellipse cx="46" cy="18" rx="14" ry="10" fill="#4ADE80"/>' +
            '<ellipse cx="25" cy="31" rx="9" ry="7" fill="#FACC15"/>' +
            '<ellipse cx="43" cy="31" rx="9" ry="7" fill="#FACC15"/>' +
            '<rect x="32" y="12" width="4" height="24" rx="2" fill="#17251F"/>' +
          '</g>' +
          '<circle cx="102" cy="24" r="3.5" fill="#FACC15"/>' +
          '<circle cx="18" cy="34" r="3" fill="#4ADE80"/>' +
        '</svg>' +
      '</div>'
    );
  }

  function createPeekBlocksSvg() {
    return (
      '<div class="tk-float">' +
        '<svg class="tk-peek-svg tk-peek-svg--blocks" viewBox="0 0 148 136" fill="none" aria-hidden="true">' +
          '<rect x="16" y="70" width="46" height="46" rx="10" fill="#22C55E"/>' +
          '<rect x="21" y="75" width="36" height="36" rx="6" stroke="#FFFFFF" stroke-opacity="0.45" stroke-width="2"/>' +
          '<text x="39" y="101" text-anchor="middle" fill="#FFFFFF" font-family="Nunito, sans-serif" font-size="24" font-weight="800">A</text>' +
          '<rect x="66" y="70" width="46" height="46" rx="10" fill="#FB923C"/>' +
          '<rect x="71" y="75" width="36" height="36" rx="6" stroke="#FFFFFF" stroke-opacity="0.45" stroke-width="2"/>' +
          '<text x="89" y="101" text-anchor="middle" fill="#FFFFFF" font-family="Nunito, sans-serif" font-size="24" font-weight="800">B</text>' +
          '<g transform="rotate(-6 64 46)">' +
            '<rect x="41" y="24" width="46" height="46" rx="10" fill="#FACC15"/>' +
            '<rect x="46" y="29" width="36" height="36" rx="6" stroke="#FFFFFF" stroke-opacity="0.6" stroke-width="2"/>' +
            '<text x="64" y="55" text-anchor="middle" fill="#17251F" font-family="Nunito, sans-serif" font-size="24" font-weight="800">C</text>' +
          '</g>' +
          '<g transform="rotate(18 122 86)">' +
            '<rect x="115" y="48" width="13" height="62" rx="4" fill="#15803D"/>' +
            '<polygon points="115,48 128,48 121.5,34" fill="#FEF08A"/>' +
            '<polygon points="119,40 124,40 121.5,34" fill="#15803D"/>' +
            '<rect x="115" y="64" width="13" height="8" fill="#FFFFFF" fill-opacity="0.45"/>' +
            '<rect x="115" y="96" width="13" height="8" fill="#FFFFFF" fill-opacity="0.45"/>' +
          '</g>' +
          '<path d="M108 16L110 22L116 24L110 26L108 32L106 26L100 24L106 22L108 16Z" fill="#FB923C"/>' +
        '</svg>' +
      '</div>'
    );
  }

  function createBuntingSvg(side) {
    var mirror = side === 'right' ? ' transform="translate(220 0) scale(-1 1)"' : '';
    return (
      '<svg class="tk-bunting-svg" viewBox="0 0 220 74" fill="none" aria-hidden="true">' +
        '<g' + mirror + '>' +
          '<path d="M-4 4C54 24 128 34 218 8" stroke="#15803D" stroke-opacity="0.35" stroke-width="2.4" stroke-linecap="round"/>' +
          '<polygon points="8,8 40,17 18,46" fill="#FACC15"/>' +
          '<polygon points="48,18 82,23 62,55" fill="#22C55E"/>' +
          '<polygon points="90,24 124,25 107,58" fill="#FB923C"/>' +
          '<polygon points="132,24 166,20 153,53" fill="#FDE047"/>' +
          '<polygon points="174,18 206,11 196,43" fill="#4ADE80"/>' +
          '<circle cx="24" cy="21" r="2.2" fill="#FFFFFF" fill-opacity="0.75"/>' +
          '<circle cx="66" cy="31" r="2.2" fill="#FFFFFF" fill-opacity="0.75"/>' +
          '<circle cx="108" cy="35" r="2.2" fill="#FFFFFF" fill-opacity="0.75"/>' +
          '<circle cx="150" cy="32" r="2.2" fill="#FFFFFF" fill-opacity="0.75"/>' +
          '<circle cx="190" cy="24" r="2.2" fill="#FFFFFF" fill-opacity="0.75"/>' +
        '</g>' +
      '</svg>'
    );
  }

  // 3. Hero Sky Enhancements
  function createHeroBottomWave(fillColor, variant) {
    var wrap = document.createElement('div');
    wrap.className = 'tk-hero-bottom-wave';
    wrap.setAttribute('aria-hidden', 'true');

    if (variant === 'photo') {
      wrap.innerHTML =
        '<svg viewBox="0 0 1440 72" preserveAspectRatio="none" fill="none">' +
          '<path d="M0 44C120 14 260 12 400 34C540 56 680 12 850 28C1010 44 1160 6 1320 28C1375 36 1415 44 1440 48V72H0V44Z" fill="#DCFCE7" fill-opacity="0.5"/>' +
          '<path d="M0 54C160 22 310 26 480 46C650 66 800 24 980 40C1150 56 1300 22 1440 42V72H0V54Z" fill="' + fillColor + '"/>' +
        '</svg>';
    } else {
      wrap.innerHTML =
        '<svg viewBox="0 0 1440 48" preserveAspectRatio="none" fill="none">' +
          '<path d="M0 24C210 2 430 44 720 22C1010 0 1230 38 1440 16V48H0V24Z" fill="' + fillColor + '"/>' +
        '</svg>';
    }

    return wrap;
  }

  function enhanceHomeHero() {
    var hero = document.getElementById('hero-carousel');
    if (!hero || hero.querySelector('.tk-hero-sky')) return;

    var sky = document.createElement('div');
    sky.className = 'tk-hero-sky';
    sky.setAttribute('aria-hidden', 'true');
    sky.innerHTML =
      createCloudSvg('tk-cloud--1 tk-cloud--a', '#FFFFFF', '#FEF9C3') +
      createCloudSvg('tk-cloud--2 tk-cloud--b', '#FFFFFF', '#DCFCE7') +
      createCloudSvg('tk-cloud--3 tk-cloud--c', '#FFFFFF', '#FFEDD5') +
      createSunSvg();

    hero.appendChild(sky);
    hero.appendChild(createHeroBottomWave(SURFACE_HEX.white, 'photo'));
  }

  function enhanceInnerHero() {
    var hero = document.querySelector('main > section.hero-wash');
    if (!hero || hero.querySelector('.tk-hero-sky')) return;

    hero.classList.add('has-tk-sky');

    var sky = document.createElement('div');
    sky.className = 'tk-hero-sky';
    sky.setAttribute('aria-hidden', 'true');
    sky.innerHTML =
      createCloudSvg('tk-cloud--1 tk-cloud--a', '#FFFFFF', '#FEF9C3') +
      createCloudSvg('tk-cloud--2 tk-cloud--b', '#FFFFFF', '#DCFCE7') +
      createSunSvg();

    hero.insertBefore(sky, hero.firstChild);

    var nextSec = hero.nextElementSibling;
    var nextColor = getSurfaceColor(nextSec);
    hero.appendChild(createHeroBottomWave(nextColor, 'wash'));
  }

  // 4. Organic Section Wave Dividers (Cloud, Hill & Soft variants across all multi-section pages)
  function createWaveDivider(topColor, bottomColor, styleVariant) {
    var div = document.createElement('div');
    div.className = 'tk-wave-divider' + (styleVariant !== 'soft' ? ' tk-wave-divider--rich' : '');
    div.setAttribute('aria-hidden', 'true');
    div.style.backgroundColor = topColor;

    if (styleVariant === 'cloud') {
      div.innerHTML =
        '<svg viewBox="0 0 1440 58" preserveAspectRatio="none" fill="none">' +
          '<path d="M0 36C95 16 185 18 270 34C360 12 470 10 565 32C665 10 780 12 880 34C975 12 1085 10 1185 32C1275 14 1365 18 1440 34V58H0V36Z" fill="' + bottomColor + '" fill-opacity="0.45"/>' +
          '<path d="M0 42C115 22 220 26 320 42C430 18 545 20 655 40C765 18 890 20 1005 42C1110 20 1230 22 1340 40C1385 32 1418 30 1440 34V58H0V42Z" fill="' + bottomColor + '"/>' +
        '</svg>';
    } else if (styleVariant === 'hill') {
      div.innerHTML =
        '<svg viewBox="0 0 1440 66" preserveAspectRatio="none" fill="none">' +
          '<path d="M0 36C260 10 520 54 820 28C1090 6 1280 46 1440 22V66H0V36Z" fill="#86EFAC" fill-opacity="0.46"/>' +
          '<path d="M188 30C186 22 184 18 181 14M190 30C191 21 193 17 196 13M192 30C195 24 198 21 201 19" stroke="#16A34A" stroke-opacity="0.55" stroke-width="2.2" stroke-linecap="round"/>' +
          '<circle cx="206" cy="25" r="3.2" fill="#FACC15"/>' +
          '<circle cx="842" cy="24" r="3.4" fill="#FB923C"/>' +
          '<circle cx="842" cy="24" r="1.4" fill="#FEF08A"/>' +
          '<path d="M1180 34C1178 26 1176 22 1173 19M1182 34C1183 25 1185 21 1188 18" stroke="#15803D" stroke-opacity="0.5" stroke-width="2.2" stroke-linecap="round"/>' +
          '<circle cx="1196" cy="31" r="3" fill="#FACC15"/>' +
          '<path d="M0 44C240 18 500 58 790 32C1060 10 1270 50 1440 28V66H0V44Z" fill="' + bottomColor + '"/>' +
        '</svg>';
    } else {
      div.innerHTML =
        '<svg viewBox="0 0 1440 48" preserveAspectRatio="none" fill="none">' +
          '<path d="M0 26C250 4 510 44 800 20C1060 0 1270 36 1440 16V48H0V26Z" fill="' + bottomColor + '"/>' +
        '</svg>';
    }

    return div;
  }

  function insertSectionWaves() {
    var sections = Array.prototype.slice.call(
      document.querySelectorAll('main > section:not(.hero-photo-section):not(.hero-wash)')
    );

    // Filter out the overlapping highlights strip on Beranda
    sections = sections.filter(function (s) {
      return !s.querySelector('#highlights-heading');
    });

    var cloudWaveIds = {
      'sekolah-ramah-anak': true,
      testimoni: true,
      'alur-pendaftaran': true,
      'kelompok-belajar': true,
    };
    var hillWaveIds = {
      fasilitas: true,
      kegiatan: true,
      'program-unggulan': true,
      'tenaga-pendidik': true,
    };

    for (var i = 1; i < sections.length; i += 1) {
      var prev = sections[i - 1];
      var curr = sections[i];
      if (!curr.parentNode) continue;
      if (curr.previousElementSibling && curr.previousElementSibling.classList.contains('tk-wave-divider')) {
        continue;
      }

      var topCol = getSurfaceColor(prev);
      var botCol = getSurfaceColor(curr);
      if (topCol === botCol) continue;

      var variant = 'soft';
      if (curr.id === 'formulir-ppdb') {
        variant = 'soft';
      } else if (cloudWaveIds[curr.id]) {
        variant = 'cloud';
      } else if (hillWaveIds[curr.id]) {
        variant = 'hill';
      }

      curr.parentNode.insertBefore(createWaveDivider(topCol, botCol, variant), curr);
    }
  }

  // 5. Curated Scroll Peek-In, Bunting & Side-Gutter Ornaments Across Sections
  function addBuntingGarland(section, sides) {
    if (!section) return;
    section.classList.add('tk-decorated');
    var targetSides = Array.isArray(sides) ? sides : ['left', 'right'];
    targetSides.forEach(function (side) {
      var el = document.createElement('div');
      el.className = 'tk-bunting tk-bunting--top-' + side;
      el.setAttribute('aria-hidden', 'true');
      el.innerHTML = createBuntingSvg(side);
      section.appendChild(el);
    });
  }

  function addPeekOrnament(section, type, posClass, fromClass, extraClass) {
    if (!section) return;
    section.classList.add('tk-decorated');

    var el = document.createElement('div');
    el.className = 'tk-peek ' + posClass + ' ' + fromClass + (extraClass ? ' ' + extraClass : '');
    el.setAttribute('aria-hidden', 'true');

    var isWhite = getSurfaceKey(section) === 'white';
    if (type === 'cloud') {
      el.innerHTML = createPeekCloudSvg(isWhite);
    } else if (type === 'rainbow') {
      el.innerHTML = createPeekRainbowSvg();
    } else if (type === 'grass') {
      el.innerHTML = createPeekGrassSvg();
    } else if (type === 'plane') {
      el.innerHTML = createPeekPlaneSvg();
    } else if (type === 'stars') {
      el.innerHTML = createPeekStarsSvg();
    } else if (type === 'balloon') {
      el.innerHTML = createPeekBalloonSvg();
    } else if (type === 'kite') {
      el.innerHTML = createPeekKiteSvg();
    } else if (type === 'butterfly') {
      el.innerHTML = createPeekButterflySvg();
    } else if (type === 'blocks') {
      el.innerHTML = createPeekBlocksSvg();
    }

    section.appendChild(el);
  }

  function enhanceSectionOrnaments() {
    var ornamentSpecs = {
      beranda: [
        {
          id: 'sambutan',
          items: [
            ['plane', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['balloon', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
        {
          id: 'tentang',
          items: [
            ['cloud', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['grass', 'tk-peek--bottom-left', 'tk-peek--from-bottom'],
            ['butterfly', 'tk-peek--bottom-right', 'tk-peek--from-right', 'tk-gutter-only'],
          ],
        },
        {
          id: 'keunggulan',
          items: [
            ['cloud', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['blocks', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
        {
          id: 'sekolah-ramah-anak',
          items: [
            ['rainbow', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['grass', 'tk-peek--bottom-left', 'tk-peek--from-bottom'],
            ['butterfly', 'tk-peek--top-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
        {
          id: 'program-unggulan',
          bunting: ['left', 'right'],
          items: [
            ['stars', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['balloon', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
            ['cloud', 'tk-peek--bottom-right', 'tk-peek--from-right', 'tk-accent-desktop-only'],
          ],
        },
        {
          id: 'lorong-ruangan',
          items: [
            ['plane', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['butterfly', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
        {
          id: 'fasilitas',
          items: [
            ['cloud', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['kite', 'tk-peek--top-left', 'tk-peek--from-left', 'tk-gutter-only'],
            ['grass', 'tk-peek--bottom-right', 'tk-peek--from-bottom'],
          ],
        },
        {
          id: 'kegiatan',
          bunting: ['left', 'right'],
          items: [
            ['rainbow', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['grass', 'tk-peek--bottom-left', 'tk-peek--from-bottom'],
          ],
        },
        {
          id: 'berita',
          items: [
            ['cloud', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['kite', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
        {
          id: 'testimoni',
          items: [
            ['balloon', 'tk-peek--mid-left', 'tk-peek--from-left', 'tk-gutter-only'],
            ['cloud', 'tk-peek--mid-right', 'tk-peek--from-right'],
            ['stars', 'tk-peek--top-right', 'tk-peek--from-right'],
          ],
        },
        {
          id: 'kontak',
          items: [
            ['cloud', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['butterfly', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
      ],
      profil: [
        {
          id: 'sejarah',
          items: [
            ['cloud', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['balloon', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
        {
          id: 'visi-misi',
          items: [
            ['cloud', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['blocks', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
        {
          id: 'sekolah-ramah-anak',
          bunting: ['left', 'right'],
          items: [
            ['rainbow', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['grass', 'tk-peek--bottom-left', 'tk-peek--from-bottom'],
          ],
        },
        {
          id: 'tenaga-pendidik',
          items: [
            ['stars', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['butterfly', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
        {
          id: 'lorong-ruangan',
          items: [
            ['kite', 'tk-peek--top-right', 'tk-peek--from-right', 'tk-gutter-only'],
          ],
        },
        {
          id: 'fasilitas',
          items: [
            ['grass', 'tk-peek--bottom-right', 'tk-peek--from-bottom'],
            ['cloud', 'tk-peek--top-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
      ],
      akademik: [
        {
          id: 'program-unggulan',
          bunting: ['left', 'right'],
          items: [
            ['stars', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['blocks', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
        {
          id: 'kurikulum',
          items: [
            ['balloon', 'tk-peek--top-right', 'tk-peek--from-right', 'tk-gutter-only'],
            ['butterfly', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
        {
          id: 'kelompok-belajar',
          bunting: ['left', 'right'],
          items: [
            ['rainbow', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['grass', 'tk-peek--bottom-left', 'tk-peek--from-bottom'],
          ],
        },
        {
          id: 'jadwal-harian',
          items: [
            ['cloud', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['kite', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
        {
          id: 'ekstrakurikuler',
          items: [
            ['plane', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['balloon', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
      ],
      ppdb: [
        {
          id: 'jadwal-ppdb',
          items: [
            ['cloud', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['balloon', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
        {
          id: 'persyaratan',
          items: [
            ['cloud', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['blocks', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
        {
          id: 'biaya-pembayaran',
          items: [
            ['kite', 'tk-peek--top-right', 'tk-peek--from-right', 'tk-gutter-only'],
            ['butterfly', 'tk-peek--bottom-left', 'tk-peek--from-left', 'tk-gutter-only'],
          ],
        },
        {
          id: 'alur-pendaftaran',
          bunting: ['left', 'right'],
          items: [
            ['rainbow', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['grass', 'tk-peek--bottom-left', 'tk-peek--from-bottom'],
          ],
        },
        {
          id: 'formulir-ppdb',
          items: [
            ['balloon', 'tk-gutter--upper-left', 'tk-peek--from-left', 'tk-gutter-only'],
            ['kite', 'tk-gutter--upper-right', 'tk-peek--from-right', 'tk-gutter-only'],
            ['blocks', 'tk-gutter--mid-left', 'tk-peek--from-left', 'tk-gutter-only'],
            ['butterfly', 'tk-gutter--mid-right', 'tk-peek--from-right', 'tk-gutter-only'],
            ['cloud', 'tk-gutter--lower-left', 'tk-peek--from-left', 'tk-gutter-only'],
            ['grass', 'tk-gutter--bottom-right', 'tk-peek--from-bottom', 'tk-gutter-only'],
          ],
        },
        {
          id: 'faq-ppdb',
          items: [
            ['cloud', 'tk-peek--top-right', 'tk-peek--from-right'],
            ['balloon', 'tk-gutter--mid-left', 'tk-peek--from-left', 'tk-gutter-only'],
            ['butterfly', 'tk-gutter--mid-right', 'tk-peek--from-right', 'tk-gutter-only'],
          ],
        },
      ],
    };

    var specs = ornamentSpecs[pageName];
    if (specs) {
      specs.forEach(function (entry) {
        var sec = document.getElementById(entry.id);
        if (!sec) return;
        if (entry.bunting) {
          addBuntingGarland(sec, entry.bunting);
        }
        entry.items.forEach(function (item) {
          addPeekOrnament(sec, item[0], item[1], item[2], item[3]);
        });
      });
    } else {
      // Single-body inner pages (galeri, prestasi, berita, faq, detail-berita)
      var mainSec = document.querySelector('main > section:not(.hero-wash):not(.hero-photo-section)');
      if (mainSec) {
        if (pageName === 'galeri' || pageName === 'prestasi') {
          addBuntingGarland(mainSec, ['left', 'right']);
        }
        var topType = pageName === 'prestasi' ? 'stars' : pageName === 'galeri' ? 'rainbow' : 'cloud';
        addPeekOrnament(mainSec, topType, 'tk-peek--top-right', 'tk-peek--from-right');
        addPeekOrnament(mainSec, 'balloon', 'tk-gutter--mid-left', 'tk-peek--from-left', 'tk-gutter-only');
        addPeekOrnament(mainSec, 'butterfly', 'tk-gutter--mid-right', 'tk-peek--from-right', 'tk-gutter-only');
        addPeekOrnament(mainSec, 'grass', 'tk-peek--bottom-left', 'tk-peek--from-bottom');
      }
    }

    // Soft clouds + gentle float on existing student illustration in #cta-pendaftaran (Beranda)
    var ctaCard = document.querySelector('#cta-pendaftaran .bg-cta-pattern');
    if (ctaCard && !ctaCard.querySelector('.tk-cta-clouds')) {
      var ctaClouds = document.createElement('div');
      ctaClouds.className = 'tk-cta-clouds';
      ctaClouds.setAttribute('aria-hidden', 'true');
      ctaClouds.innerHTML =
        createCloudSvg('tk-cloud--cta-1 tk-cloud--a', '#FFFFFF', '#FEF08A') +
        createCloudSvg('tk-cloud--cta-2 tk-cloud--b', '#FFFFFF', '#DCFCE7');
      ctaCard.insertBefore(ctaClouds, ctaCard.firstChild);

      var ctaImg = ctaCard.querySelector('img');
      if (ctaImg) {
        ctaImg.classList.add('tk-float');
      }
    }
  }

  // 6. Meadow / Rolling Grass Hill Footer Crown (All Public Pages)
  function createMeadowCrown(topSurfaceColor) {
    var crown = document.createElement('div');
    crown.className = 'tk-meadow-crown';
    crown.setAttribute('aria-hidden', 'true');
    crown.style.backgroundColor = topSurfaceColor;

    var hillsSvg =
      '<svg class="tk-meadow-hills" viewBox="0 0 1440 120" preserveAspectRatio="none" fill="none">' +
        '<path d="M0 78C190 36 410 34 640 66C870 98 1130 30 1440 58V120H0V78Z" fill="#DCFCE7"/>' +
        '<path d="M0 90C240 48 480 54 730 82C980 110 1210 50 1440 72V120H0V90Z" fill="#4ADE80"/>' +
        '<path d="M0 98C210 74 440 72 690 94C940 116 1190 74 1440 88V120H0V98Z" fill="#15803D"/>' +
        '<path d="M0 108C280 96 580 112 880 104C1120 98 1300 104 1440 108V120H0V108Z" fill="#17251F"/>' +
      '</svg>';

    var leftClusterSvg =
      '<svg class="tk-flora-cluster tk-flora-cluster--left" viewBox="0 0 220 100" fill="none">' +
        '<ellipse cx="52" cy="86" rx="44" ry="20" fill="#16A34A"/>' +
        '<circle cx="34" cy="74" r="18" fill="#22C55E"/>' +
        '<circle cx="62" cy="70" r="22" fill="#16A34A"/>' +
        '<circle cx="84" cy="79" r="14" fill="#22C55E"/>' +
        '<g class="tk-sway">' +
          '<path d="M126 92C125 78 122 68 118 58" stroke="#15803D" stroke-width="3" stroke-linecap="round"/>' +
          '<path d="M124 80C117 75 113 73 108 74C112 80 118 82 124 80Z" fill="#22C55E"/>' +
          '<circle cx="118" cy="52" r="5" fill="#FACC15"/>' +
          '<circle cx="112" cy="56" r="5" fill="#FACC15"/>' +
          '<circle cx="124" cy="56" r="5" fill="#FACC15"/>' +
          '<circle cx="114" cy="62" r="5" fill="#FACC15"/>' +
          '<circle cx="122" cy="62" r="5" fill="#FACC15"/>' +
          '<circle cx="118" cy="57" r="4.5" fill="#C2410C"/>' +
        '</g>' +
        '<g class="tk-sway--slow">' +
          '<path d="M158 94C159 83 162 76 165 68" stroke="#166534" stroke-width="2.6" stroke-linecap="round"/>' +
          '<circle cx="165" cy="62" r="4.2" fill="#FB923C"/>' +
          '<circle cx="160" cy="66" r="4.2" fill="#FB923C"/>' +
          '<circle cx="170" cy="66" r="4.2" fill="#FB923C"/>' +
          '<circle cx="162" cy="71" r="4.2" fill="#FB923C"/>' +
          '<circle cx="168" cy="71" r="4.2" fill="#FB923C"/>' +
          '<circle cx="165" cy="67" r="3.6" fill="#FEF08A"/>' +
        '</g>' +
        '<g class="tk-sway">' +
          '<path d="M192 94C190 84 188 78 184 72M194 94C195 82 197 75 201 70M196 94C199 86 202 82 206 79" stroke="#15803D" stroke-width="2.4" stroke-linecap="round"/>' +
        '</g>' +
      '</svg>';

    var rightClusterSvg =
      '<svg class="tk-flora-cluster tk-flora-cluster--right" viewBox="0 0 220 100" fill="none">' +
        '<g class="tk-sway--slow">' +
          '<path d="M26 94C24 85 22 79 18 74M28 94C29 83 31 76 35 71" stroke="#15803D" stroke-width="2.4" stroke-linecap="round"/>' +
        '</g>' +
        '<g class="tk-sway">' +
          '<path d="M62 94C63 82 66 74 69 65" stroke="#166534" stroke-width="2.8" stroke-linecap="round"/>' +
          '<circle cx="69" cy="59" r="4.6" fill="#FDE047"/>' +
          '<circle cx="64" cy="63" r="4.6" fill="#FDE047"/>' +
          '<circle cx="74" cy="63" r="4.6" fill="#FDE047"/>' +
          '<circle cx="66" cy="68" r="4.6" fill="#FDE047"/>' +
          '<circle cx="72" cy="68" r="4.6" fill="#FDE047"/>' +
          '<circle cx="69" cy="64" r="3.8" fill="#EA580C"/>' +
        '</g>' +
        '<g class="tk-sway--slow">' +
          '<path d="M98 94C96 85 95 79 92 72" stroke="#15803D" stroke-width="2.5" stroke-linecap="round"/>' +
          '<circle cx="92" cy="67" r="4" fill="#FFEDD5"/>' +
          '<circle cx="88" cy="70" r="4" fill="#FFEDD5"/>' +
          '<circle cx="96" cy="70" r="4" fill="#FFEDD5"/>' +
          '<circle cx="90" cy="74" r="4" fill="#FFEDD5"/>' +
          '<circle cx="94" cy="74" r="4" fill="#FFEDD5"/>' +
          '<circle cx="92" cy="71" r="3.4" fill="#FACC15"/>' +
        '</g>' +
        '<rect x="155" y="54" width="10" height="38" rx="4" fill="#9A3412"/>' +
        '<circle cx="160" cy="40" r="24" fill="#15803D"/>' +
        '<circle cx="143" cy="48" r="16" fill="#16A34A"/>' +
        '<circle cx="177" cy="48" r="17" fill="#22C55E"/>' +
        '<circle cx="160" cy="30" r="14" fill="#4ADE80" fill-opacity="0.7"/>' +
        '<ellipse cx="186" cy="88" rx="28" ry="15" fill="#16A34A"/>' +
      '</svg>';

    crown.innerHTML =
      hillsSvg +
      '<div class="tk-meadow-flora">' +
        leftClusterSvg +
        rightClusterSvg +
      '</div>';

    return crown;
  }

  function enhanceFooterMeadow() {
    var footer = document.querySelector('footer.bg-ink');
    if (!footer || !footer.parentNode) return;
    if (footer.previousElementSibling && footer.previousElementSibling.classList.contains('tk-meadow-crown')) {
      return;
    }

    var mainEl = document.getElementById('main');
    var allSections = mainEl ? mainEl.querySelectorAll('section') : [];
    var lastSection = allSections.length > 0 ? allSections[allSections.length - 1] : null;
    var topSurface = getSurfaceColor(lastSection);

    footer.parentNode.insertBefore(createMeadowCrown(topSurface), footer);
  }

  // 7. Progressive Scroll Reveal + Peek-In Observer + Card Micro-Hover
  function enhanceMicroHoverAndReveal() {
    document.querySelectorAll('.card-hover').forEach(function (card) {
      var badge = card.querySelector('span[class*="rounded-"]');
      if (badge && badge.querySelector('svg, [data-lucide]')) {
        badge.classList.add('tk-icon-tilt');
      }
    });

    var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var allPeeks = Array.prototype.slice.call(document.querySelectorAll('.tk-peek'));

    if (prefersReduced || typeof window.IntersectionObserver !== 'function') {
      allPeeks.forEach(function (el) {
        el.classList.add('is-peeked');
      });
      return;
    }

    var vh = window.innerHeight || 900;

    // Per-ornament peek-in observer so tall sections (like #formulir-ppdb) animate ornaments naturally as you scroll
    var pendingPeeks = [];
    allPeeks.forEach(function (el) {
      var rect = el.getBoundingClientRect();
      if (rect.top < vh * 0.96 && rect.bottom > 0) {
        el.classList.add('is-peeked');
      } else {
        pendingPeeks.push(el);
      }
    });

    if (pendingPeeks.length > 0) {
      var peekObserver = new window.IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              entry.target.classList.add('is-peeked');
              peekObserver.unobserve(entry.target);
            }
          });
        },
        { rootMargin: '0px 0px -24px 0px', threshold: 0.01 }
      );

      pendingPeeks.forEach(function (el) {
        peekObserver.observe(el);
      });
    }

    // Content card reveal observer (excluding heroes and #formulir-ppdb)
    var targets = [];
    document.querySelectorAll('main > section').forEach(function (section) {
      if (
        section.id === 'hero-carousel' ||
        section.id === 'formulir-ppdb' ||
        section.classList.contains('hero-wash') ||
        section.querySelector('#highlights-heading')
      ) {
        return;
      }

      var head = section.querySelector('.section-head');
      if (head) targets.push({ el: head, delay: 0 });

      var cards = section.querySelectorAll('.card-hover, article.card');
      cards.forEach(function (card, idx) {
        if (card.closest('#formulir-ppdb') || card.closest('#ppdb-modal')) return;
        targets.push({ el: card, delay: Math.min((idx % 4) * 65, 195) });
      });
    });

    if (targets.length === 0) return;

    var pendingCards = [];
    targets.forEach(function (item) {
      var rect = item.el.getBoundingClientRect();
      if (rect.top < vh * 0.92) {
        return;
      }
      item.el.classList.add('tk-reveal');
      item.el.style.setProperty('--tk-delay', item.delay + 'ms');
      pendingCards.push(item.el);
    });

    if (pendingCards.length === 0) return;

    var cardObserver = new window.IntersectionObserver(
      function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-revealed');
            cardObserver.unobserve(entry.target);
          }
        });
      },
      { rootMargin: '0px 0px -36px 0px', threshold: 0.06 }
    );

    pendingCards.forEach(function (el) {
      cardObserver.observe(el);
    });
  }

  function initScenery() {
    applyPageSurfaces();
    enhanceHomeHero();
    enhanceInnerHero();
    insertSectionWaves();
    enhanceSectionOrnaments();
    enhanceFooterMeadow();
    enhanceMicroHoverAndReveal();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initScenery);
  } else {
    initScenery();
  }
})();
