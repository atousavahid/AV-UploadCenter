(() => {
  'use strict';
  const LS_KEY = 'upfa_uploads_v1';

  const $ = (sel) => document.querySelector(sel);

  function showToast(message, type = 'primary') {
    const container = $('#toastContainer');
    if (!container) return;
    const icons = { primary: 'bi-info-circle-fill', success: 'bi-check-circle-fill', danger: 'bi-x-circle-fill' };
    const el = document.createElement('div');
    el.className = 'toast align-items-center border-0';
    el.innerHTML = `<div class="d-flex"><div class="toast-body"><i class="bi ${icons[type] || icons.primary} ms-2"></i>${message}</div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
    container.appendChild(el);
    const toast = new bootstrap.Toast(el, { delay: 4000 });
    toast.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
  }

  function getMyUploads() {
    try { return JSON.parse(localStorage.getItem(LS_KEY)) || []; } catch (e) { return []; }
  }

  function removeMyUpload(id) {
    const list = getMyUploads().filter(u => u.id !== id);
    localStorage.setItem(LS_KEY, JSON.stringify(list));
  }

  const hero = $('#previewHero');
  if (!hero) return;
  const id = hero.dataset.id;
  const hasPass = hero.dataset.haspass === '1';
  const mime = hero.dataset.mime;
  const inline = hero.dataset.inline === '1';
  const ownerViaUrl = hero.dataset.owner === '1';
  const manageTokenFromUrl = hero.dataset.managetoken || '';

  const myUploads = getMyUploads();
  const mineLocal = myUploads.find(u => u.id === id);
  const ownerToken = ownerViaUrl ? manageTokenFromUrl : (mineLocal ? mineLocal.token : null);
  const isOwner = !!ownerToken;

  const ownerDeleteBtn = $('#ownerDeleteBtn');
  if (isOwner && ownerDeleteBtn) {
    ownerDeleteBtn.classList.remove('d-none');
    ownerDeleteBtn.addEventListener('click', async () => {
      if (!confirm('آیا از حذف این فایل مطمئن هستی؟ این عمل غیرقابل بازگشت است.')) return;
      ownerDeleteBtn.disabled = true;
      try {
        const fd = new FormData();
        fd.append('id', id);
        fd.append('token', ownerToken);
        fd.append('csrf', window.UPFA_CSRF || '');
        const res = await fetch('/api/delete.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.ok) {
          removeMyUpload(id);
          showToast('فایل حذف شد.', 'success');
          setTimeout(() => location.href = '/', 1200);
        } else {
          showToast(data.error || 'خطا در حذف فایل.', 'danger');
          ownerDeleteBtn.disabled = false;
        }
      } catch (e) {
        showToast('ارتباط با سرور برقرار نشد.', 'danger');
        ownerDeleteBtn.disabled = false;
      }
    });
  }

  const manageBox = $('#manageBox');
  if (isOwner && manageBox) {
    const manageUrl = `${location.origin}/preview.php?id=${encodeURIComponent(id)}&manage=${encodeURIComponent(ownerToken)}`;
    manageBox.innerHTML = `
      <div class="upfa-panel p-3">
        <div class="d-flex align-items-center gap-2 mb-2">
          <i class="bi bi-key-fill text-warning"></i>
          <strong class="text-white small">لینک مدیریت فایل</strong>
        </div>
        <p class="text-muted small mb-2">این لینک را جایی امن ذخیره کن. با آن می‌توانی حتی از مرورگر یا دستگاه دیگری فایل را حذف/مدیریت کنی. آن را با کسی به اشتراک نگذار.</p>
        <div class="input-group input-group-sm">
          <input type="text" class="form-control" value="${manageUrl}" readonly id="manageUrlField">
          <button class="btn btn-upfa-ghost" id="copyManageBtn" type="button"><i class="bi bi-clipboard"></i></button>
        </div>
      </div>`;
    $('#copyManageBtn')?.addEventListener('click', () => {
      navigator.clipboard?.writeText(manageUrl).then(() => showToast('لینک مدیریت کپی شد.', 'success'));
    });
  }

  const extendWrap = $('#extendDropdownWrap');
  if (isOwner && extendWrap) {
    extendWrap.classList.remove('d-none');
    document.querySelectorAll('.extend-option').forEach(btn => {
      btn.addEventListener('click', async () => {
        try {
          const fd = new FormData();
          fd.append('id', id);
          fd.append('token', ownerToken);
          fd.append('days', btn.dataset.days);
          fd.append('csrf', window.UPFA_CSRF || '');
          const res = await fetch('/api/extend.php', { method: 'POST', body: fd });
          const data = await res.json();
          if (data.ok) {
            const label = $('#timeRemainingLabel');
            if (label) label.innerHTML = `<i class="bi bi-clock ms-1 text-warning"></i>${data.time_remaining}`;
            showToast('زمان انقضای فایل تمدید شد.', 'success');
          } else {
            showToast(data.error || 'خطا در تمدید زمان.', 'danger');
          }
        } catch (e) {
          showToast('ارتباط با سرور برقرار نشد.', 'danger');
        }
      });
    });
  }

  $('#copyPreviewLinkBtn')?.addEventListener('click', () => {
    const clean = `${location.origin}/preview.php?id=${encodeURIComponent(id)}`;
    navigator.clipboard?.writeText(clean).then(() => showToast('لینک کپی شد.', 'success'));
  });

  $('#qrToggleBtn')?.addEventListener('click', () => {
    const box = $('#qrBox');
    const wrap = $('#qrCanvasWrap');
    if (!box || !wrap) return;
    box.classList.toggle('d-none');
    if (!box.classList.contains('d-none') && wrap.childElementCount === 0 && typeof qrcode === 'function') {
      const clean = `${location.origin}/preview.php?id=${encodeURIComponent(id)}`;
      const qr = qrcode(0, 'M');
      qr.addData(clean);
      qr.make();
      wrap.innerHTML = qr.createImgTag(5, 4);
    }
  });

  const reportForm = $('#reportForm');
  reportForm?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const reasonField = $('#reportReason');
    const errBox = $('#reportError');
    const okBox = $('#reportSuccess');
    const submitBtn = $('#reportSubmitBtn');
    errBox.classList.add('d-none');
    okBox.classList.add('d-none');
    submitBtn.disabled = true;
    try {
      const fd = new FormData();
      fd.append('id', id);
      fd.append('reason', reasonField.value);
      fd.append('csrf', window.UPFA_CSRF || '');
      const res = await fetch('/api/report.php', { method: 'POST', body: fd });
      const data = await res.json();
      if (data.ok) {
        okBox.textContent = data.message || 'گزارش ثبت شد.';
        okBox.classList.remove('d-none');
        reasonField.value = '';
        setTimeout(() => {
          const modalEl = document.getElementById('reportModal');
          bootstrap.Modal.getInstance(modalEl)?.hide();
        }, 1500);
      } else {
        errBox.textContent = data.error || 'خطا در ثبت گزارش.';
        errBox.classList.remove('d-none');
      }
    } catch (err) {
      errBox.textContent = 'ارتباط با سرور برقرار نشد.';
      errBox.classList.remove('d-none');
    } finally {
      submitBtn.disabled = false;
    }
  });

  const passForm = $('#passForm');
  if (passForm) {
    passForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const passField = $('#passField');
      const passError = $('#passError');
      const submitBtn = passForm.querySelector('button[type=submit]');
      passError.classList.add('d-none');
      submitBtn.disabled = true;

      try {
        const fd = new FormData();
        fd.append('id', id);
        fd.append('password', passField.value);
        fd.append('csrf', window.UPFA_CSRF || '');
        const res = await fetch('/api/verify_password.php', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.ok) {
          const downloadUrl = `/download.php?id=${encodeURIComponent(id)}&token=${encodeURIComponent(data.token)}`;
          renderUnlockedMedia(downloadUrl);
          const downloadBtn = $('#downloadBtn');
          downloadBtn.classList.remove('disabled');
          downloadBtn.removeAttribute('aria-disabled');
          downloadBtn.removeAttribute('tabindex');
          downloadBtn.removeAttribute('onclick');
          downloadBtn.href = downloadUrl + '&dl=1';
          downloadBtn.innerHTML = '<i class="bi bi-download ms-1"></i> دانلود فایل';
          showToast('رمز صحیح بود. فایل باز شد.', 'success');
        } else {
          passError.textContent = data.error || 'رمز عبور اشتباه است.';
          passError.classList.remove('d-none');
        }
      } catch (err) {
        passError.textContent = 'ارتباط با سرور برقرار نشد.';
        passError.classList.remove('d-none');
      } finally {
        submitBtn.disabled = false;
      }
    });
  }

  function renderUnlockedMedia(downloadUrl) {
    const lockedBlock = $('#lockedBlock');
    if (!lockedBlock) return;
    let html = '';
    if (inline && mime.startsWith('image/')) {
      html = `<img src="${downloadUrl}" alt="preview">`;
    } else if (inline && mime.startsWith('video/')) {
      html = `<video src="${downloadUrl}" controls preload="metadata"></video>`;
    } else if (inline && mime.startsWith('audio/')) {
      html = `<div class="p-5 w-100 text-center"><i class="bi bi-music-note-beamed" style="font-size:4rem;color:var(--d-blurple)"></i><audio src="${downloadUrl}" controls class="mt-3 w-100"></audio></div>`;
    } else if (inline && mime === 'application/pdf') {
      html = `<iframe src="${downloadUrl}" title="پیش‌نمایش PDF"></iframe>`;
    } else {
      html = `<div class="preview-icon-block"><i class="bi bi-file-earmark-check"></i><div class="mt-2">فایل با موفقیت باز شد. دکمه دانلود را بزن.</div></div>`;
    }
    lockedBlock.outerHTML = `<div class="preview-media" id="mediaBlock">${html}</div>`;
  }
})();
