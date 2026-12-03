<?php
$pageTitle = 'Metas';
$activePage = 'metas';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>

<main class="nb-main">
  <div class="nb-topbar d-flex justify-content-between align-items-center">
    <div>
      <h1 class="h3 fw-bold mb-0" style="letter-spacing: -0.02em;">Metas de ahorro</h1>
      <small class="text-muted">Aparta dinero sin tocar tu saldo diario.</small>
    </div>
  </div>

  <div class="p-3 p-lg-4">
    <div class="row g-4">
      <div class="col-md-4">
        <div class="nb-surface-card h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="nb-help-icon"><i class="bi bi-shield-check"></i></span>
            <span class="badge rounded-pill text-dark" style="background: #d9f99d;">70%</span>
          </div>
          <h6 class="fw-bold mb-1">Fondo de emergencia</h6>
          <p class="small text-muted mb-3">$7,000 de $10,000 MXN</p>
          <div class="progress mb-3" style="height: 10px; border-radius: 99px; background: #e4e4e7;">
            <div id="goal1" class="progress-bar" style="width: 70%; background: #09090b;"></div>
          </div>
          <button type="button" class="btn btn-nb-black w-100 py-2 small btn-goal-add" data-goal="goal1">
            + Abonar $500
          </button>
        </div>
      </div>

      <div class="col-md-4">
        <div class="nb-surface-card h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="nb-help-icon"><i class="bi bi-laptop"></i></span>
            <span class="badge rounded-pill text-dark" style="background: #d9f99d;">50%</span>
          </div>
          <h6 class="fw-bold mb-1">Equipo nuevo</h6>
          <p class="small text-muted mb-3">$9,000 de $18,000 MXN</p>
          <div class="progress mb-3" style="height: 10px; border-radius: 99px; background: #e4e4e7;">
            <div id="goal2" class="progress-bar" style="width: 50%; background: #09090b;"></div>
          </div>
          <button type="button" class="btn btn-nb-black w-100 py-2 small btn-goal-add" data-goal="goal2">
            + Abonar $500
          </button>
        </div>
      </div>

      <div class="col-md-4">
        <div class="nb-surface-card h-100">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="nb-help-icon"><i class="bi bi-airplane"></i></span>
            <span class="badge rounded-pill text-dark" style="background: #d9f99d;">30%</span>
          </div>
          <h6 class="fw-bold mb-1">Vacaciones</h6>
          <p class="small text-muted mb-3">$2,400 de $8,000 MXN</p>
          <div class="progress mb-3" style="height: 10px; border-radius: 99px; background: #e4e4e7;">
            <div id="goal3" class="progress-bar" style="width: 30%; background: #09090b;"></div>
          </div>
          <button type="button" class="btn btn-nb-black w-100 py-2 small btn-goal-add" data-goal="goal3">
            + Abonar $500
          </button>
        </div>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/partials/scripts.php'; ?>