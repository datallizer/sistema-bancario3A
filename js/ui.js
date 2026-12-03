/**
 * Utilidades compartidas de UI, validación, componentes Bootstrap y shell de sesión por rol.
 */
const UI = (() => {
  const MONTHS_SHORT = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

  function escapeHtml(value) {
    if (value === null || value === undefined) return '';
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatMoney(amount, includeCurrency = true) {
    const num = Number(amount) || 0;
    const formatted = new Intl.NumberFormat('es-MX', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    }).format(Math.abs(num));
    const sign = num < 0 ? '-' : '';
    return includeCurrency ? `${sign}$${formatted} MXN` : `${sign}$${formatted}`;
  }

  function formatDate(dateString) {
    if (!dateString) return '—';
    const normalized = String(dateString).replace(' ', 'T');
    const date = new Date(normalized);
    if (Number.isNaN(date.getTime())) {
      return escapeHtml(dateString);
    }
    const day = String(date.getDate()).padStart(2, '0');
    const month = MONTHS_SHORT[date.getMonth()] || '';
    const year = date.getFullYear();
    const hours = String(date.getHours()).padStart(2, '0');
    const mins = String(date.getMinutes()).padStart(2, '0');
    return `${day} ${month} ${year}, ${hours}:${mins}`;
  }

  function formatTodayLabel() {
    const now = new Date();
    const label = new Intl.DateTimeFormat('es-MX', {
      weekday: 'long',
      day: 'numeric',
      month: 'long',
    }).format(now);
    return label.charAt(0).toUpperCase() + label.slice(1);
  }

  function getInitials(name) {
    const clean = String(name || '').trim();
    if (!clean) return 'BB';
    const parts = clean.split(/[\s._-]+/).filter(Boolean);
    if (parts.length >= 2) {
      return (parts[0][0] + parts[1][0]).toUpperCase();
    }
    return clean.slice(0, 2).toUpperCase();
  }

  function formatAccountNumber(accountNumber, masked = false) {
    const clean = String(accountNumber || '').trim();
    if (!clean) return '—';
    if (masked && clean.length >= 4) {
      return `•••• ${clean.slice(-4)}`;
    }
    return clean.replace(/(.{4})/g, '$1 ').trim();
  }

  function getToneClass(seedText) {
    const tones = ['tone-navy', 'tone-green', 'tone-amber', 'tone-slate'];
    let hash = 0;
    const str = String(seedText || '');
    for (let i = 0; i < str.length; i += 1) {
      hash = (hash * 31 + str.charCodeAt(i)) % tones.length;
    }
    return tones[Math.abs(hash) % tones.length];
  }

  function resolveEl(target) {
    return typeof target === 'string' ? document.getElementById(target) : target;
  }

  function showAlert(target, message, type = 'danger') {
    const container = resolveEl(target);
    if (!container) return;
    const allowed = ['success', 'danger', 'warning', 'info'];
    const safeType = allowed.includes(type) ? type : 'info';
    container.innerHTML = `
      <div class="alert alert-${safeType} alert-dismissible fade show d-flex align-items-center gap-2 mb-3" role="alert">
        <div class="flex-grow-1">${escapeHtml(message)}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar aviso"></button>
      </div>
    `;
    const closeBtn = container.querySelector('.btn-close');
    if (closeBtn && typeof window.bootstrap === 'undefined') {
      closeBtn.addEventListener('click', () => {
        container.innerHTML = '';
      });
    }
  }

  function clearAlert(target) {
    const container = resolveEl(target);
    if (container) container.innerHTML = '';
  }

  function ensureToastContainer() {
    let container = document.getElementById('toastContainer');
    if (!container) {
      container = document.createElement('div');
      container.id = 'toastContainer';
      container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
      container.style.zIndex = '1090';
      document.body.appendChild(container);
    }
    return container;
  }

  function showToast(message, type = 'success', title = '') {
    const container = ensureToastContainer();
    const bgMap = {
      success: 'text-bg-success',
      danger: 'text-bg-danger',
      warning: 'text-bg-warning',
      info: 'text-bg-primary',
    };
    const cls = bgMap[type] || 'text-bg-dark';
    const toastEl = document.createElement('div');
    toastEl.className = `toast align-items-center border-0 ${cls}`;
    toastEl.setAttribute('role', 'status');
    toastEl.setAttribute('aria-live', 'polite');
    toastEl.setAttribute('aria-atomic', 'true');

    const bodyHtml = title
      ? `<strong class="d-block mb-1">${escapeHtml(title)}</strong><span>${escapeHtml(message)}</span>`
      : `<span>${escapeHtml(message)}</span>`;

    toastEl.innerHTML = `
      <div class="d-flex">
        <div class="toast-body">${bodyHtml}</div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Cerrar notificación"></button>
      </div>
    `;
    container.appendChild(toastEl);

    if (typeof window.bootstrap !== 'undefined' && window.bootstrap.Toast) {
      const instance = new window.bootstrap.Toast(toastEl, { delay: 6500 });
      toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
      instance.show();
    } else {
      toastEl.classList.add('show');
      const closeBtn = toastEl.querySelector('.btn-close');
      if (closeBtn) closeBtn.addEventListener('click', () => toastEl.remove());
      setTimeout(() => toastEl.remove(), 6500);
    }
  }

  function setButtonLoading(buttonEl, isLoading, loadingText = 'Procesando...') {
    const btn = resolveEl(buttonEl);
    if (!btn) return;
    if (isLoading) {
      if (!btn.dataset.originalHtml) {
        btn.dataset.originalHtml = btn.innerHTML;
      }
      btn.disabled = true;
      btn.setAttribute('aria-busy', 'true');
      btn.innerHTML = `
        <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
        <span>${escapeHtml(loadingText)}</span>
      `;
    } else {
      btn.disabled = false;
      btn.removeAttribute('aria-busy');
      if (btn.dataset.originalHtml) {
        btn.innerHTML = btn.dataset.originalHtml;
      }
    }
  }

  function setFieldError(inputEl, message = '') {
    const el = resolveEl(inputEl);
    if (!el) return false;
    const container = el.closest('.input-group, .mb-3, .mb-4, .col-12, .col-md-6, .form-group') || el.parentElement;
    const feedback = container ? container.querySelector('.invalid-feedback') : null;

    if (message) {
      el.classList.add('is-invalid');
      el.classList.remove('is-valid');
      if (feedback) feedback.textContent = message;
      return false;
    }
    el.classList.remove('is-invalid');
    return true;
  }

  function clearFormValidation(formEl) {
    const form = resolveEl(formEl);
    if (!form) return;
    form.querySelectorAll('.is-invalid, .is-valid').forEach((el) => {
      el.classList.remove('is-invalid', 'is-valid');
    });
  }

  function openModal(modalTarget) {
    const el = resolveEl(modalTarget);
    if (!el) return;
    if (typeof window.bootstrap !== 'undefined' && window.bootstrap.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(el).show();
    } else {
      el.classList.add('show');
      el.style.display = 'block';
      el.removeAttribute('aria-hidden');
    }
  }

  function closeModal(modalTarget) {
    const el = resolveEl(modalTarget);
    if (!el) return;
    if (typeof window.bootstrap !== 'undefined' && window.bootstrap.Modal) {
      const instance = window.bootstrap.Modal.getInstance(el);
      if (instance) instance.hide();
    } else {
      el.classList.remove('show');
      el.style.display = 'none';
      el.setAttribute('aria-hidden', 'true');
    }
  }

  /**
   * Filtra un arreglo de movimientos por tipo (ALL, DEPOSITO, ENVIADA, RECIBIDA) y texto de búsqueda.
   */
  function filterMovements(movements, typeFilter = 'ALL', query = '') {
    const cleanQuery = String(query || '').trim().toLowerCase();
    const labelMap = {
      DEPOSITO: 'depósito deposito',
      RECIBIDA: 'transferencia recibida',
      ENVIADA: 'transferencia enviada',
    };
    return (movements || []).filter((mov) => {
      const tipo = String(mov.tipo_movimiento || '').toUpperCase();
      if (typeFilter !== 'ALL' && tipo !== typeFilter) {
        return false;
      }
      if (!cleanQuery) return true;
      const haystack = [
        tipo,
        labelMap[tipo] || '',
        mov.fecha,
        mov.destinatario_usuario,
        mov.destinatario_cuenta,
        mov.origen_usuario,
        mov.origen_cuenta,
        mov.cantidad,
      ]
        .join(' ')
        .toLowerCase();
      return haystack.includes(cleanQuery);
    });
  }

  /**
   * Enlaza un grupo de botones de filtro con estado visual activo.
   */
  function bindFilterPills(buttons, attrName, onChange) {
    buttons.forEach((btn) => {
      btn.addEventListener('click', () => {
        buttons.forEach((other) => other.classList.remove('active'));
        btn.classList.add('active');
        onChange(btn.getAttribute(attrName) || 'ALL');
      });
    });
  }

  /**
   * Renderiza movimientos en una tabla Bootstrap responsiva (compartido por movimientos.html y cliente-detalle.html).
   */
  function renderMovementsTable(movements, tbodyTarget, emptyTarget) {
    const tbody = resolveEl(tbodyTarget);
    const emptyBox = resolveEl(emptyTarget);
    if (!tbody) return;

    if (!movements || movements.length === 0) {
      tbody.innerHTML = '';
      if (emptyBox) emptyBox.classList.remove('d-none');
      return;
    }

    if (emptyBox) emptyBox.classList.add('d-none');

    tbody.innerHTML = movements
      .map((mov) => {
        const tipo = String(mov.tipo_movimiento || '').toUpperCase();
        const amountNum = Number(mov.cantidad || 0);
        let badgeHtml = '';
        let counterparty = '';
        let detailText = '';
        let amountClass = 'amount-positive';
        let amountPrefix = '+';

        if (tipo === 'DEPOSITO') {
          badgeHtml = '<span class="badge rounded-pill badge-mov-deposit">Depósito</span>';
          counterparty = `@${escapeHtml(mov.destinatario_usuario)}`;
          detailText = `Código: ${escapeHtml(mov.origen_cuenta)} · Cuenta ${escapeHtml(formatAccountNumber(mov.destinatario_cuenta, true))}`;
        } else if (tipo === 'RECIBIDA') {
          badgeHtml = '<span class="badge rounded-pill badge-mov-received">Transferencia recibida</span>';
          counterparty = `De @${escapeHtml(mov.origen_usuario)} → @${escapeHtml(mov.destinatario_usuario)}`;
          detailText = `Origen: ${escapeHtml(formatAccountNumber(mov.origen_cuenta, true))}`;
        } else {
          badgeHtml = '<span class="badge rounded-pill badge-mov-sent">Transferencia enviada</span>';
          counterparty = `@${escapeHtml(mov.destinatario_usuario)}`;
          detailText = `Cuenta destino: ${escapeHtml(formatAccountNumber(mov.destinatario_cuenta, true))}`;
          amountClass = 'amount-negative';
          amountPrefix = '−';
        }

        return `
          <tr>
            <td>${badgeHtml}</td>
            <td class="text-nowrap">${escapeHtml(formatDate(mov.fecha))}</td>
            <td>
              <div class="fw-semibold">${counterparty}</div>
              <small class="text-muted-bank">${detailText}</small>
            </td>
            <td class="text-end text-nowrap ${amountClass}">${amountPrefix} ${escapeHtml(formatMoney(amountNum))}</td>
          </tr>
        `;
      })
      .join('');
  }

  /**
   * Inicializa las vistas protegidas validando sesión por AJAX y configurando navegación por rol.
   */
  async function initProtectedShell({ allowedRoles = ['client', 'admin'], activePage = '' } = {}) {
    const dateEl = document.getElementById('topbarDate');
    if (dateEl) dateEl.textContent = formatTodayLabel();

    const sessionRes = await Api.getSession();
    if (!sessionRes.status || !sessionRes.user) {
      window.location.replace('index.html?reason=session_expired');
      return null;
    }

    const user = sessionRes.user;
    if (!allowedRoles.includes(user.role)) {
      const fallback = user.role === 'admin' ? 'clientes.html' : 'inicio.html';
      window.location.replace(fallback);
      return null;
    }

    const initials = getInitials(user.username);
    const roleLabel = user.role === 'admin' ? 'Administrador' : 'Cuenta personal';

    document.querySelectorAll('[data-user-name]').forEach((el) => {
      el.textContent = user.username;
    });
    document.querySelectorAll('[data-user-role]').forEach((el) => {
      el.textContent = roleLabel;
    });
    document.querySelectorAll('[data-user-initials]').forEach((el) => {
      el.textContent = initials;
    });

    // Mostrar enlaces según el rol del usuario autenticado
    document.querySelectorAll('[data-role-only]').forEach((el) => {
      const targetRole = el.getAttribute('data-role-only');
      if (targetRole === user.role) {
        el.classList.remove('d-none');
      } else {
        el.classList.add('d-none');
      }
    });

    // Marcar elemento activo en el menú lateral
    if (activePage) {
      document.querySelectorAll('.sidebar-nav-link').forEach((link) => {
        if (link.getAttribute('data-page') === activePage) {
          link.classList.add('active');
          link.setAttribute('aria-current', 'page');
        } else {
          link.classList.remove('active');
          link.removeAttribute('aria-current');
        }
      });
    }

    // Configurar enlace de perfil en barra lateral según rol
    const profileLink = document.getElementById('sidebarProfileLink');
    if (profileLink) {
      profileLink.setAttribute('href', user.role === 'admin' ? 'clientes.html' : 'inicio.html');
    }

    // Botón de cerrar sesión vía AJAX
    const logoutBtn = document.getElementById('btnLogout');
    if (logoutBtn) {
      logoutBtn.addEventListener('click', async () => {
        setButtonLoading(logoutBtn, true, 'Cerrando...');
        await Api.logout();
        window.location.replace('index.html?reason=logged_out');
      });
    }

    return user;
  }

  return {
    escapeHtml,
    formatMoney,
    formatDate,
    formatTodayLabel,
    getInitials,
    formatAccountNumber,
    getToneClass,
    showAlert,
    clearAlert,
    showToast,
    setButtonLoading,
    setFieldError,
    clearFormValidation,
    openModal,
    closeModal,
    filterMovements,
    bindFilterPills,
    renderMovementsTable,
    initProtectedShell,
  };
})();
