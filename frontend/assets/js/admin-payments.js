(function () {
  'use strict';

  var panelPayments = document.getElementById('panel-payments');
  if (!panelPayments) return;

  var PAYMENT_STATUS_META = {
    menunggu: { label: 'Menunggu ACC', badgeClass: 'text-bg-warning' },
    disetujui: { label: 'Disetujui (ACC)', badgeClass: 'text-bg-success' },
    ditolak: { label: 'Ditolak', badgeClass: 'text-bg-danger' },
  };

  // DOM References
  var sidebarBadgePayments = document.getElementById('sidebar-badge-payments');
  var refreshBtn = document.getElementById('payments-refresh-btn');
  var searchInput = document.getElementById('payments-search');
  var statusFilterSelect = document.getElementById('payments-filter-status');
  var resetFilterBtn = document.getElementById('payments-reset-filter-btn');
  var countInfo = document.getElementById('payments-count-info');
  var loadingEl = document.getElementById('payments-loading');
  var errorEl = document.getElementById('payments-error');
  var errorMsgEl = document.getElementById('payments-error-msg');
  var retryBtn = document.getElementById('payments-retry-btn');
  var emptyEl = document.getElementById('payments-empty');
  var tableWrap = document.getElementById('payments-table-wrap');
  var tableBody = document.getElementById('payments-table-body');
  var paginationNav = document.getElementById('payments-pagination');

  var statTotalEl = document.getElementById('stat-pay-total');
  var statMenungguEl = document.getElementById('stat-pay-menunggu');
  var statDisetujuiEl = document.getElementById('stat-pay-disetujui');
  var statDitolakEl = document.getElementById('stat-pay-ditolak');

  // Review Modal DOM
  var modalEl = document.getElementById('admin-payment-modal');
  var modalCloseBtn = document.getElementById('admin-payment-modal-close');
  var modalCodeEl = document.getElementById('admin-payment-modal-code');
  var modalStatusBadge = document.getElementById('admin-payment-modal-status-badge');
  var modalAlertEl = document.getElementById('admin-payment-alert');
  var modalInfoDl = document.getElementById('admin-payment-info-dl');
  var modalDocTitle = document.getElementById('admin-payment-doc-title');
  var modalDocOpenLink = document.getElementById('admin-payment-doc-open');
  var modalDocDownloadBtn = document.getElementById('admin-payment-doc-download');
  var modalDocStage = document.getElementById('admin-payment-doc-stage');
  var modalNotesInput = document.getElementById('admin-payment-notes-input');
  var modalApproveBtn = document.getElementById('admin-payment-approve-btn');
  var modalRejectBtn = document.getElementById('admin-payment-reject-btn');
  var modalWaLink = document.getElementById('admin-payment-wa-link');

  var state = {
    page: 1,
    limit: 10,
    search: '',
    status: '',
    items: [],
    requestSeq: 0,
    searchTimer: null,
    currentItem: null,
    isReviewing: false,
    previewUrl: null,
    previewSeq: 0,
  };

  function getHelper() {
    return window.ABA_ADMIN || null;
  }

  function escapeHtml(str) {
    var h = getHelper();
    if (h && typeof h.escapeHtml === 'function') {
      return h.escapeHtml(str);
    }
    return String(str == null ? '' : str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function buildParentUnlockUrl(paymentCode) {
    var origin = window.location && window.location.origin ? window.location.origin : 'https://aba-pacitan.vercel.app';
    return origin + '/ppdb.html?pay=' + encodeURIComponent(paymentCode) + '#formulir-ppdb';
  }

  function buildParentWaHref(item) {
    var h = getHelper();
    if (!h || typeof h.buildSafeWaLink !== 'function' || !item || !item.noWhatsapp) {
      return '';
    }
    var unlockUrl = buildParentUnlockUrl(item.paymentCode);
    var message = '';
    if (item.status === 'disetujui') {
      message =
        "Assalamu'alaikum Bapak/Ibu " +
        (item.namaOrangTua || '') +
        ", bukti pembayaran PPDB BA 'Aisyiyah Pacitan untuk ananda " +
        (item.namaAnak || '') +
        ' dengan kode ' +
        item.paymentCode +
        ' telah kami verifikasi dan DISETUJUI (ACC). Silakan lanjutkan mengisi Formulir Pendaftaran Tahap 2 melalui tautan berikut:\n' +
        unlockUrl +
        '\n\nKode Pembayaran: ' +
        item.paymentCode +
        '\nNo. WhatsApp terdaftar: ' +
        item.noWhatsapp +
        '\nTerima kasih.';
    } else if (item.status === 'ditolak') {
      message =
        "Assalamu'alaikum Bapak/Ibu " +
        (item.namaOrangTua || '') +
        ", mohon maaf bukti pembayaran PPDB untuk ananda " +
        (item.namaAnak || '') +
        ' (kode ' +
        item.paymentCode +
        ') belum dapat kami verifikasi.' +
        (item.adminNotes ? ' Catatan admin: ' + item.adminNotes + '.' : '') +
        ' Silakan unggah ulang bukti pembayaran yang jelas di ' +
        (window.location ? window.location.origin : 'https://aba-pacitan.vercel.app') +
        '/ppdb.html#formulir-ppdb.';
    } else {
      message =
        "Assalamu'alaikum Bapak/Ibu " +
        (item.namaOrangTua || '') +
        ", terima kasih telah mengirim bukti pembayaran PPDB untuk ananda " +
        (item.namaAnak || '') +
        ' (kode ' +
        item.paymentCode +
        '). Saat ini berkas sedang kami periksa.';
    }
    return h.buildSafeWaLink(item.noWhatsapp, message);
  }

  function updateSidebarBadge(pendingCount) {
    if (!sidebarBadgePayments) return;
    var count = Number(pendingCount || 0);
    sidebarBadgePayments.textContent = String(count);
    sidebarBadgePayments.hidden = count <= 0;
  }

  function renderSummary(summary) {
    var s = summary || {};
    if (statTotalEl) statTotalEl.textContent = String(s.total || 0);
    if (statMenungguEl) statMenungguEl.textContent = String(s.menunggu || 0);
    if (statDisetujuiEl) statDisetujuiEl.textContent = String(s.disetujui || 0);
    if (statDitolakEl) statDitolakEl.textContent = String(s.ditolak || 0);
    updateSidebarBadge(s.menunggu || 0);
  }

  function setPanelView(mode, errorText) {
    if (loadingEl) loadingEl.hidden = mode !== 'loading';
    if (errorEl) errorEl.hidden = mode !== 'error';
    if (emptyEl) emptyEl.hidden = mode !== 'empty';
    if (tableWrap) tableWrap.hidden = mode !== 'table';
    if (mode === 'error' && errorMsgEl) {
      errorMsgEl.textContent = errorText || 'Terjadi kesalahan saat memuat daftar verifikasi pembayaran.';
    }
  }

  function revokePreviewUrl() {
    state.previewSeq += 1;
    if (state.previewUrl) {
      URL.revokeObjectURL(state.previewUrl);
      state.previewUrl = null;
    }
    if (modalDocOpenLink) {
      modalDocOpenLink.setAttribute('href', '#');
      modalDocOpenLink.hidden = true;
    }
    if (modalDocStage) {
      modalDocStage.innerHTML = '';
    }
  }

  function updateModalHeaderAndActions(item) {
    var meta = PAYMENT_STATUS_META[item.status] || { label: item.status, badgeClass: 'text-bg-secondary' };
    if (modalCodeEl) modalCodeEl.textContent = item.paymentCode || '-';
    if (modalStatusBadge) {
      modalStatusBadge.className = 'badge ' + meta.badgeClass;
      modalStatusBadge.textContent = meta.label;
    }

    var h = getHelper();
    var formatDate = h && h.formatDateTimeId ? h.formatDateTimeId : function (v) { return v || '-'; };
    var stage2Text = item.isRegistrationCompleted
      ? 'Selesai diisi (' + (item.regCode || 'Terdaftar') + ')'
      : item.status === 'disetujui'
      ? 'Terbuka (menunggu orang tua mengisi Tahap 2)'
      : 'Terkunci (menunggu ACC admin)';

    if (modalInfoDl) {
      var rows = [
        ['Nama Calon Siswa', item.namaAnak],
        ['Nama Orang Tua / Wali', item.namaOrangTua],
        ['Nomor WhatsApp', item.noWhatsapp],
        ['Skema Pembayaran', item.rencanaBayar],
        ['Saluran Pembayaran', item.saluranBayar],
        ['Status Tahap 2', stage2Text],
        ['Waktu Kirim Bukti', formatDate(item.createdAt)],
        ['Terakhir Diverifikasi', item.reviewedAt ? formatDate(item.reviewedAt) + (item.reviewedByName ? ' oleh ' + item.reviewedByName : '') : 'Belum diverifikasi'],
      ];
      modalInfoDl.innerHTML = rows
        .map(function (pair) {
          return (
            '<div class="row admin-detail-row g-1 g-sm-3">' +
            '  <dt class="col-12 col-sm-4 small fw-semibold text-body-secondary">' + escapeHtml(pair[0]) + '</dt>' +
            '  <dd class="col-12 col-sm-8 small mb-0 text-break">' + escapeHtml(pair[1] == null || pair[1] === '' ? '-' : String(pair[1])) + '</dd>' +
            '</div>'
          );
        })
        .join('');
    }

    if (modalNotesInput) {
      modalNotesInput.value = item.adminNotes || '';
    }

    if (modalRejectBtn) {
      modalRejectBtn.disabled = Boolean(item.isRegistrationCompleted);
      modalRejectBtn.title = item.isRegistrationCompleted
        ? 'Tidak dapat ditolak karena formulir Tahap 2 sudah selesai dikirim.'
        : '';
    }

    if (modalWaLink) {
      var waHref = buildParentWaHref(item);
      if (waHref) {
        modalWaLink.setAttribute('href', waHref);
        modalWaLink.hidden = false;
      } else {
        modalWaLink.setAttribute('href', '#');
        modalWaLink.hidden = true;
      }
    }
  }

  async function loadProofPreview(item) {
    revokePreviewUrl();
    var seq = ++state.previewSeq;
    var doc = item && item.proofDocument;
    if (!doc || !doc.id || !window.ABA_API) {
      if (modalDocStage) {
        modalDocStage.innerHTML = '<p class="small text-body-secondary mb-0">Bukti pembayaran tidak tersedia.</p>';
      }
      return;
    }

    var h = getHelper();
    var sizeText = h && h.formatBytes && doc.sizeBytes ? ' (' + h.formatBytes(doc.sizeBytes) + ')' : '';
    if (modalDocTitle) {
      modalDocTitle.textContent = (doc.originalName || 'Bukti Pembayaran') + sizeText;
    }
    if (modalDocStage) {
      modalDocStage.innerHTML =
        '<div class="py-4 text-body-secondary">' +
        '  <div class="spinner-border spinner-border-sm text-success me-2" role="status" aria-hidden="true"></div>' +
        '  <span class="small">Memuat foto bukti pembayaran...</span>' +
        '</div>';
    }

    try {
      var res = await window.ABA_API.fetchAdminDocumentBlob(doc.id, false);
      if (seq !== state.previewSeq) return;

      var objectUrl = URL.createObjectURL(res.blob);
      state.previewUrl = objectUrl;

      if (modalDocOpenLink) {
        modalDocOpenLink.setAttribute('href', objectUrl);
        modalDocOpenLink.hidden = false;
      }

      if (modalDocStage) {
        if ((res.contentType || doc.mimeType || '').indexOf('image/') === 0) {
          modalDocStage.innerHTML =
            '<img src="' +
            escapeHtml(objectUrl) +
            '" alt="Bukti pembayaran ' +
            escapeHtml(item.namaAnak) +
            '" class="img-fluid rounded border shadow-sm" style="max-height: 440px; object-fit: contain;">';
        } else if ((res.contentType || doc.mimeType || '').indexOf('pdf') !== -1) {
          modalDocStage.innerHTML =
            '<iframe src="' +
            escapeHtml(objectUrl) +
            '" title="Pratinjau PDF bukti pembayaran" style="width: 100%; height: 420px; border: 0;"></iframe>';
        } else {
          modalDocStage.innerHTML =
            '<p class="small text-body-secondary mb-0">Pratinjau langsung tidak didukung untuk tipe file ini. Gunakan tombol Unduh Bukti.</p>';
        }
      }
    } catch (err) {
      if (seq !== state.previewSeq) return;
      if (err && err.status === 401) return;
      if (modalDocStage) {
        modalDocStage.innerHTML =
          '<p class="small text-danger mb-0">' +
          escapeHtml((err && err.message) || 'Gagal memuat pratinjau bukti pembayaran.') +
          '</p>';
      }
    }
  }

  function openReviewModal(item) {
    var h = getHelper();
    if (!modalEl || !h || !item) return;
    state.currentItem = item;
    h.setAlertBox(modalAlertEl, '');
    updateModalHeaderAndActions(item);
    h.openModal(modalEl, modalApproveBtn || modalCloseBtn);
    h.refreshIcons(modalEl);
    loadProofPreview(item);
  }

  async function submitDecision(id, nextStatus, adminNotes, triggerBtn) {
    if (state.isReviewing || !window.ABA_API) return;
    var h = getHelper();
    state.isReviewing = true;
    var origHtml = triggerBtn ? triggerBtn.innerHTML : '';
    if (triggerBtn) {
      triggerBtn.disabled = true;
    }
    if (modalApproveBtn) modalApproveBtn.disabled = true;
    if (modalRejectBtn) modalRejectBtn.disabled = true;
    if (h) h.setAlertBox(modalAlertEl, '');

    try {
      var payload = { status: nextStatus };
      if (adminNotes !== undefined) {
        payload.adminNotes = adminNotes;
      }
      var res = await window.ABA_API.reviewAdminPpdbPayment(id, payload);
      var updated = res && res.data;

      if (updated && state.currentItem && state.currentItem.id === updated.id) {
        state.currentItem = updated;
        updateModalHeaderAndActions(updated);
      }

      if (h) {
        h.toast(
          (res && res.message) ||
            (nextStatus === 'disetujui'
              ? 'Bukti pembayaran disetujui (ACC).'
              : 'Status verifikasi pembayaran diperbarui.'),
          nextStatus === 'disetujui' ? 'success' : 'info'
        );
      }

      loadPaymentsList();
    } catch (err) {
      if (err && err.status === 401) return;
      var msg = (err && err.message) || 'Gagal memperbarui status pembayaran.';
      if (modalEl && !modalEl.hidden && h) {
        h.setAlertBox(modalAlertEl, msg);
      } else if (h) {
        h.toast(msg, 'warning');
      }
    } finally {
      state.isReviewing = false;
      if (triggerBtn) {
        triggerBtn.disabled = false;
        if (origHtml) {
          triggerBtn.innerHTML = origHtml;
          if (h) h.refreshIcons(triggerBtn);
        }
      }
      if (modalApproveBtn) modalApproveBtn.disabled = false;
      if (modalRejectBtn) {
        modalRejectBtn.disabled = Boolean(state.currentItem && state.currentItem.isRegistrationCompleted);
      }
    }
  }

  function renderTable(items) {
    if (!tableBody) return;
    var h = getHelper();
    var formatDate = h && h.formatDateTimeId ? h.formatDateTimeId : function (v) { return v || '-'; };

    tableBody.innerHTML = items
      .map(function (item) {
        var meta = PAYMENT_STATUS_META[item.status] || { label: item.status, badgeClass: 'text-bg-secondary' };
        var waHref = buildParentWaHref(item);
        var stage2Badge = item.isRegistrationCompleted
          ? '<span class="badge text-bg-primary-subtle text-primary-emphasis border mt-1 d-inline-block">Tahap 2: ' +
            escapeHtml(item.regCode || 'Selesai') +
            '</span>'
          : item.status === 'disetujui'
          ? '<span class="small text-success d-block mt-1">Tahap 2 sudah terbuka</span>'
          : '<span class="small text-body-secondary d-block mt-1">Tahap 2 masih terkunci</span>';

        var quickAccBtn =
          item.status === 'menunggu'
            ? '<button type="button" data-pay-acc="' +
              escapeHtml(item.id) +
              '" class="btn btn-success btn-sm" title="Langsung ACC pembayaran ini">' +
              '<i data-lucide="check" class="lucide-icon" aria-hidden="true"></i> ACC' +
              '</button>'
            : '';

        var waBtn = waHref
          ? '<a href="' +
            escapeHtml(waHref) +
            '" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm" title="Kirim notifikasi ke WhatsApp orang tua">' +
            '<i data-lucide="message-circle" class="lucide-icon" aria-hidden="true"></i> WA' +
            '</a>'
          : '';

        var deleteBtn = !item.isRegistrationCompleted
          ? '<button type="button" data-pay-delete="' +
            escapeHtml(item.id) +
            '" class="btn btn-outline-danger btn-sm" title="Hapus data pembayaran">' +
            '<i data-lucide="trash-2" class="lucide-icon" aria-hidden="true"></i>' +
            '</button>'
          : '';

        return (
          '<tr>' +
          '  <td class="ps-3"><code class="fw-semibold text-success-emphasis">' + escapeHtml(item.paymentCode) + '</code></td>' +
          '  <td>' +
          '    <div class="fw-semibold">' + escapeHtml(item.namaAnak) + '</div>' +
          '    <div class="small text-body-secondary">Ortu: ' + escapeHtml(item.namaOrangTua) + ' &bull; ' + escapeHtml(item.noWhatsapp) + '</div>' +
          '  </td>' +
          '  <td>' +
          '    <div class="small fw-medium">' + escapeHtml(item.rencanaBayar) + '</div>' +
          '    <div class="small text-body-secondary">' + escapeHtml(item.saluranBayar) + '</div>' +
          '  </td>' +
          '  <td>' +
          '    <span class="badge ' + meta.badgeClass + '">' + escapeHtml(meta.label) + '</span>' +
          '    ' + stage2Badge +
          '  </td>' +
          '  <td class="small text-body-secondary text-nowrap">' + escapeHtml(formatDate(item.createdAt)) + '</td>' +
          '  <td class="text-end pe-3 text-nowrap">' +
          '    <div class="d-inline-flex flex-wrap justify-content-end gap-1">' +
          '      <button type="button" data-pay-review="' + escapeHtml(item.id) + '" class="btn btn-outline-primary btn-sm">' +
          '        <i data-lucide="eye" class="lucide-icon" aria-hidden="true"></i> Periksa' +
          '      </button>' +
          '      ' + quickAccBtn +
          '      ' + waBtn +
          '      ' + deleteBtn +
          '    </div>' +
          '  </td>' +
          '</tr>'
        );
      })
      .join('');

    tableBody.querySelectorAll('[data-pay-review]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = btn.getAttribute('data-pay-review');
        var item = state.items.find(function (x) { return x.id === id; });
        if (item) openReviewModal(item);
      });
    });

    tableBody.querySelectorAll('[data-pay-acc]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = btn.getAttribute('data-pay-acc');
        var item = state.items.find(function (x) { return x.id === id; });
        if (!item) return;
        submitDecision(item.id, 'disetujui', item.adminNotes || 'Pembayaran terverifikasi oleh admin.', btn);
      });
    });

    tableBody.querySelectorAll('[data-pay-delete]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = btn.getAttribute('data-pay-delete');
        var item = state.items.find(function (x) { return x.id === id; });
        if (!item || !h) return;
        h.openConfirmDialog({
          title: 'Hapus Pengajuan Pembayaran?',
          message:
            'Data pengajuan pembayaran ' +
            item.paymentCode +
            ' atas nama ' +
            item.namaAnak +
            ' beserta file bukti transfernya akan dihapus permanen.',
          confirmLabel: 'Ya, Hapus',
          onConfirm: async function () {
            try {
              await window.ABA_API.deleteAdminPpdbPayment(item.id);
              h.closeModal(h.confirmModal);
              h.toast('Pengajuan pembayaran ' + item.paymentCode + ' berhasil dihapus.', 'success');
              if (state.items.length === 1 && state.page > 1) {
                state.page -= 1;
              }
              loadPaymentsList();
            } catch (err) {
              if (err && err.status === 401) return;
              h.closeModal(h.confirmModal);
              h.toast((err && err.message) || 'Gagal menghapus pengajuan pembayaran.', 'warning');
            }
          },
        });
      });
    });
  }

  async function loadPaymentsList() {
    if (!window.ABA_API) return;
    var seq = ++state.requestSeq;
    setPanelView('loading');
    if (countInfo) countInfo.textContent = 'Memuat data verifikasi pembayaran...';

    try {
      var params = {
        page: state.page,
        limit: state.limit,
      };
      if (state.status) params.status = state.status;
      if (state.search.trim()) params.search = state.search.trim();

      var res = await window.ABA_API.getAdminPpdbPayments(params);
      if (seq !== state.requestSeq) return;

      var items = Array.isArray(res && res.data) ? res.data : [];
      var meta = (res && res.meta) || {};
      var total = typeof meta.total === 'number' ? meta.total : items.length;
      var totalPages = typeof meta.totalPages === 'number' ? meta.totalPages : 0;

      renderSummary(meta.summary);

      if (totalPages > 0 && state.page > totalPages) {
        state.page = totalPages;
        loadPaymentsList();
        return;
      }

      state.items = items;
      if (countInfo) {
        countInfo.textContent = 'Menampilkan ' + items.length + ' dari ' + total + ' pengajuan pembayaran';
      }

      var h = getHelper();
      if (items.length === 0) {
        setPanelView('empty');
        if (h && h.renderPagination) h.renderPagination(paginationNav, 1, 0, function () {});
        if (h) h.refreshIcons(panelPayments);
        return;
      }

      renderTable(items);
      setPanelView('table');
      if (h && h.renderPagination) {
        h.renderPagination(paginationNav, state.page, totalPages, function (nextPage) {
          state.page = nextPage;
          loadPaymentsList();
        });
      }
      if (h) h.refreshIcons(panelPayments);
    } catch (err) {
      if (seq !== state.requestSeq) return;
      if (err && err.status === 401) return;
      if (countInfo) countInfo.textContent = 'Gagal memuat verifikasi pembayaran';
      setPanelView('error', err && err.message);
      var h2 = getHelper();
      if (h2 && h2.renderPagination) h2.renderPagination(paginationNav, 1, 0, function () {});
      if (h2) h2.refreshIcons(panelPayments);
    }
  }

  async function prefetchPendingBadge() {
    if (!window.ABA_API || !window.ABA_API.getToken()) return;
    try {
      var res = await window.ABA_API.getAdminPpdbPayments({ page: 1, limit: 1 });
      var summary = res && res.meta && res.meta.summary;
      if (summary) {
        updateSidebarBadge(summary.menunggu || 0);
      }
    } catch (err) {
      // Abaikan error prefetch badge diam-diam
    }
  }

  // Event Listeners
  if (refreshBtn) refreshBtn.addEventListener('click', loadPaymentsList);
  if (retryBtn) retryBtn.addEventListener('click', loadPaymentsList);

  if (searchInput) {
    searchInput.addEventListener('input', function () {
      if (state.searchTimer) clearTimeout(state.searchTimer);
      state.searchTimer = setTimeout(function () {
        state.searchTimer = null;
        state.search = searchInput.value;
        state.page = 1;
        loadPaymentsList();
      }, 250);
    });
  }

  if (statusFilterSelect) {
    statusFilterSelect.addEventListener('change', function () {
      state.status = statusFilterSelect.value;
      state.page = 1;
      loadPaymentsList();
    });
  }

  if (resetFilterBtn) {
    resetFilterBtn.addEventListener('click', function () {
      state.search = '';
      state.status = '';
      state.page = 1;
      if (searchInput) searchInput.value = '';
      if (statusFilterSelect) statusFilterSelect.value = '';
      loadPaymentsList();
    });
  }

  if (modalCloseBtn) {
    modalCloseBtn.addEventListener('click', function () {
      var h = getHelper();
      if (h) h.closeModal(modalEl);
    });
  }

  if (modalEl) {
    modalEl.addEventListener('click', function (e) {
      if (e.target === modalEl) {
        var h = getHelper();
        if (h) h.closeModal(modalEl);
      }
    });
  }

  if (modalApproveBtn) {
    modalApproveBtn.addEventListener('click', function () {
      if (!state.currentItem) return;
      var notes = modalNotesInput ? modalNotesInput.value.trim() : '';
      submitDecision(state.currentItem.id, 'disetujui', notes || null, modalApproveBtn);
    });
  }

  if (modalRejectBtn) {
    modalRejectBtn.addEventListener('click', function () {
      if (!state.currentItem) return;
      var notes = modalNotesInput ? modalNotesInput.value.trim() : '';
      submitDecision(state.currentItem.id, 'ditolak', notes || null, modalRejectBtn);
    });
  }

  if (modalDocDownloadBtn) {
    modalDocDownloadBtn.addEventListener('click', async function () {
      var item = state.currentItem;
      var doc = item && item.proofDocument;
      var h = getHelper();
      if (!doc || !doc.id || !window.ABA_API || !h) return;
      modalDocDownloadBtn.disabled = true;
      try {
        var res = await window.ABA_API.fetchAdminDocumentBlob(doc.id, true);
        h.triggerBlobDownload(res.blob, res.filename || doc.originalName || 'bukti-pembayaran');
      } catch (err) {
        if (err && err.status === 401) return;
        h.toast((err && err.message) || 'Gagal mengunduh bukti pembayaran.', 'warning');
      } finally {
        modalDocDownloadBtn.disabled = false;
      }
    });
  }

  // Register Hooks onto ABA_ADMIN
  var adminApi = getHelper();
  if (adminApi) {
    adminApi.registerTabLoader('payments', loadPaymentsList);
    adminApi.registerLoginHook(prefetchPendingBadge);
    adminApi.registerModalCloseHook(function (closedEl) {
      if (closedEl === modalEl) {
        revokePreviewUrl();
        state.currentItem = null;
      }
    });
    adminApi.registerLogoutCleanup(function () {
      state.requestSeq += 1;
      if (state.searchTimer) {
        clearTimeout(state.searchTimer);
        state.searchTimer = null;
      }
      state.items = [];
      state.currentItem = null;
      revokePreviewUrl();
      if (tableBody) tableBody.innerHTML = '';
      updateSidebarBadge(0);
    });
  }
})();
