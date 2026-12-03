<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$pageTitle = 'Actividad';
$activePage = 'actividad';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>

<main class="nb-main">
  <div class="nb-topbar d-flex justify-content-between align-items-center">
    <h1 class="h3 fw-bold mb-0" style="letter-spacing: -0.02em;">Actividad</h1>
  </div>

  <div class="p-3 p-lg-4" style="max-width: 820px;">
    <div class="nb-outline-card">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Historial de movimientos</h6>
        <select id="filterMovementType" class="form-select form-select-sm border-0 bg-light" style="width: auto;">
          <option value="all">Todos</option>
          <option value="gasto">Enviados (Gastos)</option>
          <option value="ingreso">Recibidos / Depósitos</option>
        </select>
      </div>

      <div id="movementsList" class="d-flex flex-column">
        <p class="text-muted small py-3 mb-0">Cargando movimientos...</p>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/partials/scripts.php'; ?>
