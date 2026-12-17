(() => {
  'use strict';

  const LS_KEY = 'upfa_uploads_v1';
  const MAX_SIZE = 1024 * 1024 * 1024;
  const MAX_FILES = 1;

  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  function showToast(message, type = 'primary') {
    const container = $('#toastContainer');
    if (!container) return;
    const icons = { primary: 'bi-info-circle-fill', success: 'bi-check-circle-fill', danger: 'bi-x-circle-fill', warning: 'bi-exclamation-triangle-fill' };
    const el = document.createElement('div');
    el.className = 'toast align-items-center border-0';
    el.setAttribute('role', 'alert');
    el.innerHTML = `
      <div class="d-flex">
        <div class="toast-body"><i class="bi ${icons[type] || icons.primary} ms-2"></i>${message}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>`;
    container.appendChild(el);
    const toast = new bootstrap.Toast(el, { delay: 4000 });
    toast.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
  }

  function formatBytes(bytes) {
    if (bytes === 0) return '0 بایت';
    const units = ['بایت', 'کیلوبایت', 'مگابایت', 'گیگابایت'];
    const i = Math.floor(Math.log(bytes) / Math.log(1024));
    return `${(bytes / Math.pow(1024, i)).toFixed(2)} ${units[i]}`;
  }

  function formatSpeed(bytesPerSec) {
    return formatBytes(bytesPerSec) + '/ثانیه';
  }

  function formatEta(seconds) {
    if (!isFinite(seconds) || seconds < 0) return '';
    if (seconds < 60) return Math.ceil(seconds) + ' ثانیه';
    return Math.ceil(seconds / 60) + ' دقیقه';
  }

  function iconForMime(mime, ext) {
    ext = (ext || '').toLowerCase();
    if (mime?.startsWith('image/')) return 'bi-file-earmark-image';
    if (mime?.startsWith('video/')) return 'bi-file-earmark-play';
    if (mime?.startsWith('audio/')) return 'bi-file-earmark-music';
    if (mime === 'application/pdf') return 'bi-file-earmark-pdf';
    if (['zip', 'rar', '7z', 'tar', 'gz'].includes(ext)) return 'bi-file-earmark-zip';
    if (['doc', 'docx'].includes(ext)) return 'bi-file-earmark-word';
    if (['xls', 'xlsx', 'csv'].includes(ext)) return 'bi-file-earmark-excel';
    if (['ppt', 'pptx'].includes(ext)) return 'bi-file-earmark-ppt';
    if (['txt', 'md', 'log'].includes(ext)) return 'bi-file-earmark-text';
    return 'bi-file-earmark';
  }

  function getMyUploads() {
    try {
      const raw = localStorage.getItem(LS_KEY);
      return raw ? JSON.parse(raw) : [];
    } catch (e) {
      return [];
    }
  }

  function saveMyUploads(list) {
    localStorage.setItem(LS_KEY, JSON.stringify(list));
  }

  function addMyUpload(entry) {
    const list = getMyUploads();
    list.unshift(entry);
    saveMyUploads(list);
  }

  function removeMyUpload(id) {
    const list = getMyUploads().filter(u => u.id !== id);
    saveMyUploads(list);
  }

  const captchaEnabled = window.UPFA_CAPTCHA_ENABLED === true;
  let currentCaptchaId = null;
  const captchaQuestionEl = $('#captchaQuestion');
  const captchaAnswerEl = $('#captchaAnswer');
  const captchaRefreshBtn = $('#captchaRefreshBtn');

  async function loadCaptcha() {
    if (!captchaEnabled || !captchaQuestionEl) return;
    captchaQuestionEl.textContent = 'در حال بارگذاری...';
    try {
      const res = await fetch('/api/captcha.php');
      const data = await res.json();
      if (data.ok && data.enabled) {
        currentCaptchaId = data.id;
        captchaQuestionEl.textContent = data.question + ' = ?';
      }
    } catch (e) {
      captchaQuestionEl.textContent = 'خطا در بارگذاری';
    }
    if (captchaAnswerEl) captchaAnswerEl.value = '';
  }
  captchaRefreshBtn?.addEventListener('click', loadCaptcha);
  if (captchaEnabled) loadCaptcha();

  const dropzone = $('#dropzone');
  const fileInput = $('#fileInput');
  const form = $('#uploadForm');
  const filesListEl = $('#selectedFilesList');
  const errorBox = $('#errorBox');
  const uploadBtn = $('#uploadBtn');
  const progressWrap = $('#progressWrap');
  const progressBar = $('#progressBar');
  const progressLabel = $('#progressLabel');
  const resultBox = $('#resultBox');
  const resultTitle = $('#resultTitle');
  const resultSingleLinks = $('#resultSingleLinks');
  const resultLink = $('#resultLink');
  const copyLinkBtn = $('#copyLinkBtn');
  const viewLinkBtn = $('#viewLinkBtn');
  const resultGroupLinks = $('#resultGroupLinks');
  const resultGroupLink = $('#resultGroupLink');
  const groupCountEl = $('#groupCount');
  const togglePassBtn = $('#togglePassBtn');
  const passwordInput = $('#passwordInput');
  const maxDownloadsSelect = $('#maxDownloadsSelect');

  let selectedFiles = [];

  function setError(msg) {
    if (!msg) {
      errorBox.classList.add('d-none');
      errorBox.textContent = '';
      return;
    }
    errorBox.textContent = msg;
    errorBox.classList.remove('d-none');
  }

  function renderSelectedFiles() {
    if (!filesListEl) return;
    filesListEl.innerHTML = selectedFiles.map((file, idx) => {
      const ext = file.name.includes('.') ? file.name.split('.').pop() : '';
      const icon = iconForMime(file.type, ext);
      return `
      <div class="file-row" data-idx="${idx}">
        <div class="file-icon"><i class="bi ${icon}"></i></div>
        <div class="flex-grow-1 overflow-hidden">
          <div class="file-name text-truncate">${escapeHtml(file.name)}</div>
          <div class="file-meta">${formatBytes(file.size)}</div>
        </div>
        <button type="button" class="btn btn-sm btn-upfa-ghost remove-selected-btn" data-idx="${idx}"><i class="bi bi-x-lg"></i></button>
      </div>`;
    }).join('');

    $$('.remove-selected-btn', filesListEl).forEach(btn => {
      btn.addEventListener('click', () => {
        const idx = parseInt(btn.dataset.idx, 10);
        selectedFiles.splice(idx, 1);
        renderSelectedFiles();
      });
    });
  }

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  function addFiles(fileList) {
    setError('');
    const incoming = Array.from(fileList);
    for (const file of incoming) {
      if (selectedFiles.length >= MAX_FILES) {
        setError(`حداکثر ${MAX_FILES} فایل می‌توانی همزمان انتخاب کنی.`);
        break;
      }
      if (file.size > MAX_SIZE) {
        setError(`فایل «${file.name}» بیشتر از ۱۰۰ مگابایت است و نادیده گرفته شد.`);
        continue;
      }
      if (file.size <= 0) continue;
      selectedFiles.push(file);
    }
    renderSelectedFiles();
    resultBox.classList.add('d-none');
  }

  if (dropzone) {
    dropzone.addEventListener('click', (e) => {
      if (e.target.closest('#selectedFilesList')) return;
      fileInput.click();
    });
    ['dragenter', 'dragover'].forEach(evt => {
      dropzone.addEventListener(evt, (e) => {
        e.preventDefault(); e.stopPropagation();
        dropzone.classList.add('dragover');
      });
    });
    ['dragleave', 'drop'].forEach(evt => {
      dropzone.addEventListener(evt, (e) => {
        e.preventDefault(); e.stopPropagation();
        dropzone.classList.remove('dragover');
      });
    });
    dropzone.addEventListener('drop', (e) => {
      if (e.dataTransfer.files?.length) addFiles(e.dataTransfer.files);
    });
  }

  fileInput?.addEventListener('change', () => {
    if (fileInput.files?.length) addFiles(fileInput.files);
    fileInput.value = '';
  });

  document.addEventListener('paste', (e) => {
    if (!e.clipboardData || !e.clipboardData.files || e.clipboardData.files.length === 0) return;
    const active = document.activeElement;
    const isTypingField = active && (active.tagName === 'TEXTAREA' || (active.tagName === 'INPUT' && active.type !== 'file'));
    if (isTypingField && active.id !== 'captchaAnswer') return;
    addFiles(e.clipboardData.files);
    showToast('فایل از کلیپ‌بورد اضافه شد.', 'success');
  });

  togglePassBtn?.addEventListener('click', () => {
    const isPass = passwordInput.type === 'password';
    passwordInput.type = isPass ? 'text' : 'password';
    togglePassBtn.innerHTML = `<i class="bi ${isPass ? 'bi-eye-slash' : 'bi-eye'}"></i>`;
  });

  function uploadOne(file, extraFields, onProgress) {
    return new Promise((resolve, reject) => {
      const fd = new FormData();
      fd.append('file', file);
      Object.entries(extraFields).forEach(([k, v]) => { if (v !== null && v !== undefined) fd.append(k, v); });

      const xhr = new XMLHttpRequest();
      xhr.open('POST', '/api/upload.php', true);

      xhr.upload.addEventListener('progress', (e) => {
        if (e.lengthComputable) onProgress(e.loaded, e.total);
      });

      xhr.addEventListener('load', () => {
        let data;
        try { data = JSON.parse(xhr.responseText); } catch (err) { data = null; }
        if (xhr.status >= 200 && xhr.status < 300 && data && data.ok) {
          resolve(data);
        } else {
          reject((data && data.error) ? data.error : 'خطایی در آپلود رخ داد.');
        }
      });
      xhr.addEventListener('error', () => reject('ارتباط با سرور برقرار نشد.'));
      xhr.send(fd);
    });
  }

  form?.addEventListener('submit', async (e) => {
    e.preventDefault();
    setError('');

    if (selectedFiles.length === 0) {
      setError('لطفا حداقل یک فایل انتخاب کن.');
      return;
    }
    if (captchaEnabled && (!captchaAnswerEl.value || !currentCaptchaId)) {
      setError('لطفا پاسخ تایید امنیتی را وارد کن.');
      return;
    }

    const csrfVal = form.querySelector('[name=csrf]').value;
    const expiry = form.querySelector('input[name=expiry]:checked')?.value || '7';
    const password = passwordInput.value || '';
    const maxDownloads = maxDownloadsSelect ? maxDownloadsSelect.value : '';

    uploadBtn.disabled = true;
    uploadBtn.innerHTML = '<span class="spinner-border spinner-border-sm ms-2"></span> در حال آپلود...';
    progressWrap.classList.remove('d-none');
    progressBar.style.width = '0%';

    const results = [];
    let groupId = null;
    const totalBytes = selectedFiles.reduce((s, f) => s + f.size, 0);
    let bytesDoneBeforeCurrent = 0;
    const startTime = Date.now();

    try {
      for (let i = 0; i < selectedFiles.length; i++) {
        const file = selectedFiles[i];
        const extra = {
          csrf: csrfVal,
          expiry,
          password,
          max_downloads: maxDownloads,
        };
        if (selectedFiles.length > 1) {
          if (groupId) {
            extra.group_id = groupId;
          } else {
            extra.start_group = '1';
          }
        }
        if (captchaEnabled && i === 0) {
          extra.captcha_id = currentCaptchaId;
          extra.captcha_answer = captchaAnswerEl.value;
        }

        const data = await uploadOne(file, extra, (loaded, total) => {
          const doneNow = bytesDoneBeforeCurrent + loaded;
          const pct = totalBytes > 0 ? Math.round((doneNow / totalBytes) * 100) : 0;
          progressBar.style.width = pct + '%';
          const elapsed = (Date.now() - startTime) / 1000;
          const speed = elapsed > 0 ? doneNow / elapsed : 0;
          const remaining = speed > 0 ? (totalBytes - doneNow) / speed : 0;
          progressLabel.textContent = `فایل ${i + 1} از ${selectedFiles.length} — ${pct}% — ${formatSpeed(speed)} — ${formatEta(remaining)} باقی‌مانده`;
        });

        bytesDoneBeforeCurrent += file.size;
        if (data.group_id) groupId = data.group_id;
        results.push(data);

        addMyUpload({
          id: data.id,
          token: data.delete_token,
          name: data.name,
          size: data.size,
          created_at: new Date().toISOString(),
          expires_at: data.expires_at,
          has_password: data.has_password,
          max_downloads: data.max_downloads,
          share_url: data.share_url,
          manage_url: data.manage_url,
        });
      }

      progressBar.style.width = '100%';
      progressLabel.textContent = 'آپلود کامل شد!';

      if (results.length === 1) {
        resultTitle.textContent = 'آپلود با موفقیت انجام شد!';
        resultSingleLinks.classList.remove('d-none');
        resultGroupLinks.classList.add('d-none');
        resultLink.value = results[0].share_url;
        viewLinkBtn.href = results[0].share_url;
      } else {
        resultTitle.textContent = `${results.length} فایل با موفقیت آپلود شد!`;
        resultSingleLinks.classList.add('d-none');
        resultGroupLinks.classList.remove('d-none');
        groupCountEl.textContent = results.length;
        resultGroupLink.value = results[0].group_url;
        viewGroupResultBtn.href = results[0].group_url;
      }
      resultBox.classList.remove('d-none');
      showToast(results.length === 1 ? 'فایل با موفقیت آپلود شد.' : `${results.length} فایل با موفقیت آپلود شد.`, 'success');

      selectedFiles = [];
      renderSelectedFiles();
      passwordInput.value = '';
      if (captchaEnabled) loadCaptcha();
      setTimeout(() => { progressWrap.classList.add('d-none'); progressLabel.textContent = ''; }, 1500);

      renderMyUploads();
    } catch (errMsg) {
      setError(typeof errMsg === 'string' ? errMsg : 'خطایی در آپلود رخ داد. دوباره تلاش کن.');
      showToast(typeof errMsg === 'string' ? errMsg : 'خطا در آپلود.', 'danger');
      progressWrap.classList.add('d-none');
      if (captchaEnabled) loadCaptcha();
    } finally {
      uploadBtn.disabled = false;
      uploadBtn.innerHTML = '<i class="bi bi-upload ms-1"></i> آپلود فایل';
    }
  });

  const viewGroupResultBtn = $('#viewGroupResultBtn');

  copyLinkBtn?.addEventListener('click', () => copyToClipboard(resultLink.value));
  $('#copyGroupResultBtn')?.addEventListener('click', () => copyToClipboard(resultGroupLink.value));

  function copyToClipboard(text) {
    navigator.clipboard?.writeText(text).then(() => {
      showToast('لینک کپی شد.', 'success');
    }).catch(() => showToast('کپی خودکار پشتیبانی نمی‌شود.', 'danger'));
  }

  const listEl = $('#myUploadsList');
  const emptyState = $('#emptyState');
  const refreshBtn = $('#refreshListBtn');

  function fileRowHtml(u, serverInfo) {
    const expired = serverInfo ? serverInfo.expired : false;
    const blocked = serverInfo ? serverInfo.blocked : false;
    const icon = serverInfo ? serverInfo.icon : iconForMime('', u.name?.split('.').pop());
    const sizeLabel = serverInfo ? serverInfo.size_label : formatBytes(u.size || 0);
    const timeRemaining = serverInfo ? serverInfo.time_remaining : '';
    const downloads = serverInfo ? serverInfo.downloads : 0;
    const maxDownloads = serverInfo ? serverInfo.max_downloads : (u.max_downloads || null);
    const hasPassword = serverInfo ? serverInfo.has_password : u.has_password;

    if (expired || blocked || (serverInfo === null)) {
      const reasonText = blocked ? 'این فایل توسط مدیریت مسدود شده است' : 'این فایل منقضی شده و از سرور حذف شده است';
      return `
      <div class="file-row opacity-50" data-id="${u.id}">
        <div class="file-icon"><i class="bi bi-file-earmark-x"></i></div>
        <div class="flex-grow-1 overflow-hidden">
          <div class="file-name text-truncate text-decoration-line-through">${escapeHtml(u.name || 'فایل')}</div>
          <div class="file-meta">${reasonText}</div>
        </div>
        <div class="file-actions">
          <button class="btn btn-sm btn-upfa-ghost forget-btn" data-id="${u.id}" title="حذف از لیست"><i class="bi bi-x-lg"></i></button>
        </div>
      </div>`;
    }

    return `
      <div class="file-row" data-id="${u.id}">
        <div class="file-icon"><i class="bi ${icon}"></i></div>
        <div class="flex-grow-1 overflow-hidden">
          <div class="file-name text-truncate">${escapeHtml(u.name || 'فایل')}</div>
          <div class="file-meta d-flex flex-wrap gap-2 align-items-center mt-1">
            <span>${sizeLabel}</span>
            <span>·</span>
            <span class="badge-expiry"><i class="bi bi-clock ms-1"></i>${timeRemaining}</span>
            ${hasPassword ? '<span class="badge-locked"><i class="bi bi-lock-fill ms-1"></i>رمزدار</span>' : ''}
            ${maxDownloads ? `<span class="badge-locked"><i class="bi bi-fire ms-1"></i>${downloads}/${maxDownloads}</span>` : `<span>·</span><span>${downloads} دانلود</span>`}
          </div>
        </div>
        <div class="file-actions">
          <a href="${u.share_url}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-upfa-ghost" title="مشاهده"><i class="bi bi-box-arrow-up-left"></i></a>
          <button class="btn btn-sm btn-upfa-ghost copy-btn" data-url="${u.share_url}" title="کپی لینک"><i class="bi bi-clipboard"></i></button>
          <button class="btn btn-sm btn-upfa-ghost manage-btn" data-url="${u.manage_url || ''}" title="کپی لینک مدیریت"><i class="bi bi-key-fill"></i></button>
          <button class="btn btn-sm btn-upfa-danger delete-btn" data-id="${u.id}" data-token="${u.token}" title="حذف فایل"><i class="bi bi-trash3"></i></button>
        </div>
      </div>`;
  }

  async function renderMyUploads() {
    if (!listEl) return;
    const uploads = getMyUploads();

    if (uploads.length === 0) {
      listEl.innerHTML = '';
      emptyState?.classList.remove('d-none');
      return;
    }
    emptyState?.classList.add('d-none');

    listEl.innerHTML = uploads.map(u => fileRowHtml(u, null)).join('');

    try {
      const res = await fetch('/api/status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ ids: uploads.map(u => u.id) }),
      });
      const data = await res.json();
      if (data.ok) {
        listEl.innerHTML = uploads.map(u => {
          const info = data.items[u.id];
          if (!info) return fileRowHtml(u, { expired: true });
          return fileRowHtml(u, info);
        }).join('');
      }
    } catch (e) {
    }
    bindRowEvents();
  }

  function bindRowEvents() {
    $$('.copy-btn', listEl).forEach(btn => {
      btn.onclick = () => copyToClipboard(btn.dataset.url);
    });
    $$('.manage-btn', listEl).forEach(btn => {
      btn.onclick = () => {
        if (!btn.dataset.url) { showToast('لینک مدیریت موجود نیست.', 'danger'); return; }
        copyToClipboard(btn.dataset.url);
        showToast('لینک مدیریت کپی شد — این لینک را با کسی به اشتراک نگذار.', 'warning');
      };
    });
    $$('.forget-btn', listEl).forEach(btn => {
      btn.onclick = () => {
        removeMyUpload(btn.dataset.id);
        renderMyUploads();
      };
    });
    $$('.delete-btn', listEl).forEach(btn => {
      btn.onclick = async () => {
        if (!confirm('آیا از حذف این فایل مطمئن هستی؟ این عمل غیرقابل بازگشت است.')) return;
        btn.disabled = true;
        try {
          const fd = new FormData();
          fd.append('id', btn.dataset.id);
          fd.append('token', btn.dataset.token);
          fd.append('csrf', document.querySelector('[name=csrf]')?.value || '');
          const res = await fetch('/api/delete.php', { method: 'POST', body: fd });
          const data = await res.json();
          if (data.ok) {
            removeMyUpload(btn.dataset.id);
            renderMyUploads();
            showToast('فایل با موفقیت حذف شد.', 'success');
          } else {
            showToast(data.error || 'خطا در حذف فایل.', 'danger');
            btn.disabled = false;
          }
        } catch (e) {
          showToast('ارتباط با سرور برقرار نشد.', 'danger');
          btn.disabled = false;
        }
      };
    });
  }

  refreshBtn?.addEventListener('click', renderMyUploads);

  renderMyUploads();
})();
