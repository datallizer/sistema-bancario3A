<?php

$pageTitle = 'Detalle del cliente — ByteBank';
$headerTitle = 'Detalle del cliente';
$headerSubtitle = 'Información de cuenta y actividad';
$userName = 'Administrador';
$userInitials = 'AD';

$clientDetail = [
    'id' => 2,
    'name' => 'Daniel Hernández',
    'user' => 'daniel.h',
    'since' => 'abril 2024',
    'initials' => 'DH',
    'bg' => '#e7e4fa',
    'status' => 'Cuenta activa',
    'accountNumber' => '0192 8401 7190',
    'balance' => 0.00,
    'phoneMask' => '•••• •• 1624',
];

$movements = [
    [
        'title' => 'Transferencia enviada',
        'detail' => 'A Daniel Hernández',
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
        'detail' => 'A Carlos Mendoza',
        'date' => '10 Jun, 13:08',
        'amount' => -875.50,
        'type' => 'out',
    ],
];

$formattedClientBalance = '$' . number_format((float) $clientDetail['balance'], 2, '.', ',');

ob_start();
?>
<div class="container-xxl py-4 px-3 px-sm-4 px-lg-5" style="max-width:1040px;">
  <a href="admin.php" class="d-inline-flex align-items-center gap-1 small fw-bolder text-secondary text-decoration-none mb-3">
    <i class="bi bi-chevron-left"></i>
    <span>Volver a clientes</span>
  </a>

  <!-- Ficha principal del cliente -->
  <section class="bb-panel mb-4">
    <div style="height:96px;background-color:var(--bb-dark);"></div>
    <div class="px-4 pb-4 px-sm-5 pb-sm-5">
      <div class="d-flex flex-column flex-sm-row align-items-sm-end justify-content-between gap-3" style="margin-top:-40px;">
        <div class="d-flex align-items-end gap-3">
          <span
            class="d-inline-flex align-items-center justify-content-center rounded-4 border border-4 border-white fw-black fs-4 flex-shrink-0"
            style="width:80px;height:80px;background-color:<?= htmlspecialchars($clientDetail['bg'], ENT_QUOTES, 'UTF-8') ?>;color:#3e4660;"
          >
            <?= htmlspecialchars($clientDetail['initials'], ENT_QUOTES, 'UTF-8') ?>
          </span>
          <div class="pb-1 min-w-0">
            <h2 class="fw-black fs-4 mb-1 text-truncate" style="letter-spacing:-0.03em;color:#21362d;">
              <?= htmlspecialchars($clientDetail['name'], ENT_QUOTES, 'UTF-8') ?>
            </h2>
            <div class="text-secondary small text-truncate">
              @<?= htmlspecialchars($clientDetail['user'], ENT_QUOTES, 'UTF-8') ?> · Cliente desde <?= htmlspecialchars($clientDetail['since'], ENT_QUOTES, 'UTF-8') ?>
            </div>
          </div>
        </div>

        <span class="bb-badge-active align-self-start align-self-sm-end">
          <?= htmlspecialchars($clientDetail['status'], ENT_QUOTES, 'UTF-8') ?>
        </span>
      </div>

      <div class="row g-3 mt-4">
        <div class="col-sm-4">
          <div class="p-3 rounded-3" style="background-color:#f5f7f5;">
            <div class="text-secondary fw-bold" style="font-size:0.6875rem;">Número de cuenta</div>
            <div class="fw-bolder small mt-1" style="color:#2d4138;">
              <?= htmlspecialchars($clientDetail['accountNumber'], ENT_QUOTES, 'UTF-8') ?>
            </div>
          </div>
        </div>

        <div class="col-sm-4">
          <div class="p-3 rounded-3" style="background-color:#f5f7f5;">
            <div class="text-secondary fw-bold" style="font-size:0.6875rem;">Saldo disponible</div>
            <div class="fw-bolder small mt-1" style="color:#2d4138;">
              <?= htmlspecialchars($formattedClientBalance, ENT_QUOTES, 'UTF-8') ?>
            </div>
          </div>
        </div>

        <div class="col-sm-4">
          <div class="p-3 rounded-3" style="background-color:#f5f7f5;">
            <div class="text-secondary fw-bold" style="font-size:0.6875rem;">Teléfono</div>
            <div class="fw-bolder small mt-1" style="color:#2d4138;">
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
      <a href="movements.php" class="small fw-bolder text-decoration-none d-inline-flex align-items-center gap-1" style="color:#287b50;font-size:0.75rem;">
        <span>Ver todos</span>
        <i class="bi bi-arrow-right"></i>
      </a>
    </div>
    <?php require __DIR__ . '/includes/movement_list.php'; ?>
  </section>

  <!-- Zona para eliminar cliente -->
  <section class="p-4 rounded-4 border d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3" style="background-color:#fffafa;border-color:#efd8d1!important;">
    <div>
      <h3 class="fw-bolder small mb-1" style="color:#713e32;">Eliminar cliente</h3>
      <p class="mb-0" style="font-size:0.75rem;color:#95685d;">
        Esta cuenta tiene saldo $0.00 y cumple las condiciones para ser eliminada.
      </p>
    </div>

    <form method="POST" action="#" class="flex-shrink-0">
      <button
        type="submit"
        name="delete_client"
        value="1"
        class="btn btn-sm px-3 py-2 fw-bolder rounded-3 d-inline-flex align-items-center gap-2"
        style="border:1px solid #d98973;color:#a14d38;"
      >
        <i class="bi bi-trash"></i>
        <span>Eliminar cliente</span>
      </button>
    </form>
  </section>
</div>
<?php
$appContent = ob_get_clean();
$currentScreen = 'detail';
$isAdmin = true;

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/app_shell.php';
require __DIR__ . '/includes/scripts.php';
?>
