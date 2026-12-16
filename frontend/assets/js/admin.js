(function () {
  'use strict';

  var CATEGORY_CHIP_MAP = {
    Kegiatan: 'chip-sage',
    Pengumuman: 'chip-sun',
    Parenting: 'chip-peach',
    Prestasi: 'chip-sun',
  };
  var CATEGORY_BADGE_MAP = {
    Kegiatan: 'text-bg-success',
    Pengumuman: 'text-bg-warning',
    Parenting: 'text-bg-info',
    Prestasi: 'text-bg-primary',
  };
  var PPDB_STATUS_META = {
    baru: { label: 'Baru', badgeClass: 'text-bg-info' },
    verifikasi: { label: 'Verifikasi', badgeClass: 'text-bg-warning' },
    diterima: { label: 'Diterima', badgeClass: 'text-bg-success' },
    ditolak: { label: 'Ditolak', badgeClass: 'text-bg-danger' },
  };
  var CONTACT_STATUS_META = {
    belum_dibaca: { label: 'Belum Dibaca', badgeClass: 'text-bg-warning' },
    sudah_dibaca: { label: 'Sudah Dibaca', badgeClass: 'text-bg-info' },
    ditindaklanjuti: { label: 'Ditindaklanjuti', badgeClass: 'text-bg-success' },
  };
  var TAB_LABELS = {
    ppdb: 'Pendaftaran PPDB',
    payments: 'Verifikasi Pembayaran',
    news: 'Berita & Pengumuman',
    contacts: 'Pesan Kontak',
    appearance: 'Tampilan & Foto',
  };
  var DOC_TYPE_LABELS = {
    akta: 'Akta Kelahiran',
    kk: 'Kartu Keluarga (KK)',
    foto: 'Pas Foto 3x4',
    bukti_bayar: 'Bukti Pembayaran Transfer',
  };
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

  var SESSION_EXPIRED_MESSAGE = 'Sesi admin telah berakhir. Silakan masuk kembali.';

  // DOM References: Header & Auth
  var userBar = document.getElementById('admin-user-bar');
  var userBadge = document.getElementById('admin-user-badge');
  var logoutBtn = document.getElementById('admin-logout-btn');
  var loginSection = document.getElementById('admin-login-section');
  var dashboardSection = document.getElementById('admin-dashboard-section');
  var loginForm = document.getElementById('admin-login-form');
  var loginAlert = document.getElementById('admin-login-alert');
  var identifierInput = document.getElementById('admin-identifier');
  var passwordInput = document.getElementById('admin-password');
  var passwordToggleBtn = document.getElementById('admin-password-toggle');
  var loginSubmitBtn = document.getElementById('admin-login-submit');

  // Tabs & Sidebar Metadata
  var tabButtons = Array.prototype.slice.call(document.querySelectorAll('[data-admin-tab]'));
  var breadcrumbActiveEl = document.getElementById('admin-breadcrumb-active');
  var sidebarBadgePpdb = document.getElementById('sidebar-badge-ppdb');
  var sidebarBadgePayments = document.getElementById('sidebar-badge-payments');
  var sidebarBadgeNews = document.getElementById('sidebar-badge-news');
  var sidebarBadgeContacts = document.getElementById('sidebar-badge-contacts');
  var tabPanels = {
    ppdb: document.getElementById('panel-ppdb'),
    payments: document.getElementById('panel-payments'),
    news: document.getElementById('panel-news'),
    contacts: document.getElementById('panel-contacts'),
    appearance: document.getElementById('panel-appearance'),
  };

  // PPDB Panel DOM
  var ppdbRefreshBtn = document.getElementById('ppdb-refresh-btn');
  var ppdbExportCsvBtn = document.getElementById('ppdb-export-csv-btn');
  var ppdbSearchInput = document.getElementById('ppdb-search');
  var ppdbStatusSelect = document.getElementById('ppdb-filter-status');
  var ppdbKelompokSelect = document.getElementById('ppdb-filter-kelompok');
  var ppdbProgramSelect = document.getElementById('ppdb-filter-program');
  var ppdbResetFilterBtn = document.getElementById('ppdb-reset-filter-btn');
  var ppdbCountInfo = document.getElementById('ppdb-count-info');
  var ppdbLoadingEl = document.getElementById('ppdb-loading');
  var ppdbErrorEl = document.getElementById('ppdb-error');
  var ppdbErrorMsg = document.getElementById('ppdb-error-msg');
  var ppdbRetryBtn = document.getElementById('ppdb-retry-btn');
  var ppdbEmptyEl = document.getElementById('ppdb-empty');
  var ppdbTableWrap = document.getElementById('ppdb-table-wrap');
  var ppdbTableBody = document.getElementById('ppdb-table-body');
  var ppdbPagination = document.getElementById('ppdb-pagination');
  var statPpdbTotal = document.getElementById('stat-ppdb-total');
  var statPpdbBaru = document.getElementById('stat-ppdb-baru');
  var statPpdbVerifikasi = document.getElementById('stat-ppdb-verifikasi');
  var statPpdbDiterima = document.getElementById('stat-ppdb-diterima');
  var statPpdbDitolak = document.getElementById('stat-ppdb-ditolak');

  // News Panel DOM
  var newsRefreshBtn = document.getElementById('admin-news-refresh-btn');
  var newsCreateBtn = document.getElementById('news-create-btn');
  var newsSearchInput = document.getElementById('admin-news-search');
  var newsCategorySelect = document.getElementById('admin-news-category');
  var newsStatusSelect = document.getElementById('admin-news-status');
  var newsCountInfo = document.getElementById('admin-news-count-info');
  var newsLoadingEl = document.getElementById('admin-news-loading');
  var newsErrorEl = document.getElementById('admin-news-error');
  var newsErrorMsg = document.getElementById('admin-news-error-msg');
  var newsRetryBtn = document.getElementById('admin-news-retry-btn');
  var newsEmptyEl = document.getElementById('admin-news-empty');
  var newsTableWrap = document.getElementById('admin-news-table-wrap');
  var newsTableBody = document.getElementById('admin-news-table-body');
  var newsPagination = document.getElementById('admin-news-pagination');

  // Contacts Panel DOM
  var contactsRefreshBtn = document.getElementById('admin-contacts-refresh-btn');
  var contactFilterBtns = Array.prototype.slice.call(document.querySelectorAll('[data-contact-status]'));
  var contactsSearchInput = document.getElementById('admin-contacts-search');
  var contactsCountInfo = document.getElementById('admin-contacts-count-info');
  var contactsLoadingEl = document.getElementById('admin-contacts-loading');
  var contactsErrorEl = document.getElementById('admin-contacts-error');
  var contactsErrorMsg = document.getElementById('admin-contacts-error-msg');
  var contactsRetryBtn = document.getElementById('admin-contacts-retry-btn');
  var contactsEmptyEl = document.getElementById('admin-contacts-empty');
  var contactsListEl = document.getElementById('admin-contacts-list');
  var contactsPagination = document.getElementById('admin-contacts-pagination');
  var contactBadgeBelum = document.getElementById('contact-badge-belum');
  var contactBadgeSudah = document.getElementById('contact-badge-sudah');
  var contactBadgeTindak = document.getElementById('contact-badge-tindak');

  // PPDB Detail Modal DOM
  var ppdbModal = document.getElementById('admin-ppdb-modal');
  var ppdbModalClose = document.getElementById('admin-ppdb-modal-close');
  var ppdbModalCode = document.getElementById('admin-ppdb-modal-code');
  var ppdbModalStatusBadge = document.getElementById('admin-ppdb-modal-status-badge');
  var ppdbModalLoading = document.getElementById('admin-ppdb-modal-loading');
  var ppdbModalContent = document.getElementById('admin-ppdb-modal-content');
  var ppdbMetaText = document.getElementById('admin-ppdb-meta-text');
  var ppdbModalBody = document.getElementById('admin-ppdb-modal-body');
  var ppdbPrintBtn = document.getElementById('admin-ppdb-print-btn');
  var ppdbDeleteBtn = document.getElementById('admin-ppdb-delete-btn');
  var ppdbDocPreview = document.getElementById('admin-ppdb-doc-preview');
  var ppdbDocPreviewTitle = document.getElementById('admin-ppdb-doc-preview-title');
  var ppdbDocPreviewOpen = document.getElementById('admin-ppdb-doc-preview-open');
  var ppdbDocPreviewClose = document.getElementById('admin-ppdb-doc-preview-close');
  var ppdbDocPreviewStage = document.getElementById('admin-ppdb-doc-preview-stage');
  var ppdbStatusForm = document.getElementById('admin-ppdb-status-form');
  var ppdbStatusAlert = document.getElementById('admin-ppdb-status-alert');
  var ppdbModalStatusSelect = document.getElementById('admin-ppdb-status-select');
  var ppdbNotesInput = document.getElementById('admin-ppdb-notes-input');
  var ppdbStatusSubmit = document.getElementById('admin-ppdb-status-submit');
  var printSheetEl = document.getElementById('ppdb-print-sheet');

  // News Modal DOM
  var newsModal = document.getElementById('admin-news-modal');
  var newsModalTitle = document.getElementById('admin-news-modal-title');
  var newsModalClose = document.getElementById('admin-news-modal-close');
  var newsModalCancel = document.getElementById('admin-news-modal-cancel');
  var newsFormAlert = document.getElementById('admin-news-form-alert');
  var newsForm = document.getElementById('admin-news-form');
  var newsTitleInput = document.getElementById('news-form-title');
  var newsSlugInput = document.getElementById('news-form-slug');
  var newsCategoryInput = document.getElementById('news-form-category');
  var newsAuthorInput = document.getElementById('news-form-author');
  var newsDateInput = document.getElementById('news-form-date');
  var newsImageUrlInput = document.getElementById('news-form-image-url');
  var newsImageAltInput = document.getElementById('news-form-image-alt');
  var newsPlaceholderInput = document.getElementById('news-form-placeholder');
  var newsExcerptInput = document.getElementById('news-form-excerpt');
  var newsParagraphsInput = document.getElementById('news-form-paragraphs');
  var newsPublishedInput = document.getElementById('news-form-published');
  var newsFeaturedInput = document.getElementById('news-form-featured');
  var newsFormSubmit = document.getElementById('admin-news-form-submit');
  var newsImageFileInput = document.getElementById('news-form-image-file');
  var newsUploadBtn = document.getElementById('news-form-upload-btn');
  var newsRemovePhotoBtn = document.getElementById('news-form-remove-photo-btn');
  var newsUploadStatus = document.getElementById('news-upload-status');
  var newsImagePreviewWrap = document.getElementById('news-image-preview-wrap');
  var newsImagePreviewImg = document.getElementById('news-image-preview-img');
  var cmsModal = document.getElementById('admin-cms-modal');
  var paymentModal = document.getElementById('admin-payment-modal');

  // Confirm Modal DOM
  var confirmModal = document.getElementById('admin-confirm-modal');
  var confirmTitleEl = document.getElementById('admin-confirm-title');
  var confirmMessageEl = document.getElementById('admin-confirm-message');
  var confirmCloseBtn = document.getElementById('admin-confirm-close');
  var confirmCancelBtn = document.getElementById('admin-confirm-cancel');
  var confirmOkBtn = document.getElementById('admin-confirm-ok');

  // Application State
  var state = {
    admin: null,
    activeTab: 'ppdb',
    isLoggingIn: false,
    ppdb: {
      page: 1,
      limit: 10,
      search: '',
      status: '',
      kelompok: '',
      program: '',
      items: [],
      requestSeq: 0,
      searchTimer: null,
      currentDetail: null,
      detailSeq: 0,
      isUpdatingStatus: false,
      isExporting: false,
      activePreviewUrl: null,
    },
    news: {
      page: 1,
      limit: 10,
      search: '',
      category: 'Semua',
      status: '',
      items: [],
      requestSeq: 0,
      searchTimer: null,
      editingId: null,
      isSaving: false,
      isUploadingPhoto: false,
      pendingUploadedMediaIds: [],
    },
    contacts: {
      page: 1,
      limit: 10,
      search: '',
      status: '',
      items: [],
      requestSeq: 0,
      searchTimer: null,
    },
    modalStack: [],
    confirmAction: null,
    isConfirming: false,
    tabLoadHooks: {},
    loginHooks: [],
    logoutHooks: [],
    modalCloseHooks: [],
  };

  // Shared Utilities
  function escapeHtml(str) {
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function safeCategoryBadgeClass(category) {
    return CATEGORY_BADGE_MAP[category] || 'text-bg-secondary';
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

  function resolveAdminPreviewSrc(url) {
    var safe = safeImageUrl(url);
    if (!safe) return '';
    if (safe.indexOf('assets/') === 0) {
      return '/' + safe;
    }
    return safe;
  }

  function extractMediaId(url) {
    var match = /^\/api\/media\/([0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12})$/i.exec(
      String(url || '').trim()
    );
    return match ? match[1].toLowerCase() : null;
  }

  function cleanupUnreferencedMediaList(mediaIds, keepUrl) {
    if (!window.ABA_API || typeof window.ABA_API.deleteAdminMedia !== 'function') return;
    var keepId = extractMediaId(keepUrl);
    (mediaIds || []).forEach(function (id) {
      if (id && id !== keepId) {
        window.ABA_API.deleteAdminMedia(id).catch(function () {});
      }
    });
  }

  function buildSafeWaLink(phone, prefillText) {
    var digits = String(phone || '').replace(/[\s\-().+]/g, '');
    if (!digits) return '';
    if (digits.charAt(0) === '0') {
      digits = '62' + digits.slice(1);
    }
    if (!/^\d{8,15}$/.test(digits)) return '';
    var query = prefillText ? '?text=' + encodeURIComponent(prefillText) : '';
    var href = 'https://wa.me/' + digits + query;
    return href.indexOf('https://wa.me/') === 0 ? href : '';
  }

  function buildSafeContactReplyLink(senderContact, senderName, topic) {
    var raw = String(senderContact || '').trim();
    if (!raw || /[\u0000-\u001f\u007f]/.test(raw)) return null;

    if (raw.indexOf('@') !== -1) {
      if (!/^[^\s@<>'"\\?&/]+@[^\s@<>'"\\?&/]+\.[^\s@<>'"\\?&/]+$/.test(raw)) {
        return null;
      }
      var subject = 'Balasan: ' + (topic || "Informasi BA 'Aisyiyah Pacitan");
      var mailHref = 'mailto:' + raw + '?subject=' + encodeURIComponent(subject);
      return {
        href: mailHref,
        label: 'Balas Email',
        icon: 'mail',
        external: false,
      };
    }

    var waText =
      "Assalamu'alaikum " +
      (senderName || 'Bapak/Ibu') +
      ', menindaklanjuti pesan Anda mengenai ' +
      (topic || 'informasi sekolah') +
      ':';
    var waHref = buildSafeWaLink(raw, waText);
    if (!waHref) return null;

    return {
      href: waHref,
      label: 'Balas WhatsApp',
      icon: 'message-circle',
      external: true,
    };
  }

  function formatDateId(isoDate) {
    if (!isoDate || typeof isoDate !== 'string') return '-';
    var match = /^(\d{4})-(\d{2})-(\d{2})/.exec(isoDate.trim());
    if (!match) return isoDate;
    var year = match[1];
    var mIdx = parseInt(match[2], 10) - 1;
    var day = parseInt(match[3], 10);
    var monthName = MONTHS_ID[mIdx] || match[2];
    return day + ' ' + monthName + ' ' + year;
  }

  function formatDateTimeId(isoString) {
    if (!isoString) return '-';
    var dt = new Date(isoString);
    if (isNaN(dt.getTime())) return String(isoString);
    return dt.toLocaleDateString('id-ID', {
      day: '2-digit',
      month: 'short',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit',
    });
  }

  function getTodayJakartaIso() {
    try {
      var parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'Asia/Jakarta',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
      }).formatToParts(new Date());
      var map = {};
      parts.forEach(function (part) {
        map[part.type] = part.value;
      });
      if (map.year && map.month && map.day) {
        return map.year + '-' + map.month + '-' + map.day;
      }
    } catch (err) {
      // Fallback below
    }
    return new Date().toISOString().slice(0, 10);
  }

  function formatBytes(bytes) {
    var num = Number(bytes || 0);
    if (num < 1024) return num + ' B';
    if (num < 1024 * 1024) return (num / 1024).toFixed(1) + ' KB';
    return (num / (1024 * 1024)).toFixed(2) + ' MB';
  }

  function formatGroupLabel(kelompok) {
    if (kelompok === 'kelompok-a') return 'Kelompok A';
    if (kelompok === 'kelompok-b') return 'Kelompok B';
    return kelompok || '-';
  }

  function toast(message, type) {
    if (window.ABA && typeof window.ABA.toast === 'function') {
      window.ABA.toast(message, type);
    }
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

  function setAlertBox(el, message) {
    if (!el) return;
    if (message) {
      el.textContent = message;
      el.hidden = false;
    } else {
      el.textContent = '';
      el.hidden = true;
    }
  }

  function setFieldError(inputEl, errId, message) {
    var errEl = errId ? document.getElementById(errId) : null;
    if (inputEl) {
      inputEl.classList.toggle('is-error', Boolean(message));
      inputEl.classList.toggle('is-invalid', Boolean(message));
      if (message) {
        inputEl.setAttribute('aria-invalid', 'true');
      } else {
        inputEl.removeAttribute('aria-invalid');
      }
    }
    if (errEl) {
      errEl.textContent = message || '';
      errEl.hidden = !message;
    }
  }

  function triggerBlobDownload(blob, filename) {
    var url = URL.createObjectURL(blob);
    var link = document.createElement('a');
    link.href = url;
    link.download = filename || 'unduhan';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    setTimeout(function () {
      URL.revokeObjectURL(url);
    }, 1000);
  }

  function revokeActivePreviewUrl() {
    if (state.ppdb.activePreviewUrl) {
      URL.revokeObjectURL(state.ppdb.activePreviewUrl);
      state.ppdb.activePreviewUrl = null;
    }
    if (ppdbDocPreviewStage) {
      ppdbDocPreviewStage.innerHTML = '';
    }
    if (ppdbDocPreviewOpen) {
      ppdbDocPreviewOpen.setAttribute('href', '#');
    }
    if (ppdbDocPreview) {
      ppdbDocPreview.hidden = true;
    }
  }

  // Unified Bootstrap 5 / AdminLTE Pagination Renderer
  function renderPagination(navEl, currentPage, totalPages, onPageSelect) {
    if (!navEl) return;
    if (!totalPages || totalPages <= 1) {
      navEl.innerHTML = '';
      return;
    }

    var itemsHtml =
      '<li class="page-item' + (currentPage <= 1 ? ' disabled' : '') + '">' +
      '<button type="button" data-page-move="prev" ' +
      (currentPage <= 1 ? 'disabled ' : '') +
      'class="page-link">Sebelumnya</button>' +
      '</li>';

    for (var p = 1; p <= totalPages; p += 1) {
      var isCurrent = p === currentPage;
      itemsHtml +=
        '<li class="page-item' + (isCurrent ? ' active' : '') + '">' +
        '<button type="button" data-page-num="' +
        p +
        '" ' +
        (isCurrent ? 'aria-current="page" ' : '') +
        'class="page-link">' +
        p +
        '</button>' +
        '</li>';
    }

    itemsHtml +=
      '<li class="page-item' + (currentPage >= totalPages ? ' disabled' : '') + '">' +
      '<button type="button" data-page-move="next" ' +
      (currentPage >= totalPages ? 'disabled ' : '') +
      'class="page-link">Berikutnya</button>' +
      '</li>';

    navEl.innerHTML = '<ul class="pagination justify-content-center flex-wrap mb-0">' + itemsHtml + '</ul>';

    navEl.querySelectorAll('[data-page-num]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var nextPage = Number(btn.getAttribute('data-page-num'));
        if (nextPage && nextPage !== currentPage) {
          onPageSelect(nextPage);
        }
      });
    });

    var prevBtn = navEl.querySelector('[data-page-move="prev"]');
    var nextBtn = navEl.querySelector('[data-page-move="next"]');
    if (prevBtn) {
      prevBtn.addEventListener('click', function () {
        if (currentPage > 1) onPageSelect(currentPage - 1);
      });
    }
    if (nextBtn) {
      nextBtn.addEventListener('click', function () {
        if (currentPage < totalPages) onPageSelect(currentPage + 1);
      });
    }
  }

  // Modal Management with Focus Trap & Escape Handling
  function getTopModalEntry() {
    if (state.modalStack.length === 0) return null;
    return state.modalStack[state.modalStack.length - 1];
  }

  function getFocusableElements(container) {
    if (!container) return [];
    return Array.prototype.slice
      .call(
        container.querySelectorAll(
          'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )
      )
      .filter(function (el) {
        return !el.hidden && el.offsetParent !== null;
      });
  }

  function openModal(modalEl, initialFocusEl) {
    if (!modalEl) return;
    var existingIndex = state.modalStack.findIndex(function (entry) {
      return entry.el === modalEl;
    });
    if (existingIndex === -1) {
      state.modalStack.push({
        el: modalEl,
        restoreFocusEl: document.activeElement,
      });
    }
    modalEl.hidden = false;
    document.body.style.overflow = 'hidden';

    var focusTarget = initialFocusEl || getFocusableElements(modalEl)[0];
    if (focusTarget && typeof focusTarget.focus === 'function') {
      focusTarget.focus();
    }
  }

  function closeModal(modalEl, skipRestoreFocus) {
    if (!modalEl || modalEl.hidden) return;
    modalEl.hidden = true;

    if (modalEl === ppdbModal) {
      revokeActivePreviewUrl();
      state.ppdb.currentDetail = null;
      if (printSheetEl) {
        printSheetEl.innerHTML = '';
      }
      if (ppdbModalBody) {
        ppdbModalBody.innerHTML = '';
      }
    } else if (modalEl === newsModal) {
      if (state.news.pendingUploadedMediaIds.length > 0) {
        cleanupUnreferencedMediaList(state.news.pendingUploadedMediaIds, null);
        state.news.pendingUploadedMediaIds = [];
      }
    } else if (modalEl === confirmModal) {
      state.confirmAction = null;
    }

    state.modalCloseHooks.forEach(function (hook) {
      try {
        hook(modalEl);
      } catch (err) {
        // Ignore hook cleanup error
      }
    });

    var idx = state.modalStack.findIndex(function (entry) {
      return entry.el === modalEl;
    });
    var popped = null;
    if (idx !== -1) {
      popped = state.modalStack.splice(idx, 1)[0];
    }

    if (state.modalStack.length === 0) {
      document.body.style.overflow = '';
    }

    if (!skipRestoreFocus && popped && popped.restoreFocusEl && typeof popped.restoreFocusEl.focus === 'function') {
      if (document.body.contains(popped.restoreFocusEl) && popped.restoreFocusEl.offsetParent !== null) {
        popped.restoreFocusEl.focus();
      }
    }
  }

  function closeAllModals() {
    while (state.modalStack.length > 0) {
      var top = state.modalStack[state.modalStack.length - 1];
      closeModal(top.el, true);
    }
    [ppdbModal, paymentModal, newsModal, cmsModal, confirmModal].forEach(function (el) {
      if (el && !el.hidden) {
        el.hidden = true;
      }
    });
    revokeActivePreviewUrl();
    state.ppdb.currentDetail = null;
    state.confirmAction = null;
    document.body.style.overflow = '';
  }

  function openConfirmDialog(options) {
    if (!confirmModal) return;
    if (confirmTitleEl) {
      confirmTitleEl.textContent = (options && options.title) || 'Konfirmasi Penghapusan';
    }
    if (confirmMessageEl) {
      confirmMessageEl.textContent = (options && options.message) || 'Apakah Anda yakin ingin menghapus data ini?';
    }
    if (confirmOkBtn) {
      confirmOkBtn.textContent = (options && options.confirmLabel) || 'Ya, Hapus';
      confirmOkBtn.disabled = false;
    }
    state.confirmAction = options && typeof options.onConfirm === 'function' ? options.onConfirm : null;
    openModal(confirmModal, confirmCancelBtn || confirmCloseBtn);
  }

  [
    [ppdbModal, ppdbModalClose],
    [newsModal, newsModalClose],
    [confirmModal, confirmCloseBtn],
  ].forEach(function (pair) {
    var modalEl = pair[0];
    var closeBtn = pair[1];
    if (!modalEl) return;
    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        closeModal(modalEl);
      });
    }
    modalEl.addEventListener('click', function (e) {
      if (e.target === modalEl) {
        closeModal(modalEl);
      }
    });
  });

  if (newsModalCancel) {
    newsModalCancel.addEventListener('click', function () {
      closeModal(newsModal);
    });
  }
  if (confirmCancelBtn) {
    confirmCancelBtn.addEventListener('click', function () {
      closeModal(confirmModal);
    });
  }
  if (confirmOkBtn) {
    confirmOkBtn.addEventListener('click', async function () {
      if (state.isConfirming || typeof state.confirmAction !== 'function') return;
      var action = state.confirmAction;
      var origText = confirmOkBtn.textContent;
      state.isConfirming = true;
      confirmOkBtn.disabled = true;
      confirmOkBtn.textContent = 'Menghapus...';
      try {
        await action();
      } finally {
        state.isConfirming = false;
        confirmOkBtn.disabled = false;
        confirmOkBtn.textContent = origText;
      }
    });
  }

  document.addEventListener('keydown', function (e) {
    var topEntry = getTopModalEntry();
    if (!topEntry || topEntry.el.hidden) return;

    if (e.key === 'Escape') {
      e.preventDefault();
      closeModal(topEntry.el);
      return;
    }

    if (e.key === 'Tab') {
      var focusables = getFocusableElements(topEntry.el);
      if (focusables.length === 0) return;
      var first = focusables[0];
      var last = focusables[focusables.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault();
        last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault();
        first.focus();
      }
    }
  });

  function clearSearchTimersAndInvalidateRequests() {
    state.ppdb.requestSeq += 1;
    state.ppdb.detailSeq += 1;
    state.news.requestSeq += 1;
    state.contacts.requestSeq += 1;

    [state.ppdb, state.news, state.contacts].forEach(function (moduleState) {
      if (moduleState.searchTimer) {
        clearTimeout(moduleState.searchTimer);
        moduleState.searchTimer = null;
      }
      moduleState.items = [];
    });
    state.ppdb.currentDetail = null;
  }

  // View State Switching (Login vs Dashboard)
  function showLoginView(alertMessage) {
    clearSearchTimersAndInvalidateRequests();
    closeAllModals();
    state.admin = null;
    [printSheetEl, ppdbTableBody, ppdbModalBody, newsTableBody, contactsListEl].forEach(function (el) {
      if (el) el.innerHTML = '';
    });
    state.logoutHooks.forEach(function (hook) {
      try {
        hook();
      } catch (err) {
        // Ignore logout cleanup error
      }
    });
    [sidebarBadgePpdb, sidebarBadgePayments, sidebarBadgeNews, sidebarBadgeContacts].forEach(function (badgeEl) {
      if (badgeEl) {
        badgeEl.textContent = '0';
        badgeEl.hidden = true;
      }
    });
    document.body.classList.remove('sidebar-open');
    if (dashboardSection) dashboardSection.hidden = true;
    if (userBar) userBar.hidden = true;
    if (userBadge) userBadge.textContent = 'Admin TU';
    if (loginSection) loginSection.hidden = false;
    setAlertBox(loginAlert, alertMessage || '');
    refreshIcons(loginSection);
    if (identifierInput) {
      identifierInput.focus();
    }
  }

  function showDashboardView(admin) {
    state.admin = admin || {};
    setAlertBox(loginAlert, '');
    if (loginSection) loginSection.hidden = true;
    if (dashboardSection) dashboardSection.hidden = false;
    if (userBar) userBar.hidden = false;
    if (userBadge) {
      userBadge.textContent = (admin && (admin.fullName || admin.username)) || 'Admin TU';
    }
    refreshIcons();
    state.loginHooks.forEach(function (hook) {
      try {
        hook(state.admin);
      } catch (err) {
        // Ignore login hook error
      }
    });
  }

  function handleUnauthorizedSession() {
    showLoginView(SESSION_EXPIRED_MESSAGE);
  }

  // Tab Switching (AdminLTE Sidebar Menu)
  function switchTab(tabKey, shouldLoad) {
    if (!tabPanels[tabKey]) return;
    state.activeTab = tabKey;

    tabButtons.forEach(function (btn) {
      var active = btn.getAttribute('data-admin-tab') === tabKey;
      btn.setAttribute('aria-selected', String(active));
      btn.setAttribute('tabindex', active ? '0' : '-1');
      btn.classList.toggle('active', active);
    });

    if (breadcrumbActiveEl) {
      breadcrumbActiveEl.textContent = TAB_LABELS[tabKey] || 'Dashboard';
    }

    // Close mobile sidebar overlay when picking a tab on narrow screens
    if (window.innerWidth < 992 && document.body.classList.contains('sidebar-open')) {
      document.body.classList.remove('sidebar-open');
      document.body.classList.add('sidebar-collapse');
    }

    Object.keys(tabPanels).forEach(function (key) {
      var panel = tabPanels[key];
      if (panel) {
        panel.hidden = key !== tabKey;
      }
    });

    if (shouldLoad !== false && state.admin) {
      if (tabKey === 'ppdb') {
        loadPpdbList();
      } else if (tabKey === 'news') {
        loadAdminNewsList();
      } else if (tabKey === 'contacts') {
        loadAdminContactsList();
      } else if (typeof state.tabLoadHooks[tabKey] === 'function') {
        state.tabLoadHooks[tabKey]();
      }
    }
  }

  tabButtons.forEach(function (btn, idx) {
    btn.addEventListener('click', function () {
      switchTab(btn.getAttribute('data-admin-tab'), true);
    });

    btn.addEventListener('keydown', function (e) {
      var nextIdx = null;
      if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
        nextIdx = (idx + 1) % tabButtons.length;
      } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
        nextIdx = (idx - 1 + tabButtons.length) % tabButtons.length;
      }
      if (nextIdx !== null) {
        e.preventDefault();
        var nextBtn = tabButtons[nextIdx];
        nextBtn.focus();
        switchTab(nextBtn.getAttribute('data-admin-tab'), true);
      }
    });
  });

  // =========================================================================
  // MODULE 1: PPDB REGISTRATIONS
  // =========================================================================
  function getPpdbFilterParams(includePagination) {
    var params = {};
    if (includePagination) {
      params.page = state.ppdb.page;
      params.limit = state.ppdb.limit;
    }
    if (state.ppdb.search.trim()) params.search = state.ppdb.search.trim();
    if (state.ppdb.status) params.status = state.ppdb.status;
    if (state.ppdb.kelompok) params.kelompok = state.ppdb.kelompok;
    if (state.ppdb.program) params.program = state.ppdb.program;
    return params;
  }

  function renderPpdbStats(summary) {
    var s = summary || {};
    var baruCount = Number(s.baru || 0);
    if (statPpdbTotal) statPpdbTotal.textContent = String(Number(s.total || 0));
    if (statPpdbBaru) statPpdbBaru.textContent = String(baruCount);
    if (statPpdbVerifikasi) statPpdbVerifikasi.textContent = String(Number(s.verifikasi || 0));
    if (statPpdbDiterima) statPpdbDiterima.textContent = String(Number(s.diterima || 0));
    if (statPpdbDitolak) statPpdbDitolak.textContent = String(Number(s.ditolak || 0));
    if (sidebarBadgePpdb) {
      sidebarBadgePpdb.textContent = String(baruCount);
      sidebarBadgePpdb.hidden = baruCount <= 0;
    }
  }

  function renderPpdbStatusChip(status) {
    var meta = PPDB_STATUS_META[status] || { label: status || '-', badgeClass: 'text-bg-secondary' };
    return '<span class="badge ' + escapeHtml(meta.badgeClass) + '">' + escapeHtml(meta.label) + '</span>';
  }

  function setPpdbPanelView(mode, errorText) {
    if (ppdbLoadingEl) ppdbLoadingEl.hidden = mode !== 'loading';
    if (ppdbErrorEl) ppdbErrorEl.hidden = mode !== 'error';
    if (ppdbEmptyEl) ppdbEmptyEl.hidden = mode !== 'empty';
    if (ppdbTableWrap) ppdbTableWrap.hidden = mode !== 'table';
    if (mode === 'error' && ppdbErrorMsg) {
      ppdbErrorMsg.textContent = errorText || 'Terjadi gangguan saat memuat daftar pendaftaran.';
    }
  }

  function renderPpdbTable(items) {
    if (!ppdbTableBody) return;

    ppdbTableBody.innerHTML = items
      .map(function (item) {
        var dupChip = item.hasDuplicateNik
          ? '<span class="badge text-bg-danger mt-1">NIK Duplikat</span>'
          : '';
        var isSimple = item.registrationMode === 'ringkas';
        var proofChip = item.hasPaymentProof
          ? '<span class="badge text-bg-success mt-1">Bukti Bayar Ada</span>'
          : isSimple
          ? '<span class="badge text-bg-secondary mt-1">Belum Bukti Bayar</span>'
          : '';
        var parentNames = item.namaOrangTua || [item.ayahName, item.ibuName].filter(Boolean).join(' & ');
        var waLink = buildSafeWaLink(item.noWhatsapp, '');
        var waHtml = waLink
          ? '<a href="' +
            escapeHtml(waLink) +
            '" target="_blank" rel="noopener noreferrer" class="d-inline-flex align-items-center small fw-semibold link-success text-decoration-underline" style="min-height:44px;">' +
            escapeHtml(item.noWhatsapp) +
            '</a>'
          : '<span class="small text-body-secondary">' + escapeHtml(item.noWhatsapp || '-') + '</span>';

        return (
          '<tr>' +
          '  <td class="ps-3 align-top">' +
          '    <span class="fw-bold d-block">' + escapeHtml(item.regCode) + '</span>' +
          '    <span class="small text-body-secondary">' + escapeHtml(String(item.documentCount || 0)) + ' berkas</span>' +
          '    <div>' + proofChip + '</div>' +
          '  </td>' +
          '  <td class="align-top">' +
          '    <div class="fw-semibold">' + escapeHtml(item.namaAnak) + '</div>' +
          (item.nikAnak
            ? '<div class="small text-body-secondary font-monospace">' + escapeHtml(item.nikAnak) + '</div>'
            : '<div class="small text-body-secondary text-truncate" style="max-width: 220px;">' + escapeHtml(item.alamatJalan || '-') + '</div>') +
          dupChip +
          '  </td>' +
          '  <td class="align-top">' +
          (isSimple
            ? '<div class="fw-medium">Formulir Ringkas</div><div class="small text-body-secondary">4 Kolom + Bukti Transfer</div>'
            : '<div class="fw-medium">' + escapeHtml(formatGroupLabel(item.kelompokBelajar)) + '</div><div class="small text-body-secondary">' + escapeHtml(item.programKelas || '-') + '</div>') +
          '  </td>' +
          '  <td class="align-top">' +
          '    <div class="fw-medium">' + escapeHtml(parentNames || '-') + '</div>' +
          '    <div>' + waHtml + '</div>' +
          '  </td>' +
          '  <td class="align-top">' + renderPpdbStatusChip(item.status) + '</td>' +
          '  <td class="align-top small text-body-secondary text-nowrap">' + escapeHtml(formatDateTimeId(item.createdAt)) + '</td>' +
          '  <td class="pe-3 align-top text-end">' +
          '    <button type="button" data-ppdb-detail="' + escapeHtml(item.id) + '" class="btn btn-outline-primary btn-sm">Detail</button>' +
          '  </td>' +
          '</tr>'
        );
      })
      .join('');

    ppdbTableBody.querySelectorAll('[data-ppdb-detail]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = btn.getAttribute('data-ppdb-detail');
        if (id) openPpdbDetail(id);
      });
    });
  }

  async function loadPpdbList() {
    if (!window.ABA_API) return;
    var seq = ++state.ppdb.requestSeq;
    setPpdbPanelView('loading');
    if (ppdbCountInfo) ppdbCountInfo.textContent = 'Memuat data pendaftaran...';

    try {
      var res = await window.ABA_API.getAdminPpdbList(getPpdbFilterParams(true));
      if (seq !== state.ppdb.requestSeq) return;

      var items = Array.isArray(res && res.data) ? res.data : [];
      var meta = (res && res.meta) || {};
      var total = typeof meta.total === 'number' ? meta.total : items.length;
      var totalPages = typeof meta.totalPages === 'number' ? meta.totalPages : 0;

      renderPpdbStats(meta.summary);

      if (totalPages > 0 && state.ppdb.page > totalPages) {
        state.ppdb.page = totalPages;
        loadPpdbList();
        return;
      }

      state.ppdb.items = items;
      if (ppdbCountInfo) {
        ppdbCountInfo.textContent = 'Menampilkan ' + items.length + ' dari ' + total + ' pendaftar';
      }

      if (items.length === 0) {
        setPpdbPanelView('empty');
        renderPagination(ppdbPagination, 1, 0, function () {});
        refreshIcons(tabPanels.ppdb);
        return;
      }

      renderPpdbTable(items);
      setPpdbPanelView('table');
      renderPagination(ppdbPagination, state.ppdb.page, totalPages, function (nextPage) {
        state.ppdb.page = nextPage;
        loadPpdbList();
      });
      refreshIcons(tabPanels.ppdb);
    } catch (err) {
      if (seq !== state.ppdb.requestSeq) return;
      if (err && err.status === 401) return;
      if (ppdbCountInfo) ppdbCountInfo.textContent = 'Gagal memuat data pendaftaran';
      setPpdbPanelView('error', err && err.message);
      renderPagination(ppdbPagination, 1, 0, function () {});
      refreshIcons(tabPanels.ppdb);
    }
  }

  function renderDetailGridSection(title, rows) {
    var rowsHtml = rows
      .map(function (pair) {
        return (
          '<div class="row admin-detail-row g-1 g-sm-3">' +
          '  <dt class="col-12 col-sm-4 small fw-semibold text-body-secondary">' + escapeHtml(pair[0]) + '</dt>' +
          '  <dd class="col-12 col-sm-8 small mb-0 text-break">' + escapeHtml(pair[1] == null || pair[1] === '' ? '-' : String(pair[1])) + '</dd>' +
          '</div>'
        );
      })
      .join('');

    return (
      '<section class="card mb-0">' +
      '  <div class="card-header py-2"><h3 class="card-title h6 fw-bold mb-0">' + escapeHtml(title) + '</h3></div>' +
      '  <div class="card-body py-2"><dl class="admin-detail-dl">' + rowsHtml + '</dl></div>' +
      '</section>'
    );
  }

  function buildFullAddressFromReg(reg) {
    var parts = [
      reg.alamatJalan,
      reg.alamatRt || reg.alamatRw ? 'RT ' + (reg.alamatRt || '-') + ' / RW ' + (reg.alamatRw || '-') : '',
      reg.desaKelurahan ? 'Desa/Kel. ' + reg.desaKelurahan : '',
      reg.kecamatan ? 'Kec. ' + reg.kecamatan : '',
      reg.kabupaten ? 'Kab. ' + reg.kabupaten : '',
      reg.kodePos || '',
    ].filter(Boolean);
    return parts.join(', ') || '-';
  }

  function buildStatementFromDetail(detail) {
    var reg = (detail && detail.registration) || {};
    var parents = (detail && detail.parents) || {};
    var signerChoice = reg.penandatanganPernyataan || 'Ayah';
    var fullAddress = buildFullAddressFromReg(reg);

    var signer = parents.ayah || {};
    var relation = ((signer.relationStatus || 'Ayah Kandung') + ' Calon Peserta Didik');

    if (signerChoice === 'Ibu') {
      signer = parents.ibu || {};
      relation = (signer.relationStatus || 'Ibu Kandung') + ' Calon Peserta Didik';
    } else if (signerChoice === 'Wali Lainnya') {
      signer = parents.wali || {};
      relation = signer.relationStatus || 'Wali Calon Peserta Didik';
    }

    return {
      signerChoice: signerChoice,
      signerName: signer.fullName || '-',
      signerJob: signer.occupation || '-',
      signerAddress: fullAddress,
      signerTelp: signer.phone || reg.noWhatsapp || '-',
      agama: reg.agamaAnak || 'Islam',
      gender: reg.jenisKelamin || '-',
      groupShort: formatGroupLabel(reg.kelompokBelajar),
      relation: relation,
    };
  }

  function renderPrintSheetFromDetail(detail) {
    if (!printSheetEl || !detail || !detail.registration) return;

    var reg = detail.registration;
    var parents = detail.parents || {};
    var ayah = parents.ayah || {};
    var ibu = parents.ibu || {};
    var wali = parents.wali || null;
    var fh = detail.familyHealth || {};
    var diseases = Array.isArray(detail.diseaseHistories) ? detail.diseaseHistories : [];
    var docs = Array.isArray(detail.documents) ? detail.documents : [];
    var statement = buildStatementFromDetail(detail);

    function rowHtml(label, value) {
      return '<tr><th>' + escapeHtml(label) + '</th><td>' + escapeHtml(value == null || value === '' ? '-' : String(value)) + '</td></tr>';
    }

    var kopHtml =
      '<div class="print-kop">' +
      '  <img src="/assets/images/logo/logo-aisyiyah.png" alt="Logo Aisyiyah" class="print-kop-logo">' +
      '  <div class="print-kop-text">' +
      '    <p class="print-kop-title">BUSTANUL ATHFAL \'AISYIYAH PACITAN</p>' +
      '    <p class="print-kop-sub">(STATUS TERAKREDITASI A)</p>' +
      '    <p class="print-kop-meta">Jln. H. Samanhudi No. 05 Telp. (0357) 882993 Pacitan</p>' +
      '    <p class="print-kop-meta">email : abapacitan@gmail.com - fb : Bustanul Athfal Aisyiyah Pacitan</p>' +
      '  </div>' +
      '</div>';

    var diseaseRows = diseases.map(function (d) {
      return {
        jenis: d.jenisPenyakit || '-',
        waktu: d.waktuMenderita || '-',
        lama: d.lamaMenderita || '-',
      };
    });
    while (diseaseRows.length < 3) {
      diseaseRows.push({ jenis: '-', waktu: '-', lama: '-' });
    }
    var diseaseTableHtml =
      '<table class="print-table print-grid-table">' +
      '  <thead><tr><th>Jenis Penyakit</th><th>Waktu Menderita</th><th>Lamanya Menderita</th></tr></thead>' +
      '  <tbody>' +
      diseaseRows
        .map(function (r) {
          return '<tr><td>' + escapeHtml(r.jenis) + '</td><td>' + escapeHtml(r.waktu) + '</td><td>' + escapeHtml(r.lama) + '</td></tr>';
        })
        .join('') +
      '  </tbody>' +
      '</table>';

    var submittedDateText = formatDateId(reg.createdAt ? String(reg.createdAt).slice(0, 10) : getTodayJakartaIso());
    var docsText =
      docs.length > 0
        ? docs
            .map(function (d) {
              return (DOC_TYPE_LABELS[d.docType] || d.docType) + ': ' + (d.originalName || '-');
            })
            .join(', ')
        : 'Belum ada bukti / berkas terlampir';

    if (reg.registrationMode === 'ringkas') {
      printSheetEl.innerHTML =
        kopHtml +
        '<div class="print-doc-heading">' +
        '  <p class="print-doc-title">BUKTI PENDAFTARAN PESERTA DIDIK BARU TA ' + escapeHtml(reg.academicYear || '2026/2027') + '</p>' +
        '  <p class="print-doc-ref">Kode Pendaftaran: <strong>' + escapeHtml(reg.regCode) + '</strong> | Tanggal Daftar: ' + escapeHtml(submittedDateText) + '</p>' +
        '</div>' +
        '<div class="print-section">' +
        '  <p class="print-section-title">DATA PENDAFTARAN CALON SISWA</p>' +
        '  <table class="print-table">' +
        rowHtml('1. Nama Anak', reg.namaAnak) +
        rowHtml('2. Nama Orang Tua', reg.namaOrangTua || '-') +
        rowHtml('3. Nomor Telepon', reg.noWhatsapp || '-') +
        rowHtml('4. Alamat', reg.alamatJalan || '-') +
        rowHtml('Status Pendaftaran', reg.status || 'baru') +
        rowHtml('Bukti Pembayaran / Berkas', docsText) +
        rowHtml('Catatan Admin', reg.adminNotes || '-') +
        '  </table>' +
        '</div>' +
        '<div class="print-section">' +
        '  <p style="font-size:12px;"><strong>Informasi Wawancara:</strong> Wawancara calon siswa akan dilaksanakan pada saat pembagian rapor. Pelaksanaannya akan dibantu dan didampingi oleh para guru TK.</p>' +
        '</div>';
      return;
    }

    var ttlAnak = (reg.tempatLahir || '-') + ', ' + formatDateId(reg.tanggalLahir);
    var ttlAyah = (ayah.birthPlace || '-') + ', ' + formatDateId(ayah.birthDate);
    var ttlIbu = (ibu.birthPlace || '-') + ', ' + formatDateId(ibu.birthDate);
    var alamatLengkap = buildFullAddressFromReg(reg);
    var seragamSummary =
      'Hijau: ' + (reg.ukuranHijau || '-') + ', Batik: ' + (reg.ukuranBatik || '-') + ', Olga: ' + (reg.ukuranOlga || '-');
    var imunList = Array.isArray(fh.imunisasi) ? fh.imunisasi.slice() : [];
    if (fh.imunisasiLainnya) {
      imunList.push(fh.imunisasiLainnya);
    }
    var imunText = imunList.length > 0 ? imunList.join(', ') : '-';

    var waliPrintRows = wali
      ? rowHtml(wali.relationStatus || 'Wali', (wali.fullName || '-') + ' | Pekerjaan: ' + (wali.occupation || '-') + ' | Telp: ' + (wali.phone || '-'))
      : '';

    var html =
      kopHtml +
      '<div class="print-doc-heading">' +
      '  <p class="print-doc-title">FORMULIR PENDAFTARAN PESERTA DIDIK BARU TA ' + escapeHtml(reg.academicYear || '2026/2027') + '</p>' +
      '  <p class="print-doc-ref">Kode Referensi: <strong>' + escapeHtml(reg.regCode) + '</strong> | Tanggal Daftar: ' + escapeHtml(submittedDateText) + '</p>' +
      '</div>' +
      '<div class="print-section">' +
      '  <p class="print-section-title">I. KARTU PENDAFTARAN, PROGRAM &amp; SERAGAM</p>' +
      '  <table class="print-table">' +
      rowHtml('Kelompok & Program', statement.groupShort + ' | ' + (reg.programKelas || '-')) +
      rowHtml('Nama Murid', reg.namaAnak) +
      rowHtml('Tempat & Tanggal Lahir', ttlAnak) +
      rowHtml('Nama Orang Tua / Wali', statement.signerName + ' (' + statement.relation + ')') +
      rowHtml('Pekerjaan & Penghasilan/Bln', statement.signerJob + ' | ' + (reg.penghasilanSebulan || '-')) +
      rowHtml('Agama / Alamat Rumah', (reg.agamaAnak || 'Islam') + ' | ' + alamatLengkap) +
      rowHtml('Ukuran Seragam (3 Stel)', seragamSummary + ' (Konfirmasi pengambilan ke PJ Seragam)') +
      rowHtml('Pembayaran & Berkas Digital', (reg.rencanaBayar || '-') + ' (' + (reg.saluranBayar || '-') + ') | Berkas: ' + docsText) +
      '  </table>' +
      '</div>' +
      '<div class="print-section">' +
      '  <p class="print-section-title">II. KETERANGAN TENTANG IDENTITAS ANAK</p>' +
      '  <table class="print-table">' +
      rowHtml('Nama Lengkap / Panggilan', (reg.namaAnak || '-') + ' (' + (reg.namaPanggilan || '-') + ')') +
      rowHtml('NIK Anak', reg.nikAnak) +
      rowHtml('Jenis Kelamin / Agama', (reg.jenisKelamin || '-') + ' / ' + (reg.agamaAnak || '-')) +
      rowHtml('Tempat, Tanggal Lahir', ttlAnak) +
      rowHtml('Alamat Lengkap', (reg.alamatJalan || '-') + ', RT/RW ' + (reg.alamatRt || '-') + ' / ' + (reg.alamatRw || '-')) +
      rowHtml('Desa/Kel. / Kec. / Kab. / Pos', (reg.desaKelurahan || '-') + ' / ' + (reg.kecamatan || '-') + ' / ' + (reg.kabupaten || '-') + ' / ' + (reg.kodePos || '-')) +
      rowHtml('Nomor Telepon / WhatsApp', reg.noWhatsapp) +
      rowHtml('Jumlah Saudara / Status Anak', (reg.jumlahSaudara != null ? reg.jumlahSaudara : '-') + ' / ' + (reg.statusAnak || '-')) +
      rowHtml('Asal Sekolah / PAUD Sebelumnya', reg.asalSekolah || '-') +
      '  </table>' +
      '</div>' +
      '<div class="print-section">' +
      '  <p class="print-section-title">III. KETERANGAN TENTANG IDENTITAS ORANG TUA / WALI</p>' +
      '  <table class="print-table">' +
      rowHtml(ayah.relationStatus || 'Ayah', (ayah.fullName || '-') + ' | TTL: ' + ttlAyah + ' | NIK: ' + (ayah.nik || '-')) +
      rowHtml('Pendidikan / Pekerjaan / Telp Ayah', (ayah.education || '-') + ' | ' + (ayah.occupation || '-') + ' | ' + (ayah.phone || '-')) +
      rowHtml(ibu.relationStatus || 'Ibu', (ibu.fullName || '-') + ' | TTL: ' + ttlIbu + ' | NIK: ' + (ibu.nik || '-')) +
      rowHtml('Pendidikan / Pekerjaan / Telp Ibu', (ibu.education || '-') + ' | ' + (ibu.occupation || '-') + ' | ' + (ibu.phone || '-')) +
      waliPrintRows +
      rowHtml('Penghasilan Sebulan / Email', (reg.penghasilanSebulan || '-') + ' | ' + (reg.emailOrtu || '-')) +
      '  </table>' +
      '</div>' +
      '<div class="print-section">' +
      '  <p class="print-section-title">IV. KEADAAN ANAK DALAM KELUARGA &amp; KESEHATAN ANAK</p>' +
      '  <table class="print-table">' +
      rowHtml('Keadaan Rumah & Penghuni', (fh.statusRumah || '-') + ' (Total: ' + (fh.penghuniTotal != null ? fh.penghuniTotal : '-') + ', Dewasa: ' + (fh.penghuniDewasa != null ? fh.penghuniDewasa : '-') + ', Anak: ' + (fh.penghuniAnak != null ? fh.penghuniAnak : '-') + ')') +
      rowHtml('Tempat Bermain & Teman Sebaya', 'Bermain luar: ' + (fh.tempatBermain || '-') + ' | Pergaulan sebaya: ' + (fh.pergaulanSebaya || '-')) +
      rowHtml('Nafsu Makan', 'Pagi: ' + (fh.makanPagi || '-') + ', Siang: ' + (fh.makanSiang || '-') + ', Sore: ' + (fh.makanSore || '-') + ', Sela: ' + (fh.makanSela || '-')) +
      rowHtml('Hubungan Keluarga', 'Ayah: ' + (fh.hubunganAyah || '-') + ', Ibu: ' + (fh.hubunganIbu || '-') + ', Saudara: ' + (fh.hubunganSaudara || '-')) +
      rowHtml('Kebersihan BAK / BAB', 'BAK: ' + (fh.bakMandiri || '-') + ' | BAB: ' + (fh.babMandiri || '-')) +
      rowHtml('Tidur Malam & Siang', 'Malam: ' + (fh.tidurMalamJam || '-') + ' s.d. ' + (fh.bangunPagiJam || '-') + ' (' + (fh.kualitasTidurMalam || '-') + ') | Siang: ' + (fh.tidurSiangMulai || '-') + ' s.d. ' + (fh.tidurSiangSelesai || '-') + ' (' + (fh.frekuensiTidurSiang || '-') + ')') +
      rowHtml('Kebiasaan Tidur Lain', 'Mengompol: ' + (fh.kencingTidur || '-') + ' | Mulut: ' + (fh.mulutTidur || '-') + ' | Catatan: ' + (fh.catatanTidur || '-')) +
      rowHtml('Kandungan & Perkembangan 12 Bln', 'Kandungan: ' + (fh.kondisiKandungan || '-') + (fh.ketKandungan ? ' (' + fh.ketKandungan + ')' : '') + ' | 12 Bln Pertama: ' + (fh.perkembangan12bln || '-') + (fh.ketPerkembangan ? ' (' + fh.ketPerkembangan + ')' : '')) +
      rowHtml('Pemberian ASI & Susu', 'Disusui: ' + (fh.disusuiOleh || '-') + ' (' + (fh.lamaAsi != null ? fh.lamaAsi + ' bulan' : '-') + ') | Susu: ' + (fh.jenisSusu || '-')) +
      rowHtml('Makanan >6 Bln & Kelainan Tubuh', 'MPASI: ' + (fh.makananTambahan || '-') + ' | Kelainan: ' + (fh.kelainanTubuh || '-')) +
      rowHtml('Bakat & Penyakit Keras', 'Bakat: ' + (fh.bakatAnak || '-') + ' | Penyakit keras: ' + (fh.penyakitKeras || '-')) +
      rowHtml('Imunisasi / Vaksin', imunText) +
      '  </table>' +
      diseaseTableHtml +
      '</div>' +
      '<div class="print-page-break print-statement-block">' +
      kopHtml +
      '<div class="print-doc-heading">' +
      '  <p class="print-doc-title">SURAT PERNYATAAN ORANG TUA / WALI</p>' +
      '</div>' +
      '<p>Yang bertanda tangan di bawah ini:</p>' +
      '<table class="print-table">' +
      rowHtml('Nama Orang Tua / Wali', statement.signerName) +
      rowHtml('Pekerjaan Orang Tua / Wali', statement.signerJob) +
      rowHtml('Alamat Orang Tua / Wali', statement.signerAddress) +
      rowHtml('Telepon / HP Orang Tua / Wali', statement.signerTelp) +
      rowHtml('Agama / Jenis Kelamin Anak', statement.agama + ' / ' + statement.gender) +
      rowHtml('Diterima di Kelas', statement.groupShort + ' (' + (reg.programKelas || '-') + ')') +
      rowHtml('Hubungan dengan Calon Peserta Didik', statement.relation) +
      '</table>' +
      '<div style="margin-top:12px;">' +
      '  <p style="text-align:center;font-weight:700;margin:10px 0;">MENYATAKAN</p>' +
      '  <p>Bahwa saya selaku orang tua/wali peserta didik yang bernama <strong>' + escapeHtml(reg.namaAnak) + '</strong> Kelas <strong>' + escapeHtml(statement.groupShort) + "</strong> BA 'Aisyiyah Pacitan.</p>" +
      '  <p style="margin-top:6px;">Menyatakan dengan sesungguhnya:</p>' +
      '  <ol style="padding-left:20px;margin:6px 0;">' +
      '    <li>Bersedia membimbing dan mengawasi peserta didik tersebut di atas untuk menaati tata tertib Madrasah.</li>' +
      '    <li>Tidak keberatan peserta didik di atas menerima sanksi sesuai dengan ketentuan Madrasah.</li>' +
      '  </ol>' +
      '  <p style="margin-top:8px;">Demikian surat pernyataan ini saya buat dengan sebenarnya serta penuh rasa tanggung jawab.</p>' +
      '</div>' +
      '<div class="print-sign-grid">' +
      '  <div class="print-sign-box">' +
      '    <p>Mengetahui,</p>' +
      "    <p>Kepala BA 'Aisyiyah Pacitan</p>" +
      '    <div class="print-sign-space"></div>' +
      '    <p style="font-weight:700;text-decoration:underline;margin:0;">ENDAH KURNIA DEWI, S.Pd</p>' +
      '    <p style="margin:2px 0 0;">NBA. 0218.7508.34031</p>' +
      '  </div>' +
      '  <div class="print-sign-box">' +
      '    <p>Pacitan, ' + escapeHtml(submittedDateText) + '</p>' +
      '    <p>Yang Membuat Pernyataan Orang Tua/Wali</p>' +
      '    <div class="print-sign-space"></div>' +
      '    <p style="font-weight:700;margin:0;">( ' + escapeHtml(statement.signerName) + ' )</p>' +
      '  </div>' +
      '</div>' +
      '</div>';

    printSheetEl.innerHTML = html;
  }

  async function handleDocumentAction(doc, shouldDownload, triggerBtn) {
    if (!window.ABA_API || !doc || !doc.id) return;
    var origHtml = triggerBtn ? triggerBtn.innerHTML : '';
    if (triggerBtn) {
      triggerBtn.disabled = true;
      triggerBtn.textContent = shouldDownload ? 'Mengunduh...' : 'Memuat...';
    }

    try {
      var result = await window.ABA_API.fetchAdminDocumentBlob(doc.id, shouldDownload);
      if (shouldDownload) {
        triggerBlobDownload(result.blob, result.filename || doc.originalName || 'dokumen-ppdb');
        toast('Berkas "' + (doc.originalName || 'dokumen') + '" berhasil diunduh.', 'success');
      } else {
        revokeActivePreviewUrl();
        var blobUrl = URL.createObjectURL(result.blob);
        state.ppdb.activePreviewUrl = blobUrl;

        if (ppdbDocPreviewTitle) {
          ppdbDocPreviewTitle.textContent = (DOC_TYPE_LABELS[doc.docType] || doc.docType) + ': ' + (doc.originalName || 'Dokumen');
        }
        if (ppdbDocPreviewOpen) {
          ppdbDocPreviewOpen.setAttribute('href', blobUrl);
        }
        if (ppdbDocPreviewStage) {
          var mime = String(result.contentType || '').toLowerCase().split(';')[0].trim();
          if (mime.indexOf('image/') === 0) {
            ppdbDocPreviewStage.innerHTML =
              '<img src="' + escapeHtml(blobUrl) + '" alt="' + escapeHtml(doc.originalName || 'Pratinjau dokumen') + '" class="admin-doc-preview-img">';
          } else if (mime === 'application/pdf') {
            ppdbDocPreviewStage.innerHTML =
              '<iframe src="' + escapeHtml(blobUrl) + '" title="' + escapeHtml(doc.originalName || 'Pratinjau PDF') + '" class="admin-doc-preview-iframe"></iframe>';
          } else {
            ppdbDocPreviewStage.innerHTML =
              '<p class="p-4 small text-body-secondary text-center mb-0">Pratinjau langsung tidak tersedia untuk format ini. Gunakan tombol Unduh untuk membuka berkas.</p>';
          }
        }
        if (ppdbDocPreview) {
          ppdbDocPreview.hidden = false;
          ppdbDocPreview.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      }
    } catch (err) {
      if (err && err.status === 401) return;
      toast((err && err.message) || 'Gagal mengambil berkas dokumen.', 'warning');
    } finally {
      if (triggerBtn) {
        triggerBtn.disabled = false;
        triggerBtn.innerHTML = origHtml;
        refreshIcons(triggerBtn);
      }
    }
  }

  function renderPpdbDetailModal(detail) {
    var reg = detail.registration || {};
    var parents = detail.parents || {};
    var ayah = parents.ayah || {};
    var ibu = parents.ibu || {};
    var wali = parents.wali || null;
    var fh = detail.familyHealth || {};
    var diseases = Array.isArray(detail.diseaseHistories) ? detail.diseaseHistories : [];
    var docs = Array.isArray(detail.documents) ? detail.documents : [];
    var statusMeta = PPDB_STATUS_META[reg.status] || { label: reg.status || '-', badgeClass: 'text-bg-secondary' };

    if (ppdbModalCode) ppdbModalCode.textContent = reg.regCode || '-';
    if (ppdbModalStatusBadge) {
      ppdbModalStatusBadge.className = 'badge ' + statusMeta.badgeClass;
      ppdbModalStatusBadge.textContent = statusMeta.label;
    }
    if (ppdbMetaText) {
      var verifiedInfo = reg.verifiedAt
        ? 'Terakhir diverifikasi: ' + formatDateTimeId(reg.verifiedAt) + (reg.verifiedByName ? ' oleh ' + reg.verifiedByName : '')
        : 'Belum diverifikasi';
      ppdbMetaText.textContent = 'Dikirim: ' + formatDateTimeId(reg.createdAt) + ' | ' + verifiedInfo;
    }

    if (ppdbModalStatusSelect) ppdbModalStatusSelect.value = reg.status || 'baru';
    if (ppdbNotesInput) ppdbNotesInput.value = reg.adminNotes || '';
    setAlertBox(ppdbStatusAlert, '');

    var dupAlertHtml = reg.hasDuplicateNik
      ? '<div role="alert" class="alert alert-warning py-2 px-3 small mb-0 fw-medium">' +
        'Peringatan: NIK anak (' + escapeHtml(reg.nikAnak) + ') tercatat lebih dari satu kali pada tahun ajaran ' + escapeHtml(reg.academicYear || '2026/2027') + '.' +
        '</div>'
      : '';

    var childSectionHtml = renderDetailGridSection('1. Identitas Calon Siswa & Program', [
      ['Tahun Ajaran', reg.academicYear || '2026/2027'],
      ['Kelompok Belajar', formatGroupLabel(reg.kelompokBelajar)],
      ['Program Layanan', reg.programKelas],
      ['Ukuran Seragam (3 Stel)', 'Hijau: ' + (reg.ukuranHijau || '-') + ', Batik: ' + (reg.ukuranBatik || '-') + ', Olahraga: ' + (reg.ukuranOlga || '-')],
      ['Nama Lengkap / Panggilan', (reg.namaAnak || '-') + ' (' + (reg.namaPanggilan || '-') + ')'],
      ['NIK Anak', reg.nikAnak],
      ['Jenis Kelamin / Agama', (reg.jenisKelamin || '-') + ' / ' + (reg.agamaAnak || '-')],
      ['Tempat, Tanggal Lahir', (reg.tempatLahir || '-') + ', ' + formatDateId(reg.tanggalLahir)],
      ['Alamat Lengkap', buildFullAddressFromReg(reg)],
      ['Nomor WhatsApp Aktif', reg.noWhatsapp],
      ['Jumlah Saudara / Status Anak', (reg.jumlahSaudara != null ? reg.jumlahSaudara : '-') + ' / ' + (reg.statusAnak || '-')],
      ['Asal Sekolah / PAUD', reg.asalSekolah || '-'],
      [
        'Pembayaran & Kode ACC',
        (reg.rencanaBayar || '-') +
          ' (' +
          (reg.saluranBayar || '-') +
          ')' +
          (reg.paymentCode ? ' | Kode Bayar: ' + reg.paymentCode : ''),
      ],
    ]);

    var parentRows = [
      ['Nama Ayah (' + (ayah.relationStatus || 'Ayah') + ')', ayah.fullName],
      ['NIK / TTL Ayah', (ayah.nik || '-') + ' | ' + (ayah.birthPlace || '-') + ', ' + formatDateId(ayah.birthDate)],
      ['Pendidikan / Pekerjaan / Telp Ayah', (ayah.education || '-') + ' | ' + (ayah.occupation || '-') + ' | ' + (ayah.phone || '-')],
      ['Nama Ibu (' + (ibu.relationStatus || 'Ibu') + ')', ibu.fullName],
      ['NIK / TTL Ibu', (ibu.nik || '-') + ' | ' + (ibu.birthPlace || '-') + ', ' + formatDateId(ibu.birthDate)],
      ['Pendidikan / Pekerjaan / Telp Ibu', (ibu.education || '-') + ' | ' + (ibu.occupation || '-') + ' | ' + (ibu.phone || '-')],
      ['Penghasilan Sebulan / Email', (reg.penghasilanSebulan || '-') + ' | ' + (reg.emailOrtu || '-')],
    ];
    if (wali) {
      parentRows.push(['Data Wali Lainnya', (wali.fullName || '-') + ' (' + (wali.relationStatus || '-') + ') | ' + (wali.occupation || '-') + ' | ' + (wali.phone || '-')]);
    }
    var parentSectionHtml = renderDetailGridSection('2. Identitas Orang Tua / Wali', parentRows);

    var imunItems = Array.isArray(fh.imunisasi) ? fh.imunisasi.slice() : [];
    if (fh.imunisasiLainnya) imunItems.push(fh.imunisasiLainnya);
    var healthSectionHtml = renderDetailGridSection('3. Lingkungan Keluarga & Kesehatan', [
      ['Status Rumah & Penghuni', (fh.statusRumah || '-') + ' (Total: ' + (fh.penghuniTotal != null ? fh.penghuniTotal : '-') + ', Dewasa: ' + (fh.penghuniDewasa != null ? fh.penghuniDewasa : '-') + ', Anak: ' + (fh.penghuniAnak != null ? fh.penghuniAnak : '-') + ')'],
      ['Bermain & Teman Sebaya', 'Tempat: ' + (fh.tempatBermain || '-') + ' | Pergaulan: ' + (fh.pergaulanSebaya || '-')],
      ['Nafsu Makan', 'Pagi: ' + (fh.makanPagi || '-') + ', Siang: ' + (fh.makanSiang || '-') + ', Sore: ' + (fh.makanSore || '-') + ', Sela: ' + (fh.makanSela || '-')],
      ['Hubungan Keluarga', 'Ayah: ' + (fh.hubunganAyah || '-') + ', Ibu: ' + (fh.hubunganIbu || '-') + ', Saudara: ' + (fh.hubunganSaudara || '-')],
      ['Kemandirian Toilet', 'BAK: ' + (fh.bakMandiri || '-') + ' | BAB: ' + (fh.babMandiri || '-')],
      ['Pola Tidur', 'Malam: ' + (fh.tidurMalamJam || '-') + ' s.d. ' + (fh.bangunPagiJam || '-') + ' (' + (fh.kualitasTidurMalam || '-') + ') | Siang: ' + (fh.tidurSiangMulai || '-') + ' s.d. ' + (fh.tidurSiangSelesai || '-') + ' (' + (fh.frekuensiTidurSiang || '-') + ')'],
      ['Kebiasaan Tidur Lain', 'Mengompol: ' + (fh.kencingTidur || '-') + ' | Mulut: ' + (fh.mulutTidur || '-') + ' | Catatan: ' + (fh.catatanTidur || '-')],
      ['Kandungan & 12 Bulan Pertama', 'Kandungan: ' + (fh.kondisiKandungan || '-') + (fh.ketKandungan ? ' (' + fh.ketKandungan + ')' : '') + ' | 12 Bln: ' + (fh.perkembangan12bln || '-') + (fh.ketPerkembangan ? ' (' + fh.ketPerkembangan + ')' : '')],
      ['ASI, Susu & MPASI', 'Disusui: ' + (fh.disusuiOleh || '-') + ' (' + (fh.lamaAsi != null ? fh.lamaAsi + ' bln' : '-') + ') | Susu: ' + (fh.jenisSusu || '-') + ' | MPASI: ' + (fh.makananTambahan || '-')],
      ['Kelainan, Bakat & Penyakit Keras', 'Kelainan: ' + (fh.kelainanTubuh || '-') + ' | Bakat: ' + (fh.bakatAnak || '-') + ' | Penyakit keras: ' + (fh.penyakitKeras || '-')],
      ['Riwayat Imunisasi', imunItems.length > 0 ? imunItems.join(', ') : '-'],
    ]);

    var diseasesHtml =
      '<section class="card mb-0">' +
      '  <div class="card-header py-2"><h3 class="card-title h6 fw-bold mb-0">4. Riwayat Penyakit</h3></div>' +
      '  <div class="card-body">' +
      (diseases.length === 0
        ? '<p class="small text-body-secondary mb-0">Tidak ada catatan riwayat penyakit.</p>'
        : '<ul class="list-group list-group-flush">' +
          diseases
            .map(function (d) {
              return (
                '<li class="list-group-item px-0">' +
                '  <div class="fw-semibold small">' + escapeHtml(d.jenisPenyakit) + '</div>' +
                '  <div class="small text-body-secondary">Waktu: ' + escapeHtml(d.waktuMenderita || '-') + ' | Lama: ' + escapeHtml(d.lamaMenderita || '-') + '</div>' +
                '</li>'
              );
            })
            .join('') +
          '</ul>') +
      '  </div>' +
      '</section>';

    var docsHtml =
      '<section class="card mb-0">' +
      '  <div class="card-header py-2"><h3 class="card-title h6 fw-bold mb-0">5. Berkas Persyaratan Terlampir</h3></div>' +
      '  <div class="card-body">' +
      (docs.length === 0
        ? '<p class="small text-body-secondary mb-0">Belum ada berkas terlampir.</p>'
        : '<ul class="list-group">' +
          docs
            .map(function (doc) {
              var docLabel = DOC_TYPE_LABELS[doc.docType] || doc.docType;
              return (
                '<li class="list-group-item d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">' +
                '  <div class="min-w-0">' +
                '    <div class="small fw-semibold text-truncate">' + escapeHtml(docLabel) + '</div>' +
                '    <div class="small text-body-secondary text-truncate">' + escapeHtml(doc.originalName) + ' (' + escapeHtml(doc.mimeType) + ', ' + escapeHtml(formatBytes(doc.sizeBytes)) + ')</div>' +
                '  </div>' +
                '  <div class="d-flex flex-wrap gap-2 flex-shrink-0">' +
                '    <button type="button" data-doc-view="' + escapeHtml(doc.id) + '" class="btn btn-outline-secondary btn-sm">' +
                '      <i data-lucide="eye" class="lucide-icon" aria-hidden="true"></i>' +
                '      <span>Lihat</span>' +
                '    </button>' +
                '    <button type="button" data-doc-download="' + escapeHtml(doc.id) + '" class="btn btn-success btn-sm">' +
                '      <i data-lucide="download" class="lucide-icon" aria-hidden="true"></i>' +
                '      <span>Unduh</span>' +
                '    </button>' +
                '  </div>' +
                '</li>'
              );
            })
            .join('') +
          '</ul>') +
      '  </div>' +
      '</section>';

    if (ppdbModalBody) {
      if (reg.registrationMode === 'ringkas') {
        var hasProofDoc = docs.some(function (d) {
          return d.docType === 'bukti_bayar';
        });
        var simpleSectionHtml = renderDetailGridSection('1. Data Pendaftaran Calon Siswa (4 Kolom)', [
          ['Kode Pendaftaran', reg.regCode || '-'],
          ['Tahun Ajaran', reg.academicYear || '2026/2027'],
          ['Nama Anak', reg.namaAnak || '-'],
          ['Nama Orang Tua', reg.namaOrangTua || '-'],
          ['Nomor Telepon', reg.noWhatsapp || '-'],
          ['Alamat', reg.alamatJalan || '-'],
          ['Status Bukti Pembayaran', hasProofDoc ? 'Sudah Diunggah (lihat berkas di bawah)' : 'Belum Diunggah / Pembayaran Tunai'],
        ]);
        var simpleDocsHtml = docsHtml.replace('5. Berkas Persyaratan Terlampir', '2. Bukti Pembayaran & Berkas Terlampir');
        ppdbModalBody.innerHTML = simpleSectionHtml + simpleDocsHtml;
      } else {
        ppdbModalBody.innerHTML = dupAlertHtml + childSectionHtml + parentSectionHtml + healthSectionHtml + diseasesHtml + docsHtml;
      }
      docs.forEach(function (doc) {
        var viewBtn = ppdbModalBody.querySelector('[data-doc-view="' + doc.id + '"]');
        var dlBtn = ppdbModalBody.querySelector('[data-doc-download="' + doc.id + '"]');
        if (viewBtn) {
          viewBtn.addEventListener('click', function () {
            handleDocumentAction(doc, false, viewBtn);
          });
        }
        if (dlBtn) {
          dlBtn.addEventListener('click', function () {
            handleDocumentAction(doc, true, dlBtn);
          });
        }
      });
      refreshIcons(ppdbModalBody);
    }

    renderPrintSheetFromDetail(detail);
  }

  async function openPpdbDetail(id) {
    if (!window.ABA_API || !ppdbModal) return;
    var seq = ++state.ppdb.detailSeq;
    revokeActivePreviewUrl();
    setAlertBox(ppdbStatusAlert, '');
    if (ppdbModalLoading) ppdbModalLoading.hidden = false;
    if (ppdbModalContent) ppdbModalContent.hidden = true;
    openModal(ppdbModal, ppdbModalClose);

    try {
      var res = await window.ABA_API.getAdminPpdbDetail(id);
      if (seq !== state.ppdb.detailSeq || ppdbModal.hidden) return;
      var detail = res && res.data;
      if (!detail || !detail.registration) {
        throw { message: 'Detail pendaftaran tidak tersedia.' };
      }
      state.ppdb.currentDetail = detail;
      renderPpdbDetailModal(detail);
      if (ppdbModalLoading) ppdbModalLoading.hidden = true;
      if (ppdbModalContent) ppdbModalContent.hidden = false;
      refreshIcons(ppdbModal);
    } catch (err) {
      if (seq !== state.ppdb.detailSeq) return;
      if (err && err.status === 401) return;
      closeModal(ppdbModal);
      toast((err && err.message) || 'Gagal memuat detail pendaftar.', 'warning');
    }
  }

  // PPDB Event Listeners
  if (ppdbSearchInput) {
    ppdbSearchInput.addEventListener('input', function () {
      if (state.ppdb.searchTimer) clearTimeout(state.ppdb.searchTimer);
      state.ppdb.searchTimer = setTimeout(function () {
        state.ppdb.searchTimer = null;
        state.ppdb.search = ppdbSearchInput.value;
        state.ppdb.page = 1;
        loadPpdbList();
      }, 250);
    });
  }

  [
    [ppdbStatusSelect, 'status'],
    [ppdbKelompokSelect, 'kelompok'],
    [ppdbProgramSelect, 'program'],
  ].forEach(function (pair) {
    var sel = pair[0];
    var key = pair[1];
    if (!sel) return;
    sel.addEventListener('change', function () {
      state.ppdb[key] = sel.value;
      state.ppdb.page = 1;
      loadPpdbList();
    });
  });

  if (ppdbResetFilterBtn) {
    ppdbResetFilterBtn.addEventListener('click', function () {
      if (state.ppdb.searchTimer) {
        clearTimeout(state.ppdb.searchTimer);
        state.ppdb.searchTimer = null;
      }
      state.ppdb.search = '';
      state.ppdb.status = '';
      state.ppdb.kelompok = '';
      state.ppdb.program = '';
      state.ppdb.page = 1;
      if (ppdbSearchInput) ppdbSearchInput.value = '';
      if (ppdbStatusSelect) ppdbStatusSelect.value = '';
      if (ppdbKelompokSelect) ppdbKelompokSelect.value = '';
      if (ppdbProgramSelect) ppdbProgramSelect.value = '';
      loadPpdbList();
    });
  }

  if (ppdbRefreshBtn) ppdbRefreshBtn.addEventListener('click', loadPpdbList);
  if (ppdbRetryBtn) ppdbRetryBtn.addEventListener('click', loadPpdbList);

  if (ppdbExportCsvBtn) {
    ppdbExportCsvBtn.addEventListener('click', async function () {
      if (state.ppdb.isExporting || !window.ABA_API) return;
      var origHtml = ppdbExportCsvBtn.innerHTML;
      state.ppdb.isExporting = true;
      ppdbExportCsvBtn.disabled = true;
      ppdbExportCsvBtn.textContent = 'Menyiapkan CSV...';

      try {
        var result = await window.ABA_API.downloadAdminPpdbCsv(getPpdbFilterParams(false));
        triggerBlobDownload(result.blob, result.filename || 'rekap-ppdb-2026-2027.csv');
        toast('Rekap pendaftaran PPDB (.csv) berhasil diunduh.', 'success');
      } catch (err) {
        if (err && err.status === 401) return;
        toast((err && err.message) || 'Gagal mengekspor data CSV.', 'warning');
      } finally {
        state.ppdb.isExporting = false;
        ppdbExportCsvBtn.disabled = false;
        ppdbExportCsvBtn.innerHTML = origHtml;
        refreshIcons(ppdbExportCsvBtn);
      }
    });
  }

  if (ppdbDocPreviewClose) {
    ppdbDocPreviewClose.addEventListener('click', revokeActivePreviewUrl);
  }

  if (ppdbPrintBtn) {
    ppdbPrintBtn.addEventListener('click', function () {
      if (!state.ppdb.currentDetail) return;
      renderPrintSheetFromDetail(state.ppdb.currentDetail);
      window.print();
    });
  }

  if (ppdbStatusForm) {
    ppdbStatusForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (state.ppdb.isUpdatingStatus || !state.ppdb.currentDetail || !window.ABA_API) return;

      var regId = state.ppdb.currentDetail.registration.id;
      var newStatus = ppdbModalStatusSelect ? ppdbModalStatusSelect.value : 'baru';
      var adminNotes = ppdbNotesInput ? ppdbNotesInput.value.trim() : '';
      var origHtml = ppdbStatusSubmit ? ppdbStatusSubmit.innerHTML : '';

      setAlertBox(ppdbStatusAlert, '');
      state.ppdb.isUpdatingStatus = true;
      if (ppdbStatusSubmit) {
        ppdbStatusSubmit.disabled = true;
        ppdbStatusSubmit.textContent = 'Menyimpan...';
      }

      try {
        var updateRes = await window.ABA_API.updateAdminPpdb(regId, {
          status: newStatus,
          adminNotes: adminNotes === '' ? null : adminNotes,
        });
        var updated = (updateRes && updateRes.data) || {};
        state.ppdb.currentDetail.registration.status = updated.status || newStatus;
        state.ppdb.currentDetail.registration.adminNotes = updated.adminNotes !== undefined ? updated.adminNotes : adminNotes;
        state.ppdb.currentDetail.registration.verifiedAt = updated.verifiedAt || state.ppdb.currentDetail.registration.verifiedAt;
        if (state.admin && state.admin.fullName) {
          state.ppdb.currentDetail.registration.verifiedByName = state.admin.fullName;
        }
        renderPpdbDetailModal(state.ppdb.currentDetail);
        toast('Status pendaftaran berhasil diperbarui.', 'success');
        loadPpdbList();
      } catch (err) {
        if (err && err.status === 401) return;
        setAlertBox(ppdbStatusAlert, (err && err.message) || 'Gagal memperbarui status pendaftaran.');
        toast((err && err.message) || 'Gagal memperbarui status pendaftaran.', 'warning');
      } finally {
        state.ppdb.isUpdatingStatus = false;
        if (ppdbStatusSubmit) {
          ppdbStatusSubmit.disabled = false;
          ppdbStatusSubmit.innerHTML = origHtml;
          refreshIcons(ppdbStatusSubmit);
        }
      }
    });
  }

  if (ppdbDeleteBtn) {
    ppdbDeleteBtn.addEventListener('click', function () {
      var detail = state.ppdb.currentDetail;
      if (!detail || !detail.registration) return;
      var reg = detail.registration;
      openConfirmDialog({
        title: 'Hapus Data Pendaftaran',
        message:
          'Apakah Anda yakin ingin menghapus pendaftaran "' +
          reg.namaAnak +
          '" (' +
          reg.regCode +
          ') beserta seluruh berkas lampirannya? Tindakan ini tidak dapat dibatalkan.',
        confirmLabel: 'Hapus Permanen',
        onConfirm: async function () {
          try {
            await window.ABA_API.deleteAdminPpdb(reg.id);
            closeModal(confirmModal, true);
            closeModal(ppdbModal);
            toast('Data pendaftaran ' + reg.regCode + ' berhasil dihapus.', 'success');
            if (state.ppdb.items.length === 1 && state.ppdb.page > 1) {
              state.ppdb.page -= 1;
            }
            loadPpdbList();
          } catch (err) {
            if (err && err.status === 401) return;
            closeModal(confirmModal);
            toast((err && err.message) || 'Gagal menghapus data pendaftaran.', 'warning');
          }
        },
      });
    });
  }

  // =========================================================================
  // MODULE 2: NEWS MANAGEMENT
  // =========================================================================
  function setNewsPanelView(mode, errorText) {
    if (newsLoadingEl) newsLoadingEl.hidden = mode !== 'loading';
    if (newsErrorEl) newsErrorEl.hidden = mode !== 'error';
    if (newsEmptyEl) newsEmptyEl.hidden = mode !== 'empty';
    if (newsTableWrap) newsTableWrap.hidden = mode !== 'table';
    if (mode === 'error' && newsErrorMsg) {
      newsErrorMsg.textContent = errorText || 'Terjadi gangguan saat memuat artikel berita.';
    }
  }

  function renderAdminNewsTable(items) {
    if (!newsTableBody) return;

    newsTableBody.innerHTML = items
      .map(function (article) {
        var catBadge = escapeHtml(safeCategoryBadgeClass(article.category));
        var featuredBadge = article.isFeatured
          ? '<span class="badge text-bg-warning mt-1">Artikel Pilihan</span>'
          : '';
        var statusBadge = article.isPublished
          ? '<span class="badge text-bg-success">Terbit</span>'
          : '<span class="badge text-bg-secondary">Draft</span>';

        return (
          '<tr>' +
          '  <td class="ps-3 align-top">' +
          '    <div class="fw-semibold">' + escapeHtml(article.title) + '</div>' +
          '    <div class="small text-body-secondary font-monospace text-break">' + escapeHtml(article.slug) + '</div>' +
          featuredBadge +
          '  </td>' +
          '  <td class="align-top">' +
          '    <span class="badge ' + catBadge + '">' + escapeHtml(article.category) + '</span>' +
          '  </td>' +
          '  <td class="align-top">' + statusBadge + '</td>' +
          '  <td class="align-top small text-body-secondary text-nowrap">' + escapeHtml(formatDateId(article.publishedDate)) + '</td>' +
          '  <td class="pe-3 align-top text-end">' +
          '    <div class="d-inline-flex flex-wrap justify-content-end gap-2">' +
          '      <button type="button" data-news-edit="' + escapeHtml(String(article.id)) + '" class="btn btn-outline-primary btn-sm">Edit</button>' +
          '      <button type="button" data-news-delete="' + escapeHtml(String(article.id)) + '" class="btn btn-outline-danger btn-sm">Hapus</button>' +
          '    </div>' +
          '  </td>' +
          '</tr>'
        );
      })
      .join('');

    newsTableBody.querySelectorAll('[data-news-edit]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = Number(btn.getAttribute('data-news-edit'));
        var found = state.news.items.find(function (item) {
          return item.id === id;
        });
        if (found) openNewsFormModal(found);
      });
    });

    newsTableBody.querySelectorAll('[data-news-delete]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = Number(btn.getAttribute('data-news-delete'));
        var found = state.news.items.find(function (item) {
          return item.id === id;
        });
        if (!found) return;

        openConfirmDialog({
          title: 'Hapus Artikel Berita',
          message: 'Apakah Anda yakin ingin menghapus artikel "' + found.title + '"?',
          confirmLabel: 'Hapus Artikel',
          onConfirm: async function () {
            try {
              await window.ABA_API.deleteAdminNews(found.id);
              closeModal(confirmModal);
              toast('Artikel berita berhasil dihapus.', 'success');
              if (state.news.items.length === 1 && state.news.page > 1) {
                state.news.page -= 1;
              }
              loadAdminNewsList();
            } catch (err) {
              if (err && err.status === 401) return;
              closeModal(confirmModal);
              toast((err && err.message) || 'Gagal menghapus artikel berita.', 'warning');
            }
          },
        });
      });
    });
  }

  async function loadAdminNewsList() {
    if (!window.ABA_API) return;
    var seq = ++state.news.requestSeq;
    setNewsPanelView('loading');
    if (newsCountInfo) newsCountInfo.textContent = 'Memuat daftar artikel...';

    try {
      var params = {
        page: state.news.page,
        limit: state.news.limit,
      };
      if (state.news.category && state.news.category !== 'Semua') {
        params.category = state.news.category;
      }
      if (state.news.status) {
        params.status = state.news.status;
      }
      if (state.news.search.trim()) {
        params.search = state.news.search.trim();
      }

      var res = await window.ABA_API.getAdminNewsList(params);
      if (seq !== state.news.requestSeq) return;

      var items = Array.isArray(res && res.data) ? res.data : [];
      var meta = (res && res.meta) || {};
      var total = typeof meta.total === 'number' ? meta.total : items.length;
      var totalPages = typeof meta.totalPages === 'number' ? meta.totalPages : 0;

      if (totalPages > 0 && state.news.page > totalPages) {
        state.news.page = totalPages;
        loadAdminNewsList();
        return;
      }

      state.news.items = items;
      if (sidebarBadgeNews) {
        sidebarBadgeNews.textContent = String(total);
        sidebarBadgeNews.hidden = total <= 0;
      }
      if (newsCountInfo) {
        newsCountInfo.textContent = 'Menampilkan ' + items.length + ' dari ' + total + ' artikel';
      }

      if (items.length === 0) {
        setNewsPanelView('empty');
        renderPagination(newsPagination, 1, 0, function () {});
        refreshIcons(tabPanels.news);
        return;
      }

      renderAdminNewsTable(items);
      setNewsPanelView('table');
      renderPagination(newsPagination, state.news.page, totalPages, function (nextPage) {
        state.news.page = nextPage;
        loadAdminNewsList();
      });
      refreshIcons(tabPanels.news);
    } catch (err) {
      if (seq !== state.news.requestSeq) return;
      if (err && err.status === 401) return;
      if (newsCountInfo) newsCountInfo.textContent = 'Gagal memuat daftar artikel';
      setNewsPanelView('error', err && err.message);
      renderPagination(newsPagination, 1, 0, function () {});
      refreshIcons(tabPanels.news);
    }
  }

  function clearNewsFormErrors() {
    setAlertBox(newsFormAlert, '');
    [
      [newsTitleInput, 'err-news-title'],
      [newsSlugInput, 'err-news-slug'],
      [newsCategoryInput, 'err-news-category'],
      [newsAuthorInput, 'err-news-author'],
      [newsDateInput, 'err-news-date'],
      [newsImageUrlInput, 'err-news-image-url'],
      [newsImageAltInput, 'err-news-image-alt'],
      [newsPlaceholderInput, 'err-news-placeholder'],
      [newsExcerptInput, 'err-news-excerpt'],
      [newsParagraphsInput, 'err-news-paragraphs'],
    ].forEach(function (pair) {
      setFieldError(pair[0], pair[1], '');
    });
  }

  function parseParagraphs(rawText) {
    return String(rawText || '')
      .replace(/\r\n/g, '\n')
      .split(/\n+/)
      .map(function (line) {
        return line.trim();
      })
      .filter(Boolean);
  }

  function syncNewsImagePreview(url) {
    var previewSrc = resolveAdminPreviewSrc(url);
    if (newsImagePreviewWrap && newsImagePreviewImg) {
      if (previewSrc) {
        newsImagePreviewImg.src = previewSrc;
        newsImagePreviewWrap.hidden = false;
      } else {
        newsImagePreviewImg.removeAttribute('src');
        newsImagePreviewWrap.hidden = true;
      }
    }
    if (newsRemovePhotoBtn) {
      newsRemovePhotoBtn.hidden = !String(url || '').trim();
    }
  }

  function openNewsFormModal(article) {
    clearNewsFormErrors();
    state.news.pendingUploadedMediaIds = [];
    var isEdit = Boolean(article && article.id);
    state.news.editingId = isEdit ? article.id : null;

    if (newsModalTitle) {
      newsModalTitle.textContent = isEdit ? 'Edit Artikel Berita' : 'Tambah Artikel Berita';
    }
    if (newsTitleInput) newsTitleInput.value = isEdit ? article.title || '' : '';
    if (newsSlugInput) newsSlugInput.value = isEdit ? article.slug || '' : '';
    if (newsCategoryInput) newsCategoryInput.value = isEdit ? article.category || 'Kegiatan' : 'Kegiatan';
    if (newsAuthorInput) {
      newsAuthorInput.value = isEdit
        ? article.authorName || ''
        : (state.admin && state.admin.fullName) || 'Tim Publikasi Sekolah';
    }
    if (newsDateInput) {
      newsDateInput.value = isEdit ? article.publishedDate || getTodayJakartaIso() : getTodayJakartaIso();
    }
    var initialImgUrl = isEdit ? article.imageUrl || '' : '';
    if (newsImageUrlInput) newsImageUrlInput.value = initialImgUrl;
    if (newsImageAltInput) newsImageAltInput.value = isEdit ? article.imageAlt || '' : '';
    if (newsPlaceholderInput) newsPlaceholderInput.value = isEdit ? article.placeholderLabel || '' : '';
    if (newsExcerptInput) newsExcerptInput.value = isEdit ? article.excerpt || '' : '';
    if (newsParagraphsInput) {
      newsParagraphsInput.value = isEdit && Array.isArray(article.paragraphs)
        ? article.paragraphs.join('\n\n')
        : '';
    }
    if (newsPublishedInput) newsPublishedInput.checked = isEdit ? Boolean(article.isPublished) : true;
    if (newsFeaturedInput) newsFeaturedInput.checked = isEdit ? Boolean(article.isFeatured) : false;
    if (newsImageFileInput) newsImageFileInput.value = '';
    if (newsUploadStatus) newsUploadStatus.textContent = 'JPG, PNG, atau WebP (maks. 2 MB).';
    syncNewsImagePreview(initialImgUrl);

    openModal(newsModal, newsTitleInput);
    refreshIcons(newsModal);
  }

  if (newsImageUrlInput) {
    newsImageUrlInput.addEventListener('input', function () {
      syncNewsImagePreview(newsImageUrlInput.value);
    });
  }

  if (newsUploadBtn && newsImageFileInput) {
    newsUploadBtn.addEventListener('click', function () {
      if (state.news.isUploadingPhoto) return;
      newsImageFileInput.click();
    });

    newsImageFileInput.addEventListener('change', async function () {
      var file = newsImageFileInput.files && newsImageFileInput.files[0];
      newsImageFileInput.value = '';
      if (!file || !window.ABA_API) return;

      var allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
      if (allowedTypes.indexOf(file.type) === -1) {
        setFieldError(newsImageUrlInput, 'err-news-image-url', 'Format foto harus JPG, PNG, atau WebP.');
        return;
      }
      if (file.size > 2 * 1024 * 1024) {
        setFieldError(newsImageUrlInput, 'err-news-image-url', 'Ukuran foto maksimal 2 MB.');
        return;
      }

      setFieldError(newsImageUrlInput, 'err-news-image-url', '');
      var origHtml = newsUploadBtn.innerHTML;
      state.news.isUploadingPhoto = true;
      newsUploadBtn.disabled = true;
      newsUploadBtn.textContent = 'Mengunggah...';
      if (newsUploadStatus) newsUploadStatus.textContent = 'Mengunggah foto ke database...';

      try {
        var res = await window.ABA_API.uploadAdminMedia(file);
        var media = res && res.data;
        if (!media || !media.url) {
          throw { message: 'Respons unggah foto tidak valid.' };
        }
        if (media.id) {
          state.news.pendingUploadedMediaIds.push(media.id);
        }
        if (newsImageUrlInput) newsImageUrlInput.value = media.url;
        if (newsImageAltInput && !newsImageAltInput.value.trim() && newsTitleInput && newsTitleInput.value.trim()) {
          newsImageAltInput.value = newsTitleInput.value.trim();
        }
        syncNewsImagePreview(media.url);
        if (newsUploadStatus) {
          newsUploadStatus.textContent = 'Foto berhasil diunggah (' + formatBytes(media.sizeBytes) + '). Klik Simpan Artikel untuk menerapkan.';
        }
        toast('Foto berita berhasil diunggah.', 'success');
      } catch (err) {
        if (err && err.status === 401) return;
        var msg = (err && err.message) || 'Gagal mengunggah foto berita.';
        setFieldError(newsImageUrlInput, 'err-news-image-url', msg);
        if (newsUploadStatus) newsUploadStatus.textContent = msg;
        toast(msg, 'warning');
      } finally {
        state.news.isUploadingPhoto = false;
        newsUploadBtn.disabled = false;
        newsUploadBtn.innerHTML = origHtml;
        refreshIcons(newsUploadBtn);
      }
    });
  }

  if (newsRemovePhotoBtn) {
    newsRemovePhotoBtn.addEventListener('click', function () {
      if (newsImageUrlInput) newsImageUrlInput.value = '';
      syncNewsImagePreview('');
      if (newsUploadStatus) newsUploadStatus.textContent = 'Foto dihapus dari form. Klik Simpan Artikel untuk menerapkan.';
    });
  }

  function validateNewsForm() {
    clearNewsFormErrors();
    var firstInvalid = null;

    function check(el, errId, msg) {
      setFieldError(el, errId, msg);
      if (msg && !firstInvalid && el) firstInvalid = el;
    }

    var title = newsTitleInput ? newsTitleInput.value.trim() : '';
    check(newsTitleInput, 'err-news-title', title.length >= 5 ? '' : 'Judul artikel minimal 5 karakter.');

    var slug = newsSlugInput ? newsSlugInput.value.trim() : '';
    check(
      newsSlugInput,
      'err-news-slug',
      !slug || /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug)
        ? ''
        : 'Slug hanya boleh huruf kecil, angka, dan tanda hubung (-).'
    );

    var category = newsCategoryInput ? newsCategoryInput.value : '';
    check(newsCategoryInput, 'err-news-category', category ? '' : 'Kategori artikel wajib dipilih.');

    var author = newsAuthorInput ? newsAuthorInput.value.trim() : '';
    check(newsAuthorInput, 'err-news-author', !author || author.length >= 2 ? '' : 'Nama penulis minimal 2 karakter.');

    var imageUrl = newsImageUrlInput ? newsImageUrlInput.value.trim() : '';
    check(
      newsImageUrlInput,
      'err-news-image-url',
      !imageUrl || safeImageUrl(imageUrl)
        ? ''
        : 'URL gambar harus menggunakan hasil unggahan (/api/media/...), assets/images/..., atau https://...'
    );

    var excerpt = newsExcerptInput ? newsExcerptInput.value.trim() : '';
    check(newsExcerptInput, 'err-news-excerpt', excerpt.length >= 10 ? '' : 'Ringkasan artikel minimal 10 karakter.');

    var paragraphs = parseParagraphs(newsParagraphsInput ? newsParagraphsInput.value : '');
    var paraErr = '';
    if (paragraphs.length === 0) paraErr = 'Isi minimal 1 paragraf artikel.';
    else if (paragraphs.length > 30) paraErr = 'Maksimal 30 paragraf per artikel.';
    check(newsParagraphsInput, 'err-news-paragraphs', paraErr);

    return firstInvalid;
  }

  if (newsCreateBtn) {
    newsCreateBtn.addEventListener('click', function () {
      openNewsFormModal(null);
    });
  }

  if (newsRefreshBtn) newsRefreshBtn.addEventListener('click', loadAdminNewsList);
  if (newsRetryBtn) newsRetryBtn.addEventListener('click', loadAdminNewsList);

  if (newsSearchInput) {
    newsSearchInput.addEventListener('input', function () {
      if (state.news.searchTimer) clearTimeout(state.news.searchTimer);
      state.news.searchTimer = setTimeout(function () {
        state.news.searchTimer = null;
        state.news.search = newsSearchInput.value;
        state.news.page = 1;
        loadAdminNewsList();
      }, 250);
    });
  }

  if (newsCategorySelect) {
    newsCategorySelect.addEventListener('change', function () {
      state.news.category = newsCategorySelect.value || 'Semua';
      state.news.page = 1;
      loadAdminNewsList();
    });
  }

  if (newsStatusSelect) {
    newsStatusSelect.addEventListener('change', function () {
      state.news.status = newsStatusSelect.value;
      state.news.page = 1;
      loadAdminNewsList();
    });
  }

  if (newsForm) {
    newsForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (state.news.isSaving || !window.ABA_API) return;

      var firstInvalid = validateNewsForm();
      if (firstInvalid) {
        firstInvalid.focus();
        return;
      }

      var category = newsCategoryInput.value;
      var slugVal = newsSlugInput ? newsSlugInput.value.trim() : '';
      var authorVal = newsAuthorInput ? newsAuthorInput.value.trim() : '';
      var dateVal = newsDateInput ? newsDateInput.value.trim() : '';
      var imageUrlVal = newsImageUrlInput ? newsImageUrlInput.value.trim() : '';
      var imageAltVal = newsImageAltInput ? newsImageAltInput.value.trim() : '';
      var placeholderVal = newsPlaceholderInput ? newsPlaceholderInput.value.trim() : '';

      var payload = {
        title: newsTitleInput.value.trim(),
        category: category,
        chipClass: CATEGORY_CHIP_MAP[category] || 'chip-sage',
        excerpt: newsExcerptInput.value.trim(),
        paragraphs: parseParagraphs(newsParagraphsInput.value),
        imageUrl: imageUrlVal || null,
        imageAlt: imageAltVal,
        placeholderLabel: placeholderVal || null,
        isPublished: Boolean(newsPublishedInput && newsPublishedInput.checked),
        isFeatured: Boolean(newsFeaturedInput && newsFeaturedInput.checked),
      };

      if (slugVal) payload.slug = slugVal;
      if (authorVal) payload.authorName = authorVal;
      if (dateVal) payload.publishedDate = dateVal;

      var origHtml = newsFormSubmit ? newsFormSubmit.innerHTML : '';
      state.news.isSaving = true;
      if (newsFormSubmit) {
        newsFormSubmit.disabled = true;
        newsFormSubmit.textContent = 'Menyimpan...';
      }

      try {
        if (state.news.editingId) {
          await window.ABA_API.updateAdminNews(state.news.editingId, payload);
          toast('Artikel berita berhasil diperbarui.', 'success');
        } else {
          await window.ABA_API.createAdminNews(payload);
          toast('Artikel berita baru berhasil ditambahkan.', 'success');
        }
        var unusedNewsUploads = state.news.pendingUploadedMediaIds.slice();
        state.news.pendingUploadedMediaIds = [];
        cleanupUnreferencedMediaList(unusedNewsUploads, payload.imageUrl);
        closeModal(newsModal);
        loadAdminNewsList();
      } catch (err) {
        if (err && err.status === 401) return;
        var fieldMap = {
          title: [newsTitleInput, 'err-news-title'],
          slug: [newsSlugInput, 'err-news-slug'],
          category: [newsCategoryInput, 'err-news-category'],
          authorName: [newsAuthorInput, 'err-news-author'],
          publishedDate: [newsDateInput, 'err-news-date'],
          imageUrl: [newsImageUrlInput, 'err-news-image-url'],
          imageAlt: [newsImageAltInput, 'err-news-image-alt'],
          placeholderLabel: [newsPlaceholderInput, 'err-news-placeholder'],
          excerpt: [newsExcerptInput, 'err-news-excerpt'],
          paragraphs: [newsParagraphsInput, 'err-news-paragraphs'],
        };

        var focusField = null;
        if (err && Array.isArray(err.errors)) {
          err.errors.forEach(function (item) {
            var target = item && fieldMap[item.field];
            if (target) {
              setFieldError(target[0], target[1], item.message);
              if (!focusField && target[0]) focusField = target[0];
            }
          });
        }
        if (err && err.status === 409 && newsSlugInput) {
          setFieldError(newsSlugInput, 'err-news-slug', err.message);
          focusField = newsSlugInput;
        }
        setAlertBox(newsFormAlert, (err && err.message) || 'Gagal menyimpan artikel berita.');
        if (focusField) focusField.focus();
      } finally {
        state.news.isSaving = false;
        if (newsFormSubmit) {
          newsFormSubmit.disabled = false;
          newsFormSubmit.innerHTML = origHtml;
          refreshIcons(newsFormSubmit);
        }
      }
    });
  }

  // =========================================================================
  // MODULE 3: CONTACT MESSAGES
  // =========================================================================
  function setContactsPanelView(mode, errorText) {
    if (contactsLoadingEl) contactsLoadingEl.hidden = mode !== 'loading';
    if (contactsErrorEl) contactsErrorEl.hidden = mode !== 'error';
    if (contactsEmptyEl) contactsEmptyEl.hidden = mode !== 'empty';
    if (contactsListEl) contactsListEl.hidden = mode !== 'list';
    if (mode === 'error' && contactsErrorMsg) {
      contactsErrorMsg.textContent = errorText || 'Terjadi gangguan saat memuat pesan kontak.';
    }
  }

  function renderContactSummary(summary) {
    var s = summary || {};
    var belum = Number(s.belum_dibaca || 0);
    if (contactBadgeBelum) contactBadgeBelum.textContent = String(belum);
    if (contactBadgeSudah) contactBadgeSudah.textContent = String(Number(s.sudah_dibaca || 0));
    if (contactBadgeTindak) contactBadgeTindak.textContent = String(Number(s.ditindaklanjuti || 0));
    if (sidebarBadgeContacts) {
      sidebarBadgeContacts.textContent = String(belum);
      sidebarBadgeContacts.hidden = belum <= 0;
    }
  }

  function renderContactsList(items) {
    if (!contactsListEl) return;

    contactsListEl.innerHTML = items
      .map(function (item) {
        var statusMeta = CONTACT_STATUS_META[item.status] || { label: item.status || '-', badgeClass: 'text-bg-secondary' };
        var reply = buildSafeContactReplyLink(item.senderContact, item.senderName, item.topic);
        var replyHtml = '';
        if (reply) {
          if (reply.icon === 'mail') {
            replyHtml =
              '<button type="button" data-contact-reply-email="' +
              escapeHtml(String(item.id)) +
              '" class="btn btn-success btn-sm d-inline-flex align-items-center gap-1 text-nowrap">' +
              '<i data-lucide="mail" class="lucide-icon" aria-hidden="true"></i>' +
              '<span>Balas Email</span>' +
              '</button>';
          } else {
            replyHtml =
              '<a href="' +
              escapeHtml(reply.href) +
              '" ' +
              (reply.external ? 'target="_blank" rel="noopener noreferrer" ' : '') +
              'class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1 text-nowrap">' +
              '<i data-lucide="' + escapeHtml(reply.icon) + '" class="lucide-icon" aria-hidden="true"></i>' +
              '<span>' + escapeHtml(reply.label) + '</span>' +
              '</a>';
          }
        }

        return (
          '<article class="card card-outline card-success mb-0">' +
          '  <div class="card-body">' +
          '    <div class="d-flex flex-column flex-sm-row align-items-sm-start justify-content-between gap-3 mb-3">' +
          '      <div class="min-w-0">' +
          '        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">' +
          '          <span class="badge ' + escapeHtml(statusMeta.badgeClass) + '">' + escapeHtml(statusMeta.label) + '</span>' +
          '          <span class="badge text-bg-light border">' + escapeHtml(item.topic || 'Umum') + '</span>' +
          '          <time class="small text-body-secondary">' + escapeHtml(formatDateTimeId(item.createdAt)) + '</time>' +
          '        </div>' +
          '        <h3 class="h6 fw-bold mb-1 text-break">' + escapeHtml(item.senderName) + '</h3>' +
          '        <p class="small fw-medium text-success mb-0 text-break">' + escapeHtml(item.senderContact) + '</p>' +
          '      </div>' +
          '      <div style="min-width: 200px;">' +
          '        <label class="visually-hidden" for="contact-status-' + escapeHtml(String(item.id)) + '">Status pesan dari ' + escapeHtml(item.senderName) + '</label>' +
          '        <select id="contact-status-' + escapeHtml(String(item.id)) + '" data-contact-status-select="' + escapeHtml(String(item.id)) + '" class="form-select">' +
          '          <option value="belum_dibaca"' + (item.status === 'belum_dibaca' ? ' selected' : '') + '>Belum Dibaca</option>' +
          '          <option value="sudah_dibaca"' + (item.status === 'sudah_dibaca' ? ' selected' : '') + '>Sudah Dibaca</option>' +
          '          <option value="ditindaklanjuti"' + (item.status === 'ditindaklanjuti' ? ' selected' : '') + '>Ditindaklanjuti</option>' +
          '        </select>' +
          '      </div>' +
          '    </div>' +
          '    <p class="p-3 rounded bg-body-tertiary border small contact-message-body mb-3">' +
          escapeHtml(item.message) +
          '    </p>' +
          '    <div class="d-flex flex-wrap justify-content-end gap-2">' +
          replyHtml +
          '      <button type="button" data-contact-delete="' + escapeHtml(String(item.id)) + '" class="btn btn-outline-danger btn-sm">' +
          '        <i data-lucide="trash-2" class="lucide-icon" aria-hidden="true"></i>' +
          '        <span>Hapus</span>' +
          '      </button>' +
          '    </div>' +
          '  </div>' +
          '</article>'
        );
      })
      .join('');

    contactsListEl.querySelectorAll('[data-contact-status-select]').forEach(function (selectEl) {
      selectEl.addEventListener('change', async function () {
        var id = Number(selectEl.getAttribute('data-contact-status-select'));
        var targetItem = state.contacts.items.find(function (c) {
          return c.id === id;
        });
        if (!targetItem || !window.ABA_API) return;

        var previousStatus = targetItem.status;
        var nextStatus = selectEl.value;
        selectEl.disabled = true;

        try {
          await window.ABA_API.updateAdminContact(id, { status: nextStatus });
          toast('Status pesan kontak berhasil diperbarui.', 'success');
          loadAdminContactsList();
        } catch (err) {
          if (err && err.status === 401) return;
          selectEl.value = previousStatus;
          toast((err && err.message) || 'Gagal memperbarui status pesan kontak.', 'warning');
        } finally {
          selectEl.disabled = false;
        }
      });
    });

    contactsListEl.querySelectorAll('[data-contact-reply-email]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = Number(btn.getAttribute('data-contact-reply-email'));
        var found = state.contacts.items.find(function (c) {
          return c.id === id;
        });
        if (found) openContactReplyModal(found);
      });
    });

    contactsListEl.querySelectorAll('[data-contact-delete]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = Number(btn.getAttribute('data-contact-delete'));
        var found = state.contacts.items.find(function (c) {
          return c.id === id;
        });
        if (!found) return;

        openConfirmDialog({
          title: 'Hapus Pesan Kontak',
          message: 'Apakah Anda yakin ingin menghapus pesan dari "' + found.senderName + '"?',
          confirmLabel: 'Hapus Pesan',
          onConfirm: async function () {
            try {
              await window.ABA_API.deleteAdminContact(found.id);
              closeModal(confirmModal);
              toast('Pesan kontak berhasil dihapus.', 'success');
              if (state.contacts.items.length === 1 && state.contacts.page > 1) {
                state.contacts.page -= 1;
              }
              loadAdminContactsList();
            } catch (err) {
              if (err && err.status === 401) return;
              closeModal(confirmModal);
              toast((err && err.message) || 'Gagal menghapus pesan kontak.', 'warning');
            }
          },
        });
      });
    });
  }

  async function loadAdminContactsList() {
    if (!window.ABA_API) return;
    var seq = ++state.contacts.requestSeq;
    setContactsPanelView('loading');
    if (contactsCountInfo) contactsCountInfo.textContent = 'Memuat pesan kontak...';

    try {
      var params = {
        page: state.contacts.page,
        limit: state.contacts.limit,
      };
      if (state.contacts.status) params.status = state.contacts.status;
      if (state.contacts.search.trim()) params.search = state.contacts.search.trim();

      var res = await window.ABA_API.getAdminContacts(params);
      if (seq !== state.contacts.requestSeq) return;

      var items = Array.isArray(res && res.data) ? res.data : [];
      var meta = (res && res.meta) || {};
      var total = typeof meta.total === 'number' ? meta.total : items.length;
      var totalPages = typeof meta.totalPages === 'number' ? meta.totalPages : 0;

      renderContactSummary(meta.summary);

      if (totalPages > 0 && state.contacts.page > totalPages) {
        state.contacts.page = totalPages;
        loadAdminContactsList();
        return;
      }

      state.contacts.items = items;
      if (contactsCountInfo) {
        contactsCountInfo.textContent = 'Menampilkan ' + items.length + ' dari ' + total + ' pesan';
      }

      if (items.length === 0) {
        setContactsPanelView('empty');
        renderPagination(contactsPagination, 1, 0, function () {});
        refreshIcons(tabPanels.contacts);
        return;
      }

      renderContactsList(items);
      setContactsPanelView('list');
      renderPagination(contactsPagination, state.contacts.page, totalPages, function (nextPage) {
        state.contacts.page = nextPage;
        loadAdminContactsList();
      });
      refreshIcons(tabPanels.contacts);
    } catch (err) {
      if (seq !== state.contacts.requestSeq) return;
      if (err && err.status === 401) return;
      if (contactsCountInfo) contactsCountInfo.textContent = 'Gagal memuat pesan kontak';
      setContactsPanelView('error', err && err.message);
      renderPagination(contactsPagination, 1, 0, function () {});
      refreshIcons(tabPanels.contacts);
    }
  }

  contactFilterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      state.contacts.status = btn.getAttribute('data-contact-status') || '';
      state.contacts.page = 1;
      contactFilterBtns.forEach(function (b) {
        var active = b === btn;
        b.setAttribute('aria-pressed', String(active));
        b.classList.toggle('btn-success', active);
        b.classList.toggle('btn-outline-secondary', !active);
      });
      loadAdminContactsList();
    });
  });

  if (contactsSearchInput) {
    contactsSearchInput.addEventListener('input', function () {
      if (state.contacts.searchTimer) clearTimeout(state.contacts.searchTimer);
      state.contacts.searchTimer = setTimeout(function () {
        state.contacts.searchTimer = null;
        state.contacts.search = contactsSearchInput.value;
        state.contacts.page = 1;
        loadAdminContactsList();
      }, 250);
    });
  }

  if (contactsRefreshBtn) contactsRefreshBtn.addEventListener('click', loadAdminContactsList);
  if (contactsRetryBtn) contactsRetryBtn.addEventListener('click', loadAdminContactsList);

  // Contact Direct Email Reply Modal
  var contactReplyModal = document.getElementById('admin-contact-reply-modal');
  var contactReplyClose = document.getElementById('admin-contact-reply-close');
  var contactReplyCancel = document.getElementById('admin-contact-reply-cancel');
  var contactReplyForm = document.getElementById('admin-contact-reply-form');
  var contactReplyAlert = document.getElementById('admin-contact-reply-alert');
  var contactReplyTo = document.getElementById('admin-contact-reply-to');
  var contactReplyOriginal = document.getElementById('admin-contact-reply-original');
  var contactReplySubject = document.getElementById('admin-contact-reply-subject');
  var contactReplyMessage = document.getElementById('admin-contact-reply-message');
  var contactReplyMailto = document.getElementById('admin-contact-reply-mailto');
  var contactReplySubmit = document.getElementById('admin-contact-reply-submit');
  var activeReplyContact = null;
  var isSendingContactReply = false;

  function openContactReplyModal(contactItem) {
    if (!contactReplyModal || !contactItem) return;
    activeReplyContact = contactItem;
    setAlertBox(contactReplyAlert, '');
    if (contactReplyTo) {
      contactReplyTo.textContent = (contactItem.senderName || 'Pengunjung') + ' <' + (contactItem.senderContact || '') + '>';
    }
    if (contactReplyOriginal) {
      contactReplyOriginal.textContent = contactItem.message || '';
    }
    if (contactReplySubject) {
      contactReplySubject.value =
        'Re: ' + (contactItem.topic || 'Pertanyaan') + " - Bustanul Athfal 'Aisyiyah Pacitan";
    }
    if (contactReplyMessage) {
      contactReplyMessage.value = '';
    }
    if (contactReplyMailto) {
      var fallback = buildSafeContactReplyLink(
        contactItem.senderContact,
        contactItem.senderName,
        contactItem.topic
      );
      if (fallback && fallback.href) {
        contactReplyMailto.href = fallback.href;
        contactReplyMailto.hidden = false;
      } else {
        contactReplyMailto.hidden = true;
      }
    }
    openModal(contactReplyModal, contactReplyMessage || contactReplyClose);
    refreshIcons(contactReplyModal);
  }

  if (contactReplyClose) {
    contactReplyClose.addEventListener('click', function () {
      closeModal(contactReplyModal);
    });
  }
  if (contactReplyCancel) {
    contactReplyCancel.addEventListener('click', function () {
      closeModal(contactReplyModal);
    });
  }
  if (contactReplyModal) {
    contactReplyModal.addEventListener('click', function (e) {
      if (e.target === contactReplyModal) closeModal(contactReplyModal);
    });
  }
  if (contactReplyForm) {
    contactReplyForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (isSendingContactReply || !activeReplyContact || !window.ABA_API) return;
      setAlertBox(contactReplyAlert, '');

      var subjectVal = contactReplySubject ? contactReplySubject.value.trim() : '';
      var msgVal = contactReplyMessage ? contactReplyMessage.value.trim() : '';
      if (subjectVal.length < 3 || msgVal.length < 5) {
        setAlertBox(contactReplyAlert, 'Subjek (min. 3 karakter) dan isi balasan (min. 5 karakter) wajib diisi.');
        return;
      }

      var origHtml = contactReplySubmit ? contactReplySubmit.innerHTML : '';
      isSendingContactReply = true;
      if (contactReplySubmit) {
        contactReplySubmit.disabled = true;
        contactReplySubmit.textContent = 'Mengirim...';
      }

      try {
        var res = await window.ABA_API.replyAdminContactEmail(activeReplyContact.id, {
          subject: subjectVal,
          replyMessage: msgVal
        });
        closeModal(contactReplyModal);
        toast((res && res.message) || 'Balasan email berhasil dikirim.', 'success');
        loadAdminContactsList();
      } catch (err) {
        if (err && err.status === 401) return;
        setAlertBox(contactReplyAlert, (err && err.message) || 'Gagal mengirim balasan email.');
      } finally {
        isSendingContactReply = false;
        if (contactReplySubmit) {
          contactReplySubmit.disabled = false;
          contactReplySubmit.innerHTML = origHtml;
          refreshIcons(contactReplySubmit);
        }
      }
    });
  }

  // =========================================================================
  // AUTH & INITIALIZATION
  // =========================================================================
  if (passwordToggleBtn && passwordInput) {
    passwordToggleBtn.addEventListener('click', function () {
      var isHidden = passwordInput.type === 'password';
      passwordInput.type = isHidden ? 'text' : 'password';
      passwordToggleBtn.setAttribute('aria-pressed', String(isHidden));
      passwordToggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
      passwordToggleBtn.innerHTML =
        '<i data-lucide="' + (isHidden ? 'eye-off' : 'eye') + '" class="lucide-icon" aria-hidden="true"></i>';
      refreshIcons(passwordToggleBtn);
    });
  }

  if (identifierInput) {
    identifierInput.addEventListener('input', function () {
      setFieldError(identifierInput, 'err-admin-identifier', '');
    });
  }
  if (passwordInput) {
    passwordInput.addEventListener('input', function () {
      setFieldError(passwordInput, 'err-admin-password', '');
    });
  }

  if (loginForm) {
    loginForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (state.isLoggingIn || !window.ABA_API) return;

      setAlertBox(loginAlert, '');
      var identifier = identifierInput ? identifierInput.value.trim() : '';
      var password = passwordInput ? passwordInput.value : '';

      var idErr = identifier.length >= 3 ? '' : 'Masukkan username atau email minimal 3 karakter.';
      var passErr = password.length >= 1 ? '' : 'Password wajib diisi.';
      setFieldError(identifierInput, 'err-admin-identifier', idErr);
      setFieldError(passwordInput, 'err-admin-password', passErr);

      if (idErr) {
        if (identifierInput) identifierInput.focus();
        return;
      }
      if (passErr) {
        if (passwordInput) passwordInput.focus();
        return;
      }

      var origHtml = loginSubmitBtn ? loginSubmitBtn.innerHTML : '';
      state.isLoggingIn = true;
      if (loginSubmitBtn) {
        loginSubmitBtn.disabled = true;
        loginSubmitBtn.textContent = 'Memproses masuk...';
      }

      try {
        var res = await window.ABA_API.login(identifier, password);
        var admin = res && res.data && res.data.admin;
        if (passwordInput) passwordInput.value = '';
        showDashboardView(admin);
        switchTab('ppdb', true);
        toast('Selamat datang, ' + ((admin && (admin.fullName || admin.username)) || 'Admin') + '.', 'success');
      } catch (err) {
        setAlertBox(loginAlert, (err && err.message) || 'Username/email atau password salah.');
        if (passwordInput) passwordInput.focus();
      } finally {
        state.isLoggingIn = false;
        if (loginSubmitBtn) {
          loginSubmitBtn.disabled = false;
          loginSubmitBtn.innerHTML = origHtml;
          refreshIcons(loginSubmitBtn);
        }
      }
    });
  }

  if (logoutBtn) {
    logoutBtn.addEventListener('click', function () {
      if (window.ABA_API) {
        window.ABA_API.clearToken();
      }
      showLoginView('');
      toast('Anda telah keluar dari panel admin.', 'info');
    });
  }

  async function initAdminPanel() {
    if (!window.ABA_API) {
      showLoginView('Layanan API belum siap. Muat ulang halaman lalu coba lagi.');
      return;
    }

    window.ABA_API.onUnauthorized(handleUnauthorizedSession);

    var existingToken = window.ABA_API.getToken();
    if (!existingToken) {
      showLoginView('');
      return;
    }

    try {
      var res = await window.ABA_API.getMe();
      var admin = res && res.data && res.data.admin;
      if (!admin) {
        window.ABA_API.clearToken();
        showLoginView('');
        return;
      }
      showDashboardView(admin);
      switchTab('ppdb', true);
    } catch (err) {
      if (err && err.status === 401) return;
      showLoginView((err && err.message) || 'Tidak dapat memverifikasi sesi admin.');
    }
  }

  window.ABA_ADMIN = {
    openModal: openModal,
    closeModal: closeModal,
    openConfirmDialog: openConfirmDialog,
    confirmModal: confirmModal,
    refreshIcons: refreshIcons,
    toast: toast,
    escapeHtml: escapeHtml,
    safeImageUrl: safeImageUrl,
    resolveAdminPreviewSrc: resolveAdminPreviewSrc,
    extractMediaId: extractMediaId,
    cleanupUnreferencedMediaList: cleanupUnreferencedMediaList,
    formatBytes: formatBytes,
    formatDateTimeId: formatDateTimeId,
    buildSafeWaLink: buildSafeWaLink,
    triggerBlobDownload: triggerBlobDownload,
    renderPagination: renderPagination,
    setAlertBox: setAlertBox,
    setFieldError: setFieldError,
    registerTabLoader: function (tabKey, fn) {
      if (tabKey && typeof fn === 'function') {
        state.tabLoadHooks[tabKey] = fn;
      }
    },
    registerLoginHook: function (fn) {
      if (typeof fn === 'function') {
        state.loginHooks.push(fn);
        if (state.admin) {
          try {
            fn(state.admin);
          } catch (err) {
            // Ignore immediate login hook error
          }
        }
      }
    },
    registerLogoutCleanup: function (fn) {
      if (typeof fn === 'function') {
        state.logoutHooks.push(fn);
      }
    },
    registerModalCloseHook: function (fn) {
      if (typeof fn === 'function') {
        state.modalCloseHooks.push(fn);
      }
    },
  };

  initAdminPanel();
})();
