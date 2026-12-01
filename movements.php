<?php

$pageTitle = 'Movimientos — ByteBank';
$headerTitle = 'Movimientos';
$headerSubtitle = 'Consulta toda la actividad de tu cuenta';
$userName = 'Cliente';
$userInitials = 'CL';

$periodBalance = 0.00;
$periodLabel = 'Actividad reciente';
$movements = [];

$formattedBalance = '$' . number_format($periodBalance, 2, '.', ',');
$filters = ['Todos', 'Depósitos', 'Transferencias'];

ob_start();
?>
<div class="container-xxl py-4 px-3 px-sm-4 px-lg-5" style="max-width:1040px;">
  <section class="bb-panel">
    <!-- Encabezado con balance del periodo y filtros -->
    <div class="p-4 p-sm-5 border-bottom d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-4">
      <div>
        <div class="small fw-bold text-secondary">Balance disponible</div>
        <div id="movements-balance" class="fw-bolder mt-1" style="font-size:clamp(1.75rem,3.5vw,2.25rem);letter-spacing:-0.04em;color:#183027;">
          <?= htmlspecialchars($formattedBalance, ENT_QUOTES, 'UTF-8') ?>
        </div>
      </div>

      <div id="movements-filter-group" class="d-inline-flex flex-wrap gap-1 p-1 rounded-3 align-self-start align-self-md-auto" style="background-color:#eef2ef;" role="group" aria-label="Filtrar movimientos">
        <?php foreach ($filters as $index => $filterItem): ?>
          <?php $isSelected = ($index === 0); ?>
          <button
            type="button"
            data-filter="<?= htmlspecialchars($filterItem, ENT_QUOTES, 'UTF-8') ?>"
            class="btn btn-sm rounded-3 px-3 py-2 fw-bolder border-0 <?= $isSelected ? 'bg-white text-dark shadow-sm' : 'text-secondary' ?>"
            style="font-size:0.75rem;"
          >
            <?= htmlspecialchars($filterItem, ENT_QUOTES, 'UTF-8') ?>
          </button>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Barra de periodo y filtro de fecha -->
    <div class="px-4 py-3 border-bottom d-flex align-items-center justify-content-between gap-2" style="background-color:#fafbfa;">
      <span class="text-uppercase fw-bolder text-secondary" style="font-size:0.6875rem;letter-spacing:0.14em;">
        <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?>
      </span>
      <button type="button" id="toggle-date-filter" class="btn btn-link p-0 text-decoration-none small fw-bold text-secondary d-inline-flex align-items-center gap-1" style="font-size:0.75rem;">
        <span>Filtrar por fecha</span>
        <i class="bi bi-chevron-down" style="font-size:0.7rem;"></i>
      </button>
    </div>

    <!-- Panel colapsable de fecha -->
    <div id="date-filter-box" class="px-4 py-3 border-bottom d-none" style="background-color:#f6f8f7;">
      <form id="movements-date-form" method="GET" action="#" class="row g-2 align-items-end">
        <div class="col-sm-5">
          <label for="fecha-desde" class="bb-label mb-1">Desde</label>
          <input type="date" id="fecha-desde" name="desde" class="form-control form-control-sm bb-input" style="min-height:38px;">
        </div>
        <div class="col-sm-5">
          <label for="fecha-hasta" class="bb-label mb-1">Hasta</label>
          <input type="date" id="fecha-hasta" name="hasta" class="form-control form-control-sm bb-input" style="min-height:38px;">
        </div>
        <div class="col-sm-2 d-grid">
          <button type="submit" class="btn btn-dark btn-sm fw-bold rounded-3" style="min-height:38px;">Aplicar</button>
        </div>
      </form>
    </div>

    <!-- Listado de movimientos -->
    <div id="movements-list-container">
      <?php require __DIR__ . '/includes/movement_list.php'; ?>
    </div>
  </section>
</div>

