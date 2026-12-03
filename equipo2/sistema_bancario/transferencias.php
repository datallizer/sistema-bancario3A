<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$pageTitle = 'Transferir e Ingresar';
$activePage = 'dashboard';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>

<main class="nb-main">
  <div class="nb-topbar d-flex align-items-center gap-3">
    <a href="dashboard.php" class="btn rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: #f4f4f5;">
      <i class="bi bi-chevron-left"></i>
    </a>
    <div>
      <h1 class="h4 fw-bold mb-0">Transferir e ingresar dinero</h1>
      <small class="text-muted">Envíos inmediatos entre cuentas o abono por código</small>
    </div>
  </div>

  <div class="p-3 p-lg-4" style="max-width: 620px;">
    <div id="transferToast" class="alert d-none rounded-4 border-0 mb-3"></div>

    <!-- Formulario 1: Transferir a otro usuario o cuenta -->
    <div class="nb-surface-card mb-4">
      <h6 class="fw-bold mb-3">Enviar transferencia</h6>
      <form id="transferForm">
        <div class="mb-3">
          <label for="destTarget" class="form-label small fw-bold">Usuario o Número de Cuenta destino</label>
          <input type="text" id="destTarget" class="form-control nb-input" placeholder="Ej. usuario2 o 400012345678" required>
        </div>
        <div class="mb-4">
          <label for="destAmount" class="form-label small fw-bold">Monto (MXN)</label>
          <input type="number" id="destAmount" class="form-control nb-input" min="1" step="0.01" placeholder="$0.00" required>
        </div>
        <button type="submit" class="btn btn-nb-black w-100 py-3">Enviar transferencia</button>
      </form>
    </div>

    <!-- Formulario 2: Ingresar saldo mediante código -->
    <div id="deposito" class="nb-outline-card">
      <h6 class="fw-bold mb-3">Ingresar dinero con código</h6>
      <form id="depositForm">
        <div class="row g-3 mb-3">
          <div class="col-sm-6">
            <label for="depositCode" class="form-label small fw-bold">Código de depósito</label>
            <input type="text" id="depositCode" class="form-control nb-input" placeholder="Ej. DEP1000" required>
          </div>
          <div class="col-sm-6">
            <label for="depositAmount" class="form-label small fw-bold">Monto (MXN)</label>
            <input type="number" id="depositAmount" class="form-control nb-input" min="1" step="0.01" placeholder="$0.00" required>
          </div>
        </div>
        <button type="submit" class="btn btn-nb-soft w-100 py-3 fw-bold">Canjear depósito</button>
      </form>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/partials/scripts.php'; ?>
