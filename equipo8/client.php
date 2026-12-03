<?php

$pageTitle = 'Inicio cliente — ByteBank';
$headerTitle = 'Buenos días, Alonso';
$headerSubtitle = 'Este es el resumen de tu cuenta';
$userName = 'Alonso Gaming';
$userInitials = 'AG';

$balance = 0.00;
$accountNumber = '•••• •••• ••••';
$clabe = '019 284 017653 992 1';
$movements = [];

$formattedBalance = '$' . number_format($balance, 2, '.', ',');

ob_start();
?>
<div class="container-xxl py-4 px-3 px-sm-4 px-lg-5">
  <!-- Tarjeta principal de saldo y cuenta -->
  <section class="position-relative overflow-hidden text-white p-4 p-sm-5 mb-4" style="background-color:var(--bb-dark);border-radius:28px;">
    <div class="position-relative z-1">
      <div class="d-inline-flex align-items-center gap-2 small text-white-50 fw-semibold">
        <span>Saldo disponible</span>
        <button
          type="button"
          id="toggle-balance-btn"
          class="btn btn-link p-0 text-white-50 text-decoration-none"
          aria-label="Mostrar u ocultar saldo"
        >
          <i class="bi bi-eye"></i>
        </button>
      </div>

      <p id="balance-value" data-real-balance="<?= htmlspecialchars($formattedBalance, ENT_QUOTES, 'UTF-8') ?>" class="fw-bold mt-2 mb-1" style="font-size:clamp(2rem,4.5vw,3rem);letter-spacing:-0.05em;">
        <?= htmlspecialchars($formattedBalance, ENT_QUOTES, 'UTF-8') ?>
      </p>

      <p id="client-account-label" class="small text-white-50 mb-4">
        Cuenta ByteBank • <?= htmlspecialchars($accountNumber, ENT_QUOTES, 'UTF-8') ?>
      </p>

      <div class="d-flex flex-wrap gap-3">
        <a href="transfer.php" class="btn-bytebank btn-bytebank-lime">
          <i class="bi bi-arrow-left-right"></i>
          <span>Transferir</span>
        </a>
        <a href="deposit.php" class="btn-bytebank" style="background-color:rgba(255,255,255,0.12);">
          <i class="bi bi-box-arrow-in-down"></i>
          <span>Depositar</span>
        </a>
      </div>
    </div>

    <!-- CLABE en escritorio -->
    <div class="position-absolute bottom-0 end-0 p-4 p-sm-5 text-end d-none d-md-block">
      <div class="text-uppercase text-white-50" style="font-size:0.625rem;letter-spacing:0.15em;">
        CLABE interbancaria
      </div>
      <div class="fw-semibold small text-white-75 mt-1">
        <?= htmlspecialchars($clabe, ENT_QUOTES, 'UTF-8') ?>
      </div>
    </div>
  </section>

  <!-- Grid inferior: últimos movimientos + acciones rápidas -->
  <div class="row g-4">
    <div class="col-xl-8">
      <section class="bb-panel h-100">
        <div class="bb-panel-heading">
          <div>
            <h2>Últimos movimientos</h2>
            <p>Actividad reciente de tu cuenta</p>
          </div>
          <a href="movements.php" class="small fw-bolder text-decoration-none d-inline-flex align-items-center gap-1" style="color:#287b50;font-size:0.75rem;">
            <span>Ver todos</span>
            <i class="bi bi-arrow-right"></i>
          </a>
        </div>
        <div id="client-movements-container">
          <?php require __DIR__ . '/includes/movement_list.php'; ?>
        </div>
      </section>
    </div>

    <div class="col-xl-4">
      <section class="bb-panel p-4 h-100">
        <div class="mb-3">
          <h2 class="fw-bolder mb-1" style="font-size:0.9375rem;color:#263830;">Acciones rápidas</h2>
          <p class="small text-secondary mb-0" style="font-size:0.75rem;">Lo que más utilizas</p>
        </div>

        <div class="row g-3">
          <div class="col-6">
            <a href="transfer.php" class="d-block p-3 rounded-4 border text-decoration-none h-100" style="border-color:#e4e9e6;">
              <span class="d-inline-flex align-items-center justify-content-center rounded-3 mb-3" style="width:36px;height:36px;background-color:#e6f5eb;color:#22764c;">
                <i class="bi bi-arrow-left-right"></i>
              </span>
              <span class="d-block fw-bolder small" style="color:#293b34;">Transferir</span>
            </a>
          </div>

          <div class="col-6">
            <a href="deposit.php" class="d-block p-3 rounded-4 border text-decoration-none h-100" style="border-color:#e4e9e6;">
              <span class="d-inline-flex align-items-center justify-content-center rounded-3 mb-3" style="width:36px;height:36px;background-color:#e6f5eb;color:#22764c;">
                <i class="bi bi-box-arrow-in-down"></i>
              </span>
              <span class="d-block fw-bolder small" style="color:#293b34;">Depositar</span>
            </a>
          </div>

          <div class="col-6">
            <a href="movements.php" class="d-block p-3 rounded-4 border text-decoration-none h-100" style="border-color:#e4e9e6;">
              <span class="d-inline-flex align-items-center justify-content-center rounded-3 mb-3" style="width:36px;height:36px;background-color:#e6f5eb;color:#22764c;">
                <i class="bi bi-clock-history"></i>
              </span>
              <span class="d-block fw-bolder small" style="color:#293b34;">Historial</span>
            </a>
          </div>

          <div class="col-6">
            <a href="client.php" class="d-block p-3 rounded-4 border text-decoration-none h-100" style="border-color:#e4e9e6;">
              <span class="d-inline-flex align-items-center justify-content-center rounded-3 mb-3" style="width:36px;height:36px;background-color:#e6f5eb;color:#22764c;">
                <i class="bi bi-credit-card"></i>
              </span>
              <span class="d-block fw-bolder small" style="color:#293b34;">Mi cuenta</span>
            </a>
          </div>
        </div>
      </section>
    </div>
  </div>
