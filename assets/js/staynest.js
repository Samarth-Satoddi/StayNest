/**
 * StayNest — Core Interactive UI, AJAX, Theme, Toasts, Confirm Dialogs & Validation
 */
(function () {
  'use strict';

  const BASE = window.STAYNEST_BASE || '';
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

  // ---------- Light / Dark Theme Toggle ----------
  function applyTheme(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('sn_theme', theme);
    document.querySelectorAll('[data-theme-toggle] i').forEach(icon => {
      icon.className = theme === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    const savedTheme = localStorage.getItem('sn_theme') || 'light';
    applyTheme(savedTheme);

    document.querySelectorAll('[data-theme-toggle]').forEach(btn => {
      btn.addEventListener('click', () => {
        const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        applyTheme(next);
      });
    });

    // ---------- Collapsible Sidebar (Desktop & Mobile) ----------
    if (window.innerWidth >= 992 && localStorage.getItem('sn_sidebar_collapsed') === '1') {
      document.body.classList.add('sidebar-collapsed');
    }

    document.querySelectorAll('[data-sidebar-toggle]').forEach(btn => {
      btn.addEventListener('click', () => {
        if (window.innerWidth < 992) {
          document.body.classList.toggle('sidebar-mobile-open');
        } else {
          document.body.classList.toggle('sidebar-collapsed');
          localStorage.setItem('sn_sidebar_collapsed', document.body.classList.contains('sidebar-collapsed') ? '1' : '0');
        }
      });
    });

    document.querySelectorAll('.sn-sidebar-backdrop').forEach(el => {
      el.addEventListener('click', () => document.body.classList.remove('sidebar-mobile-open'));
    });

    // ---------- Show / Hide Password Toggle ----------
    document.querySelectorAll('[data-toggle-password]').forEach(btn => {
      btn.addEventListener('click', () => {
        const targetSel = btn.getAttribute('data-toggle-password');
        const input = document.querySelector(targetSel);
        if (!input) return;
        const isPw = input.type === 'password';
        input.type = isPw ? 'text' : 'password';
        const icon = btn.querySelector('i');
        if (icon) icon.className = isPw ? 'bi bi-eye-slash' : 'bi bi-eye';
      });
    });

    // ---------- Password Strength Indicator ----------
    document.querySelectorAll('[data-password-strength]').forEach(input => {
      const meterId = input.getAttribute('data-password-strength');
      const bar = document.querySelector(meterId + ' .sn-pw-bar');
      const label = document.querySelector(meterId + ' .sn-pw-label');
      if (!bar || !label) return;

      input.addEventListener('input', () => {
        const val = input.value;
        let score = 0;
        if (val.length >= 8) score++;
        if (/[A-Z]/.test(val)) score++;
        if (/[a-z]/.test(val)) score++;
        if (/[0-9]/.test(val)) score++;
        if (/[^A-Za-z0-9]/.test(val)) score++;

        const levels = [
          { w: '0%', c: '#E2E8F0', t: '' },
          { w: '25%', c: '#DC2626', t: 'Weak' },
          { w: '50%', c: '#F59E0B', t: 'Fair' },
          { w: '75%', c: '#10B981', t: 'Good' },
          { w: '100%', c: '#065F46', t: 'Strong' },
        ];
        const idx = Math.min(4, Math.max(val.length ? 1 : 0, score - (score >= 4 ? 1 : 0)));
        bar.style.width = levels[idx].w;
        bar.style.backgroundColor = levels[idx].c;
        label.textContent = levels[idx].t;
        label.style.color = levels[idx].c;
      });
    });

    // ---------- Form Loading States ----------
    document.querySelectorAll('form[data-loading]').forEach(form => {
      form.addEventListener('submit', () => {
        if (!form.checkValidity()) return;
        const btn = form.querySelector('button[type="submit"]');
        if (btn && !btn.dataset.submitted) {
          btn.dataset.submitted = '1';
          const orig = btn.innerHTML;
          btn.dataset.origHtml = orig;
          btn.disabled = true;
          btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Processing...';
        }
      });
    });

    // ---------- Confirmation Dialogs ----------
    let pendingForm = null;
    const confirmModalEl = document.getElementById('snConfirmModal');
    const confirmBtn = document.getElementById('snConfirmBtn');
    const confirmMsgEl = document.getElementById('snConfirmMessage');
    const confirmTitleEl = document.getElementById('snConfirmTitle');

    document.addEventListener('click', (e) => {
      const trigger = e.target.closest('[data-confirm]');
      if (!trigger) return;
      const msg = trigger.getAttribute('data-confirm') || 'Are you sure you want to proceed?';
      const title = trigger.getAttribute('data-confirm-title') || 'Please Confirm';
      const form = trigger.closest('form');
      if (form && confirmModalEl && typeof bootstrap !== 'undefined') {
        e.preventDefault();
        pendingForm = form;
        if (confirmTitleEl) confirmTitleEl.textContent = title;
        if (confirmMsgEl) confirmMsgEl.textContent = msg;
        const modal = bootstrap.Modal.getOrCreateInstance(confirmModalEl);
        modal.show();
      } else if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });

    if (confirmBtn) {
      confirmBtn.addEventListener('click', () => {
        if (pendingForm) {
          const f = pendingForm;
          pendingForm = null;
          f.submit();
        }
      });
    }

    // ---------- Auto-Load AJAX Notifications ----------
    if (document.getElementById('snNotifBell')) {
      fetchNotifications();
      setInterval(fetchNotifications, 45000);
    }

    const markAllBtn = document.getElementById('snMarkAllRead');
    if (markAllBtn) {
      markAllBtn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        if (typeof jQuery !== 'undefined') {
          jQuery.ajax({
            url: BASE + '/ajax/notifications.php',
            method: 'POST',
            headers: { 'X-CSRF-Token': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
            data: { action: 'mark_all_read', csrf_token: CSRF },
            success: function () {
              fetchNotifications();
              window.snToast('All notifications marked as read.', 'success');
            }
          });
        }
      });
    }
  });

  // ---------- Toast Notification Helper ----------
  window.snToast = function (message, type) {
    type = type || 'info';
    let container = document.getElementById('snToastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'snToastContainer';
      container.className = 'sn-toast-container';
      document.body.appendChild(container);
    }
    const icons = {
      success: 'bi-check-circle-fill text-success',
      danger: 'bi-x-circle-fill text-danger',
      warning: 'bi-exclamation-triangle-fill text-warning',
      info: 'bi-info-circle-fill text-primary',
    };
    const toast = document.createElement('div');
    toast.className = 'sn-toast';
    toast.innerHTML = `<i class="bi ${icons[type] || icons.info} fs-5"></i><div class="small fw-semibold flex-grow-1">${escapeHtml(message)}</div><button type="button" class="btn-close btn-sm" aria-label="Close"></button>`;
    toast.querySelector('.btn-close').addEventListener('click', () => toast.remove());
    container.appendChild(toast);
    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transition = 'opacity 250ms ease';
      setTimeout(() => toast.remove(), 260);
    }, 4200);
  };

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  // ---------- Fetch Notifications via jQuery AJAX ----------
  function fetchNotifications() {
    if (typeof jQuery === 'undefined') return;
    jQuery.ajax({
      url: BASE + '/ajax/notifications.php?action=list',
      method: 'GET',
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      success: function (res) {
        if (!res || !res.success) return;
        const badge = document.getElementById('snNotifBadge');
        if (badge) {
          if (res.unread_count > 0) {
            badge.textContent = res.unread_count > 99 ? '99+' : res.unread_count;
            badge.classList.remove('d-none');
          } else {
            badge.classList.add('d-none');
          }
        }
        const listEl = document.getElementById('snNotifList');
        if (!listEl) return;
        if (!res.items || res.items.length === 0) {
          listEl.innerHTML = '<div class="p-4 text-center text-muted small"><i class="bi bi-bell-slash fs-4 d-block mb-1"></i>No notifications yet.</div>';
          return;
        }
        listEl.innerHTML = res.items.map(item => {
          const unreadCls = item.is_read == 0 ? 'unread' : '';
          const href = item.link ? (BASE + '/' + item.link.replace(/^\/+/, '')) : '#';
          return `<a href="${escapeHtml(href)}" class="sn-notif-item ${unreadCls}" data-notif-id="${item.notification_id}">
            <div class="d-flex justify-content-between align-items-start gap-2">
              <div class="fw-bold small">${escapeHtml(item.title)}</div>
              <span class="text-muted" style="font-size:0.7rem;white-space:nowrap;">${escapeHtml(item.time_ago || '')}</span>
            </div>
            <div class="text-muted mt-1" style="font-size:0.8rem;">${escapeHtml(item.message)}</div>
          </a>`;
        }).join('');

        listEl.querySelectorAll('[data-notif-id]').forEach(el => {
          el.addEventListener('click', () => {
            const id = el.getAttribute('data-notif-id');
            if (id) {
              jQuery.post(BASE + '/ajax/notifications.php', {
                action: 'mark_read',
                notification_id: id,
                csrf_token: CSRF
              });
            }
          });
        });
      }
    });
  }

  window.snRefreshNotifications = fetchNotifications;
})();
