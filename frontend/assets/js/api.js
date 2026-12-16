(function () {
  'use strict';

  var TOKEN_STORAGE_KEY = 'aba_admin_token';
  var NETWORK_ERROR_MESSAGE =
    'Tidak dapat terhubung ke server. Periksa koneksi internet Anda lalu coba lagi.';
  var unauthorizedListener = null;

  function getToken() {
    try {
      return window.sessionStorage.getItem(TOKEN_STORAGE_KEY) || null;
    } catch (err) {
      return null;
    }
  }

  function setToken(token) {
    try {
      if (token) {
        window.sessionStorage.setItem(TOKEN_STORAGE_KEY, String(token));
      } else {
        window.sessionStorage.removeItem(TOKEN_STORAGE_KEY);
      }
    } catch (err) {
      // Ignore storage restrictions cleanly
    }
  }

  function clearToken() {
    try {
      window.sessionStorage.removeItem(TOKEN_STORAGE_KEY);
    } catch (err) {
      // Ignore storage restrictions cleanly
    }
  }

  function onUnauthorized(callback) {
    unauthorizedListener = typeof callback === 'function' ? callback : null;
  }

  function notifyUnauthorized(errObj) {
    clearToken();
    if (typeof unauthorizedListener === 'function') {
      try {
        unauthorizedListener(errObj);
      } catch (listenerErr) {
        // Prevent listener errors from masking HTTP 401 rejection
      }
    }
  }

  function normalizeApiPath(path) {
    var raw = String(path || '');
    if (raw === '/api' || raw.indexOf('/api/') === 0) {
      return raw;
    }
    return '/api' + (raw.charAt(0) === '/' ? raw : '/' + raw);
  }

  function buildQueryString(params) {
    if (!params || typeof params !== 'object') {
      return '';
    }
    var searchParams = new URLSearchParams();
    Object.keys(params).forEach(function (key) {
      var value = params[key];
      if (value === undefined || value === null || value === '') {
        return;
      }
      searchParams.set(key, String(value));
    });
    var serialized = searchParams.toString();
    return serialized ? '?' + serialized : '';
  }

  function isPlainObject(value) {
    if (!value || typeof value !== 'object') {
      return false;
    }
    if (typeof FormData !== 'undefined' && value instanceof FormData) {
      return false;
    }
    if (typeof Blob !== 'undefined' && value instanceof Blob) {
      return false;
    }
    return Object.prototype.toString.call(value) === '[object Object]';
  }

  function parseDispositionFilename(disposition, fallbackName) {
    if (!disposition || typeof disposition !== 'string') {
      return fallbackName;
    }

    var utf8Match = /filename\*\s*=\s*UTF-8''([^;]+)/i.exec(disposition);
    if (utf8Match && utf8Match[1]) {
      try {
        return decodeURIComponent(utf8Match[1].trim().replace(/^"|"$/g, ''));
      } catch (e) {
        return utf8Match[1].trim().replace(/^"|"$/g, '') || fallbackName;
      }
    }

    var quotedMatch = /filename\s*=\s*"([^"]+)"/i.exec(disposition);
    if (quotedMatch && quotedMatch[1]) {
      return quotedMatch[1].trim() || fallbackName;
    }

    var plainMatch = /filename\s*=\s*([^;]+)/i.exec(disposition);
    if (plainMatch && plainMatch[1]) {
      return plainMatch[1].trim().replace(/^"|"$/g, '') || fallbackName;
    }

    return fallbackName;
  }

  function createNetworkError() {
    return {
      status: 0,
      message: NETWORK_ERROR_MESSAGE,
      errors: [],
    };
  }

  async function safeParseJson(res) {
    try {
      return await res.json();
    } catch (err) {
      return {};
    }
  }

  function createApiError(status, json) {
    var payload = json && typeof json === 'object' ? json : {};
    return {
      status: status,
      message: payload.message || 'Terjadi kesalahan pada server.',
      errors: Array.isArray(payload.errors) ? payload.errors : [],
    };
  }

  async function request(path, options) {
    var opts = options || {};
    var url = normalizeApiPath(path);
    var headers = Object.assign({ Accept: 'application/json' }, opts.headers || {});
    var body = opts.body;
    var isFormData = typeof FormData !== 'undefined' && body instanceof FormData;

    if (body !== undefined && body !== null && !isFormData && isPlainObject(body)) {
      if (!headers['Content-Type']) {
        headers['Content-Type'] = 'application/json';
      }
      body = JSON.stringify(body);
    }

    if (opts.auth === true) {
      var token = getToken();
      if (token) {
        headers.Authorization = 'Bearer ' + token;
      }
    }

    var fetchOptions = {
      method: opts.method || 'GET',
      headers: headers,
      credentials: 'same-origin',
    };

    if (body !== undefined) {
      fetchOptions.body = body;
    }

    if (opts.signal) {
      fetchOptions.signal = opts.signal;
    }

    var res;
    try {
      res = await window.fetch(url, fetchOptions);
    } catch (networkErr) {
      throw createNetworkError();
    }

    var json = await safeParseJson(res);

    if (!res.ok) {
      var apiErr = createApiError(res.status, json);
      if (res.status === 401 && opts.auth === true) {
        notifyUnauthorized(apiErr);
      }
      throw apiErr;
    }

    return json;
  }

  async function fetchAuthenticatedBlob(path, defaultFilename) {
    var url = normalizeApiPath(path);
    var headers = { Accept: '*/*' };
    var token = getToken();
    if (token) {
      headers.Authorization = 'Bearer ' + token;
    }

    var res;
    try {
      res = await window.fetch(url, {
        method: 'GET',
        headers: headers,
        credentials: 'same-origin',
      });
    } catch (networkErr) {
      throw createNetworkError();
    }

    if (!res.ok) {
      var json = await safeParseJson(res);
      var apiErr = createApiError(res.status, json);
      if (res.status === 401) {
        notifyUnauthorized(apiErr);
      }
      throw apiErr;
    }

    var blob = await res.blob();
    var contentType = res.headers.get('Content-Type') || '';
    var filename = parseDispositionFilename(
      res.headers.get('Content-Disposition'),
      defaultFilename
    );

    return {
      blob: blob,
      contentType: contentType,
      filename: filename,
    };
  }

  // Public API methods
  function uploadPpdbDocument(file, docType) {
    var formData = new FormData();
    formData.append('docType', docType);
    formData.append('file', file);
    return request('/ppdb/uploads', {
      method: 'POST',
      body: formData,
    });
  }

  function submitPpdbRegistration(payload) {
    return request('/ppdb/registrations', {
      method: 'POST',
      body: payload,
    });
  }

  function attachPpdbPaymentProof(payload) {
    return request('/ppdb/payment-proof', {
      method: 'POST',
      body: payload,
    });
  }

  function submitPpdbPaymentSubmission(payload) {
    return request('/ppdb/payment-submissions', {
      method: 'POST',
      body: payload,
    });
  }

  function checkPpdbPaymentStatus(payload) {
    return request('/ppdb/payment-submissions/status', {
      method: 'POST',
      body: payload,
    });
  }

  function getNews(params) {
    return request('/news' + buildQueryString(params));
  }

  function getNewsBySlug(slug) {
    return request('/news/' + encodeURIComponent(slug));
  }

  function submitContact(payload) {
    return request('/contacts', {
      method: 'POST',
      body: payload,
    });
  }

  function getSiteContent() {
    return request('/site-content');
  }

  function getGallery(params) {
    return request('/gallery' + buildQueryString(params));
  }

  function getAchievements() {
    return request('/achievements');
  }

  // Admin API methods
  async function login(identifier, password) {
    var res = await request('/auth/login', {
      method: 'POST',
      body: {
        identifier: identifier,
        password: password,
      },
    });
    if (res && res.data && res.data.token) {
      setToken(res.data.token);
    }
    return res;
  }

  function getMe() {
    return request('/auth/me', { auth: true });
  }

  function getAdminPpdbList(params) {
    return request('/admin/ppdb' + buildQueryString(params), { auth: true });
  }

  function getAdminPpdbDetail(id) {
    return request('/admin/ppdb/' + encodeURIComponent(id), { auth: true });
  }

  function updateAdminPpdb(id, body) {
    return request('/admin/ppdb/' + encodeURIComponent(id), {
      method: 'PATCH',
      body: body,
      auth: true,
    });
  }

  function deleteAdminPpdb(id) {
    return request('/admin/ppdb/' + encodeURIComponent(id), {
      method: 'DELETE',
      auth: true,
    });
  }

  async function downloadAdminPpdbCsv(params) {
    var result = await fetchAuthenticatedBlob(
      '/admin/ppdb/export' + buildQueryString(params),
      'rekap-ppdb-2026-2027.csv'
    );
    return {
      blob: result.blob,
      filename: result.filename,
    };
  }

  function fetchAdminDocumentBlob(docId, download) {
    var suffix = download === false ? '?download=0' : '';
    return fetchAuthenticatedBlob(
      '/admin/ppdb/documents/' + encodeURIComponent(docId) + suffix,
      'dokumen-ppdb'
    );
  }

  function getAdminPpdbPayments(params) {
    return request('/admin/ppdb/payments' + buildQueryString(params), { auth: true });
  }

  function reviewAdminPpdbPayment(id, body) {
    return request('/admin/ppdb/payments/' + encodeURIComponent(id), {
      method: 'PATCH',
      body: body,
      auth: true,
    });
  }

  function deleteAdminPpdbPayment(id) {
    return request('/admin/ppdb/payments/' + encodeURIComponent(id), {
      method: 'DELETE',
      auth: true,
    });
  }

  function getAdminNewsList(params) {
    return request('/admin/news' + buildQueryString(params), { auth: true });
  }

  function createAdminNews(body) {
    return request('/admin/news', {
      method: 'POST',
      body: body,
      auth: true,
    });
  }

  function updateAdminNews(id, body) {
    return request('/admin/news/' + encodeURIComponent(id), {
      method: 'PUT',
      body: body,
      auth: true,
    });
  }

  function deleteAdminNews(id) {
    return request('/admin/news/' + encodeURIComponent(id), {
      method: 'DELETE',
      auth: true,
    });
  }

  function getAdminContacts(params) {
    return request('/admin/contacts' + buildQueryString(params), { auth: true });
  }

  function updateAdminContact(id, body) {
    return request('/admin/contacts/' + encodeURIComponent(id), {
      method: 'PATCH',
      body: body,
      auth: true,
    });
  }

  function replyAdminContactEmail(id, body) {
    return request('/admin/contacts/' + encodeURIComponent(id) + '/reply', {
      method: 'POST',
      body: body,
      auth: true,
    });
  }

  function deleteAdminContact(id) {
    return request('/admin/contacts/' + encodeURIComponent(id), {
      method: 'DELETE',
      auth: true,
    });
  }

  function uploadAdminMedia(file) {
    var formData = new FormData();
    formData.append('file', file);
    return request('/admin/media', {
      method: 'POST',
      body: formData,
      auth: true,
    });
  }

  function deleteAdminMedia(id) {
    return request('/admin/media/' + encodeURIComponent(id), {
      method: 'DELETE',
      auth: true,
    });
  }

  function getAdminSiteContent() {
    return request('/admin/site-content', { auth: true });
  }

  function updateAdminHeroContent(body) {
    return request('/admin/site-content/hero', {
      method: 'PUT',
      body: body,
      auth: true,
    });
  }

  function createAdminHeroSlide(body) {
    return request('/admin/site-content/hero-slides', {
      method: 'POST',
      body: body,
      auth: true,
    });
  }

  function updateAdminHeroSlide(id, body) {
    return request('/admin/site-content/hero-slides/' + encodeURIComponent(id), {
      method: 'PUT',
      body: body,
      auth: true,
    });
  }

  function deleteAdminHeroSlide(id) {
    return request('/admin/site-content/hero-slides/' + encodeURIComponent(id), {
      method: 'DELETE',
      auth: true,
    });
  }

  function updateAdminPrincipalGreeting(body) {
    return request('/admin/site-content/principal', {
      method: 'PUT',
      body: body,
      auth: true,
    });
  }

  function updateAdminHallwayInfo(body) {
    return request('/admin/site-content/hallway', {
      method: 'PUT',
      body: body,
      auth: true,
    });
  }

  function updateAdminAboutSchool(body) {
    return request('/admin/site-content/about', {
      method: 'PUT',
      body: body,
      auth: true,
    });
  }

  function updateAdminFeaturedPrograms(body) {
    return request('/admin/site-content/featured-programs', {
      method: 'PUT',
      body: body,
      auth: true,
    });
  }

  function updateAdminTeachersTeam(body) {
    return request('/admin/site-content/teachers', {
      method: 'PUT',
      body: body,
      auth: true,
    });
  }

  function createAdminFacility(body) {
    return request('/admin/site-content/facilities', {
      method: 'POST',
      body: body,
      auth: true,
    });
  }

  function updateAdminFacility(id, body) {
    return request('/admin/site-content/facilities/' + encodeURIComponent(id), {
      method: 'PUT',
      body: body,
      auth: true,
    });
  }

  function deleteAdminFacility(id) {
    return request('/admin/site-content/facilities/' + encodeURIComponent(id), {
      method: 'DELETE',
      auth: true,
    });
  }

  function createAdminGalleryItem(body) {
    return request('/admin/site-content/gallery', {
      method: 'POST',
      body: body,
      auth: true,
    });
  }

  function updateAdminGalleryItem(id, body) {
    return request('/admin/site-content/gallery/' + encodeURIComponent(id), {
      method: 'PUT',
      body: body,
      auth: true,
    });
  }

  function deleteAdminGalleryItem(id) {
    return request('/admin/site-content/gallery/' + encodeURIComponent(id), {
      method: 'DELETE',
      auth: true,
    });
  }

  function createAdminAchievement(body) {
    return request('/admin/site-content/achievements', {
      method: 'POST',
      body: body,
      auth: true,
    });
  }

  function updateAdminAchievement(id, body) {
    return request('/admin/site-content/achievements/' + encodeURIComponent(id), {
      method: 'PUT',
      body: body,
      auth: true,
    });
  }

  function deleteAdminAchievement(id) {
    return request('/admin/site-content/achievements/' + encodeURIComponent(id), {
      method: 'DELETE',
      auth: true,
    });
  }

  window.ABA_API = {
    getToken: getToken,
    setToken: setToken,
    clearToken: clearToken,
    onUnauthorized: onUnauthorized,
    request: request,
    uploadPpdbDocument: uploadPpdbDocument,
    submitPpdbRegistration: submitPpdbRegistration,
    attachPpdbPaymentProof: attachPpdbPaymentProof,
    submitPpdbPaymentSubmission: submitPpdbPaymentSubmission,
    checkPpdbPaymentStatus: checkPpdbPaymentStatus,
    getNews: getNews,
    getNewsBySlug: getNewsBySlug,
    submitContact: submitContact,
    getSiteContent: getSiteContent,
    getGallery: getGallery,
    getAchievements: getAchievements,
    login: login,
    getMe: getMe,
    getAdminPpdbList: getAdminPpdbList,
    getAdminPpdbDetail: getAdminPpdbDetail,
    updateAdminPpdb: updateAdminPpdb,
    deleteAdminPpdb: deleteAdminPpdb,
    downloadAdminPpdbCsv: downloadAdminPpdbCsv,
    fetchAdminDocumentBlob: fetchAdminDocumentBlob,
    getAdminPpdbPayments: getAdminPpdbPayments,
    reviewAdminPpdbPayment: reviewAdminPpdbPayment,
    deleteAdminPpdbPayment: deleteAdminPpdbPayment,
    getAdminNewsList: getAdminNewsList,
    createAdminNews: createAdminNews,
    updateAdminNews: updateAdminNews,
    deleteAdminNews: deleteAdminNews,
    getAdminContacts: getAdminContacts,
    updateAdminContact: updateAdminContact,
    replyAdminContactEmail: replyAdminContactEmail,
    deleteAdminContact: deleteAdminContact,
    uploadAdminMedia: uploadAdminMedia,
    deleteAdminMedia: deleteAdminMedia,
    getAdminSiteContent: getAdminSiteContent,
    updateAdminHeroContent: updateAdminHeroContent,
    createAdminHeroSlide: createAdminHeroSlide,
    updateAdminHeroSlide: updateAdminHeroSlide,
    deleteAdminHeroSlide: deleteAdminHeroSlide,
    updateAdminPrincipalGreeting: updateAdminPrincipalGreeting,
    updateAdminHallwayInfo: updateAdminHallwayInfo,
    updateAdminAboutSchool: updateAdminAboutSchool,
    updateAdminFeaturedPrograms: updateAdminFeaturedPrograms,
    updateAdminTeachersTeam: updateAdminTeachersTeam,
    createAdminFacility: createAdminFacility,
    updateAdminFacility: updateAdminFacility,
    deleteAdminFacility: deleteAdminFacility,
    createAdminGalleryItem: createAdminGalleryItem,
    updateAdminGalleryItem: updateAdminGalleryItem,
    deleteAdminGalleryItem: deleteAdminGalleryItem,
    createAdminAchievement: createAdminAchievement,
    updateAdminAchievement: updateAdminAchievement,
    deleteAdminAchievement: deleteAdminAchievement,
  };
})();
