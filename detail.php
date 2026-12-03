<?php

$pageTitle = 'Detalle del cliente — ByteBank';
$headerTitle = 'Detalle del cliente';
$headerSubtitle = 'Información de cuenta y actividad';
$userName = 'Administrador';
$userInitials = 'AD';

$clientDetail = [
    'id' => 0,
    'name' => 'Cliente',
    'user' => 'usuario',
    'since' => '—',
    'initials' => 'CL',
    'bg' => '#e7e4fa',
    'status' => 'Cuenta activa',
    'accountNumber' => '•••• •••• ••••',
    'balance' => 0.00,
    'phoneMask' => '—',
];

$movements = [];

$formattedClientBalance = '$' . number_format((float) $clientDetail['balance'], 2, '.', ',');

ob_start();
?>
<div class="container-xxl py-4 px-3 px-sm-4 px-lg-5" style="max-width:1040px;">
  <a href="admin.php" class="d-inline-flex align-items-center gap-1 small fw-bolder text-secondary text-decoration-none mb-3">
    <i class="bi bi-chevron-left"></i>
    <span>Volver a clientes</span>
  </a>

  <div id="detail-alert" class="alert alert-danger py-2 px-3 small fw-semibold mb-3 rounded-3 d-none" role="alert"></div>

  <!-- Ficha principal del cliente -->
  <section class="bb-panel mb-4">
    <div style="height:96px;background-color:var(--bb-dark);"></div>
    <div class="px-4 pb-4 px-sm-5 pb-sm-5">
      <div class="d-flex flex-column flex-sm-row align-items-sm-end justify-content-between gap-3" style="margin-top:-40px;">
        <div class="d-flex align-items-end gap-3">
          <span
            id="detail-avatar"
            class="d-inline-flex align-items-center justify-content-center rounded-4 border border-4 border-white fw-black fs-4 flex-shrink-0"
            style="width:80px;height:80px;background-color:<?= htmlspecialchars($clientDetail['bg'], ENT_QUOTES, 'UTF-8') ?>;color:#3e4660;"
          >
            <?= htmlspecialchars($clientDetail['initials'], ENT_QUOTES, 'UTF-8') ?>
          </span>
          <div class="pb-1 min-w-0">
            <h2 id="detail-name" class="fw-black fs-4 mb-1 text-truncate" style="letter-spacing:-0.03em;color:#21362d;">
              <?= htmlspecialchars($clientDetail['name'], ENT_QUOTES, 'UTF-8') ?>
            </h2>
            <div id="detail-meta" class="text-secondary small text-truncate">
              @<?= htmlspecialchars($clientDetail['user'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($clientDetail['since'], ENT_QUOTES, 'UTF-8') ?>
            </div>
          </div>
        </div>

        <span id="detail-status" class="bb-badge-active align-self-start align-self-sm-end">
          <?= htmlspecialchars($clientDetail['status'], ENT_QUOTES, 'UTF-8') ?>
        </span>
      </div>

      <div class="row g-3 mt-4">
        <div class="col-sm-4">
          <div class="p-3 rounded-3" style="background-color:#f5f7f5;">
            <div class="text-secondary fw-bold" style="font-size:0.6875rem;">Número de cuenta</div>
            <div id="detail-account" class="fw-bolder small mt-1" style="color:#2d4138;">
              <?= htmlspecialchars($clientDetail['accountNumber'], ENT_QUOTES, 'UTF-8') ?>
            </div>
          </div>
        </div>

        <div class="col-sm-4">
          <div class="p-3 rounded-3" style="background-color:#f5f7f5;">
            <div class="text-secondary fw-bold" style="font-size:0.6875rem;">Saldo disponible</div>
            <div id="detail-balance" class="fw-bolder small mt-1" style="color:#2d4138;">
              <?= htmlspecialchars($formattedClientBalance, ENT_QUOTES, 'UTF-8') ?>
            </div>
          </div>
        </div>

        <div class="col-sm-4">
          <div class="p-3 rounded-3" style="background-color:#f5f7f5;">
            <div class="text-secondary fw-bold" style="font-size:0.6875rem;">Teléfono</div>
            <div id="detail-phone" class="fw-bolder small mt-1" style="color:#2d4138;">
              <?= htmlspecialchars($clientDetail['phoneMask'], ENT_QUOTES, 'UTF-8') ?>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Historial de movimientos del cliente -->
  <section class="bb-panel mb-4">
    <div class="bb-panel-heading">
      <div>
        <h2>Historial de movimientos</h2>
        <p>Actividad reciente del cliente</p>
      </div>
      <a href="admin.php" class="small fw-bolder text-decoration-none d-inline-flex align-items-center gap-1" style="color:#287b50;font-size:0.75rem;">
        <span>Ver todos los clientes</span>
        <i class="bi bi-arrow-right"></i>
      </a>
    </div>
    <div id="detail-movements-container">
      <?php require __DIR__ . '/includes/movement_list.php'; ?>
    </div>
  </section>

  <!-- Zona para eliminar cliente -->
  <section class="p-4 rounded-4 border d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3" style="background-color:#fffafa;border-color:#efd8d1!important;">
    <div>
      <h3 class="fw-bolder small mb-1" style="color:#713e32;">Eliminar cliente</h3>
      <p id="detail-delete-note" class="mb-0" style="font-size:0.75rem;color:#95685d;">
        Solo se pueden eliminar clientes con saldo cero.
      </p>
    </div>

    <form id="delete-client-form" method="POST" action="#" class="flex-shrink-0">
      <button
        type="submit"
        name="delete_client"
        value="1"
        class="btn btn-sm px-3 py-2 fw-bolder rounded-3 d-inline-flex align-items-center gap-2"
        style="border:1px solid #d98973;color:#a14d38;"
        disabled
      >
        <i class="bi bi-trash"></i>
        <span>Eliminar cliente</span>
      </button>
    </form>
  </section>
</div>

<script>
  (function () {
    const alertBox = document.getElementById('detail-alert');
    const movementsContainer = document.getElementById('detail-movements-container');
    const deleteForm = document.getElementById('delete-client-form');
    const deleteButton = deleteForm.querySelector('button');

    function showError(msg) {
      if (!alertBox) return;
      alertBox.textContent = msg;
      alertBox.classList.remove('d-none');
    }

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

    function applyAdminHeader(u) {
      const username = u.username || 'Administrador';
      const initials = getInitials(username);

      document.querySelectorAll('header .rounded-circle.fw-bolder').forEach(function (badge) {
        if (!badge.querySelector('i')) badge.textContent = initials;
      });
      const headerUserNameEl = document.querySelector('header .d-none.d-sm-block.lh-sm .fw-bold');
      if (headerUserNameEl) headerUserNameEl.textContent = username;
    }

    function applyClientDetail(client) {
      const username = client.username || 'Cliente';
      const avatarEl = document.getElementById('detail-avatar');
      const nameEl = document.getElementById('detail-name');
      const metaEl = document.getElementById('detail-meta');
      const accEl = document.getElementById('detail-account');
      const balEl = document.getElementById('detail-balance');
      const phoneEl = document.getElementById('detail-phone');

      if (avatarEl) avatarEl.textContent = getInitials(username);
      if (nameEl) nameEl.textContent = username;
      if (metaEl) metaEl.textContent = '@' + username;
      if (accEl) accEl.textContent = client.account_number || '—';
      if (balEl) balEl.textContent = formatBalance(client.balance);
      if (phoneEl) phoneEl.textContent = client.phone || '—';
      deleteButton.disabled = Number(client.balance) !== 0;
    }

    function renderMovements(list) {
      if (!movementsContainer) return;
      const items = Array.isArray(list) ? list : [];

      if (items.length === 0) {
        movementsContainer.innerHTML = '<div class="p-4 text-center text-secondary small">El cliente no registra movimientos.</div>';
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

      movementsContainer.innerHTML = '<div class="list-group list-group-flush px-3 px-sm-4">' + html + '</div>';
    }

    deleteForm?.addEventListener('submit', function (e) {
      e.preventDefault();
      if (deleteButton.disabled || !confirm('¿Eliminar al cliente y sus movimientos?')) return;
      bbApi('admin_delete_client', { user_id: new URLSearchParams(location.search).get('id') })
        .then(r => r && r.status ? location.href = 'admin.php' : showError(r?.message || 'No se pudo eliminar.'));
    });

    document.addEventListener('DOMContentLoaded', async function () {
      const sessionRes = await bbApi('session_info');
      if (!sessionRes || !sessionRes.status || !sessionRes.user) {
        window.location.href = 'login.php';
        return;
      }
      if (sessionRes.user.role !== 'admin') {
        window.location.href = 'client.php';
        return;
      }
      applyAdminHeader(sessionRes.user);

      const params = new URLSearchParams(window.location.search);
      const userId = parseInt(params.get('id') || '0', 10);
      if (!userId) {
        showError('No se especificó un cliente válido en la URL.');
        renderMovements([]);
        return;
      }

      const res = await bbApi('admin_client_detail', { user_id: userId });
      if (!res || !res.status || !res.client) {
        showError(res?.message || 'No fue posible cargar el detalle del cliente.');
        renderMovements([]);
        return;
      }

      applyClientDetail(res.client);
      renderMovements(res.movements || []);
    });
  })();
</script>
<?php
$appContent = ob_get_clean();
$currentScreen = 'detail';
$isAdmin = true;

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/app_shell.php';
require __DIR__ . '/includes/scripts.php';
?>