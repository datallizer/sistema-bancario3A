<?php

$pageTitle = 'Movimientos — ByteBank';
$headerTitle = 'Movimientos';
$headerSubtitle = 'Consulta toda la actividad de tu cuenta';
$userName = 'Alonso Gaming';
$userInitials = 'MT';

$periodBalance = 18420.50;
$periodLabel = 'Junio 2025';

$movements = [
    [
        'title' => 'Transferencia recibida',
        'detail' => 'De Jocelyn Saucedo',
        'date' => 'Hoy, 10:42',
        'amount' => 1250.00,
        'type' => 'in',
    ],
    [
        'title' => 'Transferencia enviada',
        'detail' => 'A Gato Azul',
        'date' => 'Ayer, 16:20',
        'amount' => -480.00,
        'type' => 'out',
    ],
    [
        'title' => 'Depósito a cuenta',
        'detail' => 'Ventanilla digital',
        'date' => '12 Jun, 09:15',
        'amount' => 3000.00,
        'type' => 'in',
    ],
    [
        'title' => 'Transferencia enviada',
        'detail' => 'A Eliza Beth',
        'date' => '10 Jun, 13:08',
        'amount' => -875.50,
        'type' => 'out',
    ],
    [
        'title' => 'Depósito a cuenta',
        'detail' => 'Referencia 028491',
        'date' => '08 Jun, 11:32',
        'amount' => 1500.00,
        'type' => 'in',
    ],
];

$formattedBalance = '$' . number_format($periodBalance, 2, '.', ',');
$filters = ['Todos', 'Depósitos', 'Transferencias'];

ob_start();
?>
<div class="container-xxl py-4 px-3 px-sm-4 px-lg-5" style="max-width:1040px;">
  <section class="bb-panel">
    <!-- Encabezado con balance del periodo y filtros -->
    <div class="p-4 p-sm-5 border-bottom d-flex flex-column flex-md-row align-items-md-end justify-content-between gap-4">
      <div>
        <div class="small fw-bold text-secondary">Balance del periodo</div>
        <div class="fw-bolder mt-1" style="font-size:clamp(1.75rem,3.5vw,2.25rem);letter-spacing:-0.04em;color:#183027;">
          <?= htmlspecialchars($formattedBalance, ENT_QUOTES, 'UTF-8') ?>
        </div>
      </div>

      <div class="d-inline-flex flex-wrap gap-1 p-1 rounded-3 align-self-start align-self-md-auto" style="background-color:#eef2ef;" role="group" aria-label="Filtrar movimientos">
        <?php foreach ($filters as $index => $filterItem): ?>
          <?php $isSelected = ($index === 0); ?>
          <a
            href="movements.php"
            class="btn btn-sm rounded-3 px-3 py-2 fw-bolder border-0 <?= $isSelected ? 'bg-white text-dark shadow-sm' : 'text-secondary' ?>"
            style="font-size:0.75rem;"
          >
            <?= htmlspecialchars($filterItem, ENT_QUOTES, 'UTF-8') ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Barra de mes y filtro de fecha -->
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
      <form method="GET" action="#" class="row g-2 align-items-end">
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
    <?php require __DIR__ . '/includes/movement_list.php'; ?>

    <!-- Pie de listado -->
    <div class="p-3 border-top text-center">
      <a href="#" class="small fw-bolder text-decoration-none" style="color:#277a50;">
        Cargar más movimientos
      </a>
    </div>
  </section>
</div>

<script>
  (function () {
    const btn = document.getElementById('toggle-date-filter');
    const box = document.getElementById('date-filter-box');
    if (!btn || !box) return;
    btn.addEventListener('click', () => {
      box.classList.toggle('d-none');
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