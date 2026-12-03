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
$balance = (float)($user['balance'] ?? 0);
$whole = number_format(floor($balance), 0, '.', ',');
$cents = sprintf('%02d', round(($balance - floor($balance)) * 100));
$last4 = substr((string)($user['account_number'] ?? '0000'), -4);

$pageTitle = 'Inicio';
$activePage = 'dashboard';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>

<main class="nb-main">
  <div class="nb-topbar d-flex justify-content-between align-items-center">
    <div>
      <h1 class="h3 fw-bold mb-0" style="letter-spacing: -0.02em;">Hola, <?= htmlspecialchars($user['username']) ?></h1>
      <small class="text-muted">Cuenta: <?= htmlspecialchars($user['account_number'] ?? '') ?></small>
    </div>
    <button id="logoutBtn" class="btn btn-sm btn-outline-dark rounded-pill px-3">Cerrar sesión</button>
  </div>

  <div class="p-3 p-lg-4" style="max-width: 820px;">
    <!-- Tarjeta negra de saldo -->
    <div class="nb-hero-balance mb-4">
      <div class="d-flex align-items-center gap-2 text-secondary small mb-3">
        <span>Saldo disponible</span>
        <button id="toggleBalanceBtn" class="btn btn-sm p-0 border-0 text-secondary bg-transparent">
          <i class="bi bi-eye"></i>
        </button>
      </div>

      <div id="balanceDisplay" class="fw-bold mb-4" style="font-size: clamp(2.2rem, 5vw, 3.25rem); letter-spacing: -0.03em; line-height: 1;">
        $<?= $whole ?><span class="text-secondary">.<?= $cents ?></span>
      </div>

      <div class="d-flex justify-content-between align-items-center pt-2">
        <span class="text-secondary small">Cuenta principal ·· <?= htmlspecialchars($last4) ?></span>
        <span class="nb-lime-pill-badge">nb</span>
      </div>
    </div>

    <!-- 4 Acciones Rápidas -->
    <div class="nb-outline-card mb-4">
      <div class="row text-center g-3">
        <div class="col-3">
          <a href="transferencias.php" class="text-decoration-none text-dark d-block">
            <span class="nb-action-circle mb-2"><i class="bi bi-send"></i></span>
            <div class="fw-semibold" style="font-size: 0.8rem;">Transferir</div>
          </a>
        </div>
        <div class="col-3">
          <a href="depositos.php" class="text-decoration-none text-dark d-block">
            <span class="nb-action-circle mb-2"><i class="bi bi-download"></i></span>
            <div class="fw-semibold" style="font-size: 0.8rem;">Ingresar</div>
          </a>
        </div>
        <div class="col-3">
          <a href="actividad.php" class="text-decoration-none text-dark d-block">
            <span class="nb-action-circle mb-2"><i class="bi bi-clock-history"></i></span>
            <div class="fw-semibold" style="font-size: 0.8rem;">Historial</div>
          </a>
        </div>
        <div class="col-3">
          <a href="metas.php" class="text-decoration-none text-dark d-block">
            <span class="nb-action-circle mb-2"><i class="bi bi-three-dots"></i></span>
            <div class="fw-semibold" style="font-size: 0.8rem;">Más</div>
          </a>
        </div>
      </div>
    </div>

    <!-- Banner verde lima -->
    <a href="actividad.php" class="nb-insight-banner d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-3">
        <span class="nb-help-icon"><i class="bi bi-bar-chart-line"></i></span>
        <div>
          <div class="text-muted" style="font-size: 0.78rem;">Movimientos en tiempo real</div>
          <div style="font-size: 0.92rem;"><strong>Consulta tu estado de cuenta</strong> detallado</div>
        </div>
      </div>
      <i class="bi bi-chevron-right text-muted"></i>
    </a>
  </div>
</main>

<?php require_once __DIR__ . '/partials/scripts.php'; ?>
