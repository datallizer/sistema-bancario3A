<?php

$pageTitle = 'Realizar depósito — ByteBank';
$headerTitle = 'Realizar depósito';
$headerSubtitle = 'Agrega saldo a tu cuenta ByteBank';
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
            <i class="bi bi-box-arrow-in-down fs-5"></i>
          </span>
          <div>
            <h2 class="fw-bolder fs-6 mb-0" style="color:#263a32;">Datos del depósito</h2>
            <p class="text-secondary small mb-0" style="font-size:0.75rem;">Completa la información solicitada</p>
          </div>
        </div>

        <form id="deposit-form" method="POST" action="#" class="d-flex flex-column gap-3">
          <div>
            <label for="deposit-amount" class="bb-label">Cantidad a ingresar a la cuenta</label>
            <div class="input-group">
              <span class="input-group-text bg-white fw-bold fs-5 rounded-start-3 text-secondary" style="border-color:#dce4df;">$</span>
              <input
                type="number"
                step="0.01"
                min="0.01"
                id="deposit-amount"
                name="amount"
                placeholder="0.00"
                class="form-control bb-input fw-black fs-5 border-start-0 border-end-0"
                required
              >
              <span class="input-group-text bg-white fw-bold text-secondary rounded-end-3" style="border-color:#dce4df;font-size:0.75rem;">MXN</span>
            </div>
          </div>

          <!-- Código de validación -->
          <div class="p-3 p-sm-4 rounded-4 border mt-1" style="background-color:#f3f8f5;border-color:#dce8e0!important;">
            <div class="d-flex gap-3">
              <i class="bi bi-shield-check fs-5 flex-shrink-0" style="color:#337e56;"></i>
              <div>
                <div class="fw-bolder small" style="color:#2b463a;">Código de validación</div>
                <p class="text-secondary mb-0" style="font-size:0.75rem;">
                  Ingresa el código de depósito asociado al monto seleccionado (ej. DEP-500-MXN).
                </p>
              </div>
            </div>
            <input
              type="text"
              id="deposit-code"
              name="validation_code"
              placeholder="Ej. DEP-500-MXN"
              class="form-control bg-white text-center fw-bold fs-5 mt-3 rounded-3"
              style="height:46px;letter-spacing:0.12em;border-color:#d6e1da;"
              required
            >
          </div>

          <div id="deposit-alert" class="alert py-2 px-3 small fw-semibold mb-0 rounded-3 d-none" role="alert"></div>

          <button id="deposit-submit-btn" type="submit" class="btn-bytebank w-100 mt-2">
            <span>Confirmar depósito</span>
            <i class="bi bi-arrow-right"></i>
          </button>
        </form>
      </section>
    </div>

    <!-- Columna lateral de cuenta y seguridad -->
    <div class="col-md-4 d-flex flex-column gap-4">
      <div class="rounded-4 p-4 text-white" style="background-color:var(--bb-dark);">
        <div class="text-uppercase fw-bold text-white-50" style="font-size:0.6875rem;letter-spacing:0.14em;">
          Cuenta de destino
        </div>
        <div class="small text-white-50 mt-4">Cuenta ByteBank</div>
        <div id="deposit-account-label" class="fw-bolder small mt-1"><?= htmlspecialchars($originAccountMask, ENT_QUOTES, 'UTF-8') ?></div>
        <hr class="border-white border-opacity-10 my-4">
        <div class="small text-white-50" style="font-size:0.75rem;">Saldo disponible</div>
        <div id="deposit-balance-label" class="fw-black fs-4 mt-1"><?= htmlspecialchars($formattedBalance, ENT_QUOTES, 'UTF-8') ?></div>
      </div>

      <div class="bb-panel p-4">
        <i class="bi bi-shield-check fs-4" style="color:#31815a;"></i>
        <h3 class="fw-bolder small mt-2 mb-1" style="color:#2a4037;">Operación protegida</h3>
        <p class="text-secondary mb-0" style="font-size:0.75rem;line-height:1.5;">
          Nunca compartas tu código. ByteBank no te lo solicitará por llamada o mensaje.
        </p>
      </div>
    </div>
  </div>
</div>

<script>
  (function () {
    const form = document.getElementById('deposit-form');
    const alertBox = document.getElementById('deposit-alert');
    const submitBtn = document.getElementById('deposit-submit-btn');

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

      const accEl = document.getElementById('deposit-account-label');
      if (accEl && u.account_number) accEl.textContent = u.account_number;

      const balEl = document.getElementById('deposit-balance-label');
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

    form?.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (alertBox) alertBox.classList.add('d-none');

      const amount = parseFloat(document.getElementById('deposit-amount')?.value || '0');
      const code = document.getElementById('deposit-code')?.value.trim() || '';

      submitBtn.disabled = true;
      const res = await bbApi('deposit', { amount, code });
      submitBtn.disabled = false;

      if (!res || !res.status) {
        showFeedback(res?.message || 'No fue posible acreditar el depósito.', false);
        return;
      }

      showFeedback(res.message || 'Depósito acreditado.', true);
      form.reset();
      await loadSession();
    });

    document.addEventListener('DOMContentLoaded', loadSession);
  })();
</script>
<?php
$appContent = ob_get_clean();
$currentScreen = 'deposit';
$isAdmin = false;

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/app_shell.php';
require __DIR__ . '/includes/scripts.php';
?>