<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/Database.php';
require_once __DIR__ . '/models/Account.php';

$db = (new Database())->getConnection();
$accountModel = new Account($db);
$fresh = $accountModel->getAccountByUserId((int)$_SESSION['user']['id']);
if ($fresh) {
    $_SESSION['user']['balance'] = $fresh['balance'];
    $_SESSION['user']['account_number'] = $fresh['account_number'];
}

$user = $_SESSION['user'];
$username = (string)$user['username'];
$initials = strtoupper(substr($username, 0, 2));
$balance = number_format((float)($user['balance'] ?? 0), 2, '.', ',');
$last4 = substr((string)($user['account_number'] ?? '0000'), -4);

$pageTitle = 'Depositar';
$activePage = 'dashboard';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>

<main class="nb-main">
  <div class="nb-topbar d-flex align-items-center gap-3">
    <a href="dashboard.php" class="btn rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: #f4f4f5;">
      <i class="bi bi-chevron-left text-dark"></i>
    </a>
    <h1 class="h4 fw-bold mb-0" style="letter-spacing: -0.02em;">Depositar</h1>
  </div>

  <div class="p-3 p-lg-5">
    <div class="row g-4 align-items-start" style="max-width: 960px;">
      
      <!-- Columna izquierda: Formulario -->
      <div class="col-lg-7">
        <div class="d-flex align-items-start gap-3 mb-4">
          <span class="nb-help-icon flex-shrink-0" style="width: 44px; height: 44px; border-radius: 14px;">
            <i class="bi bi-download fs-5"></i>
          </span>
          <div>
            <small class="text-muted d-block" style="font-size: 0.75rem;">Depósito a cuenta</small>
            <h2 class="h4 fw-bold mb-1" style="letter-spacing: -0.02em;">Agrega dinero a tu saldo</h2>
            <p class="text-muted mb-0" style="font-size: 0.78rem;">La operación se reflejará de forma inmediata después de validar el código.</p>
          </div>
        </div>

        <div id="depositAlert" class="alert d-none rounded-4 border-0 mb-3 small" role="alert"></div>

        <div class="nb-outline-card p-4">
          <!-- Cuenta destino propia -->
          <div class="d-flex align-items-center justify-content-between p-3 rounded-4 mb-4" style="background-color: #f7f7f8;">
            <div class="d-flex align-items-center gap-3">
              <span class="rounded-3 fw-bold d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: #ecfccb; font-size: 0.82rem;">
                <?= htmlspecialchars($initials) ?>
              </span>
              <div>
                <small class="text-muted d-block" style="font-size: 0.7rem;">Cuenta destino</small>
                <span class="fw-bold small"><?= htmlspecialchars($username) ?> · •••• <?= htmlspecialchars($last4) ?></span>
              </div>
            </div>
            <span class="text-muted small">Saldo: <strong id="depositCurrentBalance">$<?= $balance ?></strong></span>
          </div>

          <form id="depositForm" novalidate>
            <!-- Cantidad a depositar -->
            <div class="mb-4">
              <label for="depositAmount" class="form-label small fw-bold mb-2">Cantidad a depositar</label>
              <div class="d-flex align-items-center border rounded-4 px-3 py-2 bg-white">
                <span class="fs-4 fw-bold me-2">$</span>
                <input type="number" id="depositAmount" class="form-control border-0 shadow-none fs-2 fw-bold p-0" placeholder="0.00" min="1" step="0.01" required>
                <span class="text-muted small fw-semibold ms-2">MXN</span>
              </div>
              <div class="d-flex justify-content-between align-items-center mt-2">
                <small class="text-muted" style="font-size: 0.74rem;">Debe coincidir con el valor del código</small>
                <button type="button" id="use5000Btn" class="btn btn-link p-0 text-dark fw-bold text-decoration-none" style="font-size: 0.76rem;">
                  Usar $5,000
                </button>
              </div>
            </div>

            <!-- Código de validación -->
            <div class="mb-4">
              <label for="depositCode" class="form-label small fw-bold mb-2">Código de validación</label>
              <div class="d-flex align-items-center border rounded-4 px-3 py-2 bg-white">
                <i class="bi bi-shield-check text-dark me-2 fs-5"></i>
                <input type="text" id="depositCode" class="form-control border-0 shadow-none small" maxlength="30" placeholder="Ej. DEP-1000-MXN" required>
              </div>
              <small class="text-muted d-block mt-2" style="font-size: 0.72rem;">
                Códigos de prueba: <strong>DEP-500-MXN</strong>, <strong>DEP-1000-MXN</strong>, <strong>DEP-5000-MXN</strong>.
              </small>
            </div>

            <button type="submit" class="btn btn-nb-black w-100 py-3">
              Confirmar depósito <i class="bi bi-check2 ms-1"></i>
            </button>

            <div class="text-center text-muted mt-3" style="font-size: 0.72rem;">
              <i class="bi bi-lock me-1"></i> Operación protegida por novabank
            </div>
          </form>
        </div>
      </div>

      <!-- Columna derecha: Resumen negro -->
      <div class="col-lg-5 d-none d-lg-block pt-lg-5">
        <div class="nb-hero-balance mt-lg-4">
          <span class="nb-lime-pill-badge d-inline-block mb-4">nb</span>
          <h5 class="fw-bold mb-4">Resumen del depósito</h5>

          <div class="d-flex justify-content-between py-3 border-bottom border-secondary border-opacity-25 small">
            <span class="text-secondary">Cuenta destino</span>
            <span class="fw-semibold">•••• <?= htmlspecialchars($last4) ?></span>
          </div>
          <div class="d-flex justify-content-between py-3 border-bottom border-secondary border-opacity-25 small">
            <span class="text-secondary">Cantidad</span>
            <span id="summaryDepositAmount" class="fw-semibold">$0.00 MXN</span>
          </div>
          <div class="d-flex justify-content-between py-3 border-bottom border-secondary border-opacity-25 small">
            <span class="text-secondary">Comisión</span>
            <span class="fw-semibold" style="color: #b4f056;">$0.00</span>
          </div>
          <div class="d-flex justify-content-between align-items-center pt-4">
            <span class="fw-bold small">Total</span>
            <span id="summaryDepositTotal" class="fs-4 fw-bold">$0.00 MXN</span>
          </div>
        </div>
      </div>

    </div>
  </div>
</main>

<?php require_once __DIR__ . '/partials/scripts.php'; ?>