</div>

<script>
  // Ocultar o mostrar saldo con el ícono del ojo
  (function () {
    const btn = document.getElementById('toggle-balance-btn');
    const el = document.getElementById('balance-value');
    if (!btn || !el) return;

    let hidden = false;

    btn.addEventListener('click', () => {
      hidden = !hidden;
      const realValue = el.getAttribute('data-real-balance') || '$0.00';
      el.textContent = hidden ? '••••••••' : realValue;
      const icon = btn.querySelector('i');
      if (icon) {
        icon.classList.toggle('bi-eye', !hidden);
        icon.classList.toggle('bi-eye-slash', hidden);
      }
    });
  })();

  // Carga datos reales de sesión y últimos movimientos desde ApiController.php
  (function () {
    function escapeHtml(str) {
  return String(str ?? '').replace(/[&<>"']/g, (m) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;'
  }[m]));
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
      if (!clean) return 'BB';
      const parts = clean.split(/[\s._-]+/).filter(Boolean);
      return parts.length >= 2
        ? (parts[0][0] + parts[1][0]).toUpperCase()
        : clean.slice(0, 2).toUpperCase();
    }

    function renderMovements(list) {
      const container = document.getElementById('client-movements-container');
      if (!container) return;

      const recent = Array.isArray(list) ? list.slice(0, 4) : [];
      if (recent.length === 0) {
        container.innerHTML = '<div class="p-4 text-center text-secondary small">No hay movimientos registrados para mostrar.</div>';
        return;
      }

      const rows = recent.map((m) => {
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
        const datePart = m.fecha ? ` · ${m.fecha}` : '';

        return `
  <div class="list-group-item px-0 py-3 d-flex align-items-center gap-3 border-light">
    <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0 ${iconClass}" style="width:40px;height:40px;">
      <i class="bi ${iconName}"></i>
    </span>
    <div class="flex-grow-1 min-w-0">
      <div class="fw-bold small text-truncate" style="color:#2c3e37;">${escapeHtml(title)}</div>
      <div class="text-secondary text-truncate" style="font-size:0.6875rem;">
        ${escapeHtml(detail)}${escapeHtml(datePart)}
      </div>
    </div>
    <div class="fw-bolder small text-nowrap ${amountColor}">${escapeHtml(formatMoney(signedAmt))}</div>
  </div>
`;
      }).join('');

      container.innerHTML = `<div class="list-group list-group-flush px-3 px-sm-4">${rows}</div>`;
    }

    document.addEventListener('DOMContentLoaded', async () => {
      const sessionRes = await bbApi('session_info');
      if (!sessionRes || !sessionRes.status || !sessionRes.user) {
        window.location.href = 'login.php';
        return;
      }

      const u = sessionRes.user;
      if (u.role === 'admin') {
        window.location.href = 'admin.php';
        return;
      }

      const username = u.username || 'Cliente';
      const initials = getInitials(username);
      const formattedBal = formatBalance(u.balance);

      const headerTitleEl = document.querySelector('header h1');
      if (headerTitleEl) headerTitleEl.textContent = `Buenos días, ${username}`;

      document.querySelectorAll('header .rounded-circle.fw-bolder').forEach((badge) => {
        if (!badge.querySelector('i')) badge.textContent = initials;
      });

      const headerUserNameEl = document.querySelector('header .d-none.d-sm-block.lh-sm .fw-bold');
      if (headerUserNameEl) headerUserNameEl.textContent = username;

      const balanceEl = document.getElementById('balance-value');
      if (balanceEl) {
        balanceEl.setAttribute('data-real-balance', formattedBal);
        balanceEl.textContent = formattedBal;
      }

      const accLabel = document.getElementById('client-account-label');
      if (accLabel && u.account_number) {
        accLabel.textContent = `Cuenta ByteBank • ${u.account_number}`;
      }

      const movRes = await bbApi('movements');
      if (movRes && movRes.status) {
        renderMovements(movRes.movements || []);
      }
    });
  })();
</script>
<?php
$appContent = ob_get_clean();
$currentScreen = 'client';
$isAdmin = false;

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/app_shell.php';
require __DIR__ . '/includes/scripts.php';
?>