<?php

$pageTitle = 'Nueva transferencia — ByteBank';
$headerTitle = 'Nueva transferencia';
$headerSubtitle = 'Envía dinero de forma rápida y segura';
$userName = 'Cliente';
$userInitials = 'CL';

$originAccountMask = '•••• ••••';
$availableBalance = 0.00;
$phoneEnding = '••';

$formattedBalance = '$' . number_format($availableBalance, 2, '.', ',');

ob_start();
?>
<div class="container-xxl py-4 px-3 px-sm-4 px-lg-5" style="max-width:1040px;">
  <div class="row g-4">
    <!-- Columna principal del formulario -->
    <div class="col-md-8">
      <section class="bb-panel p-4 p-sm-5">
        <div class="d-flex align-items-center gap-3 pb-4 mb-4 border-bottom">
          <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width:42px;height:42px;background-color:#e5f5ea;color:#287c51;">
            <i class="bi bi-arrow-left-right fs-5"></i>
          </span>
          <div>
            <h2 class="fw-bolder fs-6 mb-0" style="color:#263a32;">Datos de la transferencia</h2>
            <p class="text-secondary small mb-0" style="font-size:0.75rem;">Completa la información solicitada</p>
          </div>
        </div>

        <form id="transfer-form" method="POST" action="#" class="d-flex flex-column gap-3">
          <div class="position-relative">
            <label for="dest-account" class="bb-label">Cuenta o cliente destinatario</label>
            <div class="input-group">
              <input
                type="text"
                id="dest-account"
                name="destination_account"
                placeholder="Ingresa el número de cuenta o usuario"
                class="form-control bb-input border-end-0"
                autocomplete="off"
                required
              >
              <span class="input-group-text bg-white border-start-0 rounded-end-3 text-secondary" style="border-color:#dce4df;">
                <i class="bi bi-person"></i>
              </span>
            </div>
            <div id="dest-suggestions" class="list-group position-absolute w-100 shadow-sm mt-1 d-none" style="z-index:20;"></div>
          </div>

          <div>
            <label for="transfer-amount" class="bb-label">Cantidad</label>
            <div class="input-group">
              <span class="input-group-text bg-white fw-bold fs-5 rounded-start-3 text-secondary" style="border-color:#dce4df;">$</span>
              <input
                type="number"
                step="0.01"
                min="0.01"
                id="transfer-amount"
                name="amount"
                placeholder="0.00"
                class="form-control bb-input fw-black fs-5 border-start-0 border-end-0"
                required
              >
              <span class="input-group-text bg-white fw-bold text-secondary rounded-end-3" style="border-color:#dce4df;font-size:0.75rem;">MXN</span>
            </div>
          </div>

          <div>
            <label for="transfer-concept" class="bb-label">Concepto (opcional)</label>
            <input
              type="text"
              id="transfer-concept"
              name="concept"
              placeholder="Ej. Pago de servicios"
              class="form-control bb-input"
            >
          </div>

          <div id="transfer-alert" class="alert py-2 px-3 small fw-semibold mb-0 rounded-3 d-none" role="alert"></div>

          <button id="transfer-submit-btn" type="submit" class="btn-bytebank w-100 mt-2">
            <span>Confirmar transferencia</span>
            <i class="bi bi-arrow-right"></i>
          </button>
        </form>
      </section>
    </div>

    <!-- Columna lateral de cuenta origen y seguridad -->
    <div class="col-md-4 d-flex flex-column gap-4">
      <div class="rounded-4 p-4 text-white" style="background-color:var(--bb-dark);">
        <div class="text-uppercase fw-bold text-white-50" style="font-size:0.6875rem;letter-spacing:0.14em;">
          Cuenta de origen
        </div>
        <div class="small text-white-50 mt-4">Cuenta ByteBank</div>
        <div id="origin-account-label" class="fw-bolder small mt-1"><?= htmlspecialchars($originAccountMask, ENT_QUOTES, 'UTF-8') ?></div>
        <hr class="border-white border-opacity-10 my-4">
        <div class="small text-white-50" style="font-size:0.75rem;">Saldo disponible</div>
        <div id="origin-balance-label" class="fw-black fs-4 mt-1"><?= htmlspecialchars($formattedBalance, ENT_QUOTES, 'UTF-8') ?></div>
      </div>

      <div class="bb-panel p-4">
        <i class="bi bi-shield-check fs-4" style="color:#31815a;"></i>
        <h3 class="fw-bolder small mt-2 mb-1" style="color:#2a4037;">Operación protegida</h3>
        <p class="text-secondary mb-0" style="font-size:0.75rem;line-height:1.5;">
          Verifica el usuario o número de cuenta antes de confirmar tu envío.
        </p>
      </div>
    </div>
  </div>
</div>

<script>
  (function () {
    const form = document.getElementById('transfer-form');
    const alertBox = document.getElementById('transfer-alert');
    const submitBtn = document.getElementById('transfer-submit-btn');
    const destInput = document.getElementById('dest-account');
    const suggestionsBox = document.getElementById('dest-suggestions');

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

    function showFeedback(msg, isSuccess) {
      if (!alertBox) return;
      alertBox.textContent = msg;
      alertBox.classList.remove('d-none', 'alert-danger', 'alert-success');
      alertBox.classList.add(isSuccess ? 'alert-success' : 'alert-danger');
    }

    function applyUserUI(u) {
      const username = u.username || 'Cliente';
      const initials = getInitials(username);

      document.querySelectorAll('header .rounded-circle.fw-bolder').forEach((badge) => {
        if (!badge.querySelector('i')) badge.textContent = initials;
      });
      const headerUserNameEl = document.querySelector('header .d-none.d-sm-block.lh-sm .fw-bold');
      if (headerUserNameEl) headerUserNameEl.textContent = username;

      const accEl = document.getElementById('origin-account-label');
      if (accEl && u.account_number) accEl.textContent = u.account_number;

      const balEl = document.getElementById('origin-balance-label');
      if (balEl) balEl.textContent = formatBalance(u.balance);
    }

    async function loadSession() {
      const res = await bbApi('session_info');
      if (!res || !res.status || !res.user) {
        window.location.href = 'login.php';
        return;
      }
      if (res.user.role === 'admin') {
        window.location.href = 'admin.php';
        return;
      }
      applyUserUI(res.user);
    }

    // Autocompletado de destinatarios
    let searchTimer = null;
    destInput?.addEventListener('input', () => {
      clearTimeout(searchTimer);
      const q = destInput.value.trim();
      if (!q) {
        suggestionsBox?.classList.add('d-none');
        if (suggestionsBox) suggestionsBox.innerHTML = '';
        return;
      }

      searchTimer = setTimeout(async () => {
        const res = await bbApi('search_clients', { query: q });
        if (!suggestionsBox) return;
        suggestionsBox.innerHTML = '';

        if (res && res.status && Array.isArray(res.results) && res.results.length > 0) {
          res.results.forEach((item) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'list-group-item list-group-item-action small py-2';
            btn.textContent = item.username + ' — ' + item.account_number;
            btn.addEventListener('click', () => {
              destInput.value = item.account_number;
              suggestionsBox.classList.add('d-none');
            });
            suggestionsBox.appendChild(btn);
          });
          suggestionsBox.classList.remove('d-none');
        } else {
          suggestionsBox.classList.add('d-none');
        }
      }, 220);
    });

    document.addEventListener('click', (e) => {
      if (suggestionsBox && !suggestionsBox.contains(e.target) && e.target !== destInput) {
        suggestionsBox.classList.add('d-none');
      }
    });

    form?.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (alertBox) alertBox.classList.add('d-none');

      const target = destInput?.value.trim() || '';
      const amount = parseFloat(document.getElementById('transfer-amount')?.value || '0');

      submitBtn.disabled = true;
      const res = await bbApi('transfer', { target, amount });
      submitBtn.disabled = false;

      if (!res || !res.status) {
        showFeedback(res?.message || 'No fue posible realizar la transferencia.', false);
        return;
      }

      showFeedback(res.message || 'Transferencia realizada.', true);
      form.reset();
      await loadSession();
    });

    document.addEventListener('DOMContentLoaded', loadSession);
  })();
</script>
<?php
$appContent = ob_get_clean();
$currentScreen = 'transfer';
$isAdmin = false;

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/app_shell.php';
require __DIR__ . '/includes/scripts.php';
?>