<script>
  (function () {
    const toggleBtn = document.getElementById('toggle-date-filter');
    const dateBox = document.getElementById('date-filter-box');
    const dateForm = document.getElementById('movements-date-form');
    const filterButtons = document.querySelectorAll('#movements-filter-group [data-filter]');
    const container = document.getElementById('movements-list-container');

    let allMovements = [];
    let activeFilter = 'Todos';

    toggleBtn?.addEventListener('click', () => {
      dateBox?.classList.toggle('d-none');
    });

    function escapeHtml(str) {
  return String(str ?? '').replace(/[&<>"']/g, function (m) {
    if (m === '&') return '&amp;';
    if (m === '<') return '&lt;';
    if (m === '>') return '&gt;';
    if (m === '"') return '&quot;';
    if (m === "'") return '&#039;';
    return m;
  });
}
    function formatMoney(num) {
      const n = Number(num) || 0;
      const sign = n > 0 ? '+' : (n < 0 ? '-' : '');
      return sign + '$' + Math.abs(n).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    }

    function formatBalance(num) {
      const n = Number(num) || 0;
      return '$' + n.toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    }

    function getInitials(username) {
      const clean = String(username || 'BB').trim();
      const parts = clean.split(/[\s._-]+/).filter(Boolean);
      return parts.length >= 2
        ? (parts[0][0] + parts[1][0]).toUpperCase()
        : clean.slice(0, 2).toUpperCase();
    }

    function applyUserUI(u) {
      const username = u.username || 'Cliente';
      const initials = getInitials(username);

      document.querySelectorAll('header .rounded-circle.fw-bolder').forEach(function (badge) {
        if (!badge.querySelector('i')) badge.textContent = initials;
      });
      const headerUserNameEl = document.querySelector('header .d-none.d-sm-block.lh-sm .fw-bold');
      if (headerUserNameEl) headerUserNameEl.textContent = username;

      const balEl = document.getElementById('movements-balance');
      if (balEl) balEl.textContent = formatBalance(u.balance);
    }

    function filterMovements(list) {
      const desdeVal = document.getElementById('fecha-desde')?.value || '';
      const hastaVal = document.getElementById('fecha-hasta')?.value || '';

      return list.filter(function (m) {
        const tipo = String(m.tipo_movimiento || '').toUpperCase();

        if (activeFilter === 'Depósitos' && tipo !== 'DEPOSITO') {
          return false;
        }
        if (activeFilter === 'Transferencias' && tipo !== 'ENVIADA' && tipo !== 'RECIBIDA') {
          return false;
        }

        if (desdeVal || hastaVal) {
          const rawDate = String(m.fecha || '').slice(0, 10);
          if (/^\d{4}-\d{2}-\d{2}$/.test(rawDate)) {
            if (desdeVal && rawDate < desdeVal) return false;
            if (hastaVal && rawDate > hastaVal) return false;
          }
        }

        return true;
      });
    }

    function renderMovements() {
      if (!container) return;
      const items = filterMovements(allMovements);

      if (items.length === 0) {
        container.innerHTML = '<div class="p-4 text-center text-secondary small">No hay movimientos registrados para mostrar.</div>';
        return;
      }

      const html = items.map(function (m) {
        const tipo = String(m.tipo_movimiento || '').toUpperCase();
        const isOut = tipo === 'ENVIADA';
        const rawAmt = Number(m.cantidad) || 0;
        const signedAmt = isOut ? -Math.abs(rawAmt) : Math.abs(rawAmt);
        const isPositive = !isOut && signedAmt >= 0;

        let title = 'Movimiento';
        let detail = '';
        if (tipo === 'ENVIADA') {
          title = 'Transferencia enviada';
          detail = ('A ' + (m.destinatario_usuario || '')).trim();
        } else if (tipo === 'RECIBIDA') {
          title = 'Transferencia recibida';
          detail = ('De ' + (m.origen_usuario || '')).trim();
        } else if (tipo === 'DEPOSITO') {
          title = 'Depósito a cuenta';
          detail = m.origen_usuario || 'Ventanilla / Código';
        }

        const iconClass = isPositive ? 'bi-box-arrow-in-down bb-icon-in' : 'bi-arrow-left-right bb-icon-out';
        const iconName = isPositive ? 'bi-box-arrow-in-down' : 'bi-arrow-left-right';
        const amountColor = isPositive ? 'text-success' : 'text-dark';
        const datePart = m.fecha ? (' · ' + m.fecha) : '';

        return (
          '<div class="list-group-item px-0 py-3 d-flex align-items-center gap-3 border-light">' +
            '<span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0 ' + iconClass + '" style="width:40px;height:40px;">' +
              '<i class="bi ' + iconName + '"></i>' +
            '</span>' +
            '<div class="flex-grow-1 min-w-0">' +
              '<div class="fw-bold small text-truncate" style="color:#2c3e37;">' + escapeHtml(title) + '</div>' +
              '<div class="text-secondary text-truncate" style="font-size:0.6875rem;">' +
                escapeHtml(detail) + escapeHtml(datePart) +
              '</div>' +
            '</div>' +
            '<div class="fw-bolder small text-nowrap ' + amountColor + '">' + escapeHtml(formatMoney(signedAmt)) + '</div>' +
          '</div>'
        );
      }).join('');

      container.innerHTML = '<div class="list-group list-group-flush px-3 px-sm-4">' + html + '</div>';
    }

    filterButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        activeFilter = btn.getAttribute('data-filter') || 'Todos';
        filterButtons.forEach(function (b) {
          const selected = b === btn;
          b.classList.toggle('bg-white', selected);
          b.classList.toggle('text-dark', selected);
          b.classList.toggle('shadow-sm', selected);
          b.classList.toggle('text-secondary', !selected);
        });
        renderMovements();
      });
    });

    dateForm?.addEventListener('submit', function (e) {
      e.preventDefault();
      renderMovements();
    });

    document.addEventListener('DOMContentLoaded', async function () {
      const sessionRes = await bbApi('session_info');
      if (!sessionRes || !sessionRes.status || !sessionRes.user) {
        window.location.href = 'login.php';
        return;
      }
      if (sessionRes.user.role === 'admin') {
        window.location.href = 'admin.php';
        return;
      }
      applyUserUI(sessionRes.user);

      const movRes = await bbApi('movements');
      if (movRes && movRes.status) {
        allMovements = Array.isArray(movRes.movements) ? movRes.movements : [];
        renderMovements();
      }
    });
  })();
</script>
<?php
$appContent = ob_get_clean();
$currentScreen = 'movements';
$isAdmin = false;

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/app_shell.php';
require __DIR__ . '/includes/scripts.php';
?>