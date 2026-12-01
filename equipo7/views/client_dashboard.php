<?php
$client = $currentClient ?? get_current_client();
$filter = $_GET['filter'] ?? 'all';
?>
<?php if ($view === 'client'): ?>
  <div class="d-flex justify-content-between align-items-center mb-3 gap-2">
    <div>
      <h1 class="h2 fw-bold mb-0 onyx-client-title">Mi Resumen</h1>
      <span class="onyx-muted small d-none d-md-inline">Hola, <?= h((string)$client['name']) ?> · <?= h((string)$client['account']) ?></span>
    </div>
    <a href="index.php?view=movements" class="btn btn-onyx-secondary btn-sm px-3 py-1">Ver todo</a>
  </div>

  <div class="row g-3 g-lg-4 mb-3 mb-lg-4">
    <div class="col-lg-7">
      <div class="onyx-balance-card p-3 p-sm-4 d-flex flex-column justify-content-between">
        <div class="d-flex justify-content-between align-items-center">
          <span class="onyx-muted small">Saldo disponible</span>
          <a href="index.php?view=movements" class="onyx-card-gear" title="Historial y movimientos" aria-label="Historial y movimientos">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
              <circle cx="12" cy="12" r="3"></circle>
              <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
            </svg>
          </a>
        </div>

        <div class="display-5 fw-bold my-2 my-sm-3">$<?= format_money((float)$client['balance']) ?></div>

        <div>
          <div class="small onyx-muted mb-2">
            Cuenta única <strong class="text-white ms-2"><?= h($client['account']) ?></strong>
          </div>
          <div class="pt-2 border-top border-secondary border-opacity-25 d-flex justify-content-between align-items-center small">
            <span class="onyx-muted">CLABE</span>
            <strong class="text-white"><?= h($client['clabe']) ?></strong>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-5">
      <div class="onyx-card p-3 p-sm-4 h-100 d-flex flex-column justify-content-between">
        <div class="d-none d-md-block">
          <div class="onyx-eyebrow">Operaciones</div>
          <h2 class="h5 fw-bold mb-3">Acciones rápidas</h2>
        </div>

        <div class="row g-2">
          <div class="col-4">
            <a href="index.php?view=transfer" class="onyx-quick-btn">
              <div class="onyx-quick-icon" aria-hidden="true">⇄</div>
              <strong class="small">Transferir</strong>
              <span class="onyx-muted d-none d-md-block" style="font-size: 0.7rem;">Enviar fondos</span>
            </a>
          </div>
          <div class="col-4">
            <a href="index.php?view=deposit" class="onyx-quick-btn">
              <div class="onyx-quick-icon" aria-hidden="true">+</div>
              <strong class="small">Depositar</strong>
              <span class="onyx-muted d-none d-md-block" style="font-size: 0.7rem;">Agregar saldo</span>
            </a>
          </div>
          <div class="col-4">
            <a href="index.php?view=movements" class="onyx-quick-btn">
              <div class="onyx-quick-icon" aria-hidden="true">≡</div>
              <strong class="small">Movimientos</strong>
              <span class="onyx-muted d-none d-md-block" style="font-size: 0.7rem;">Ver historial</span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="onyx-card p-3 p-sm-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <div>
        <h2 class="h5 fw-bold mb-0">Movimientos</h2>
      </div>
      <a href="index.php?view=movements" class="small onyx-muted text-decoration-none">Ver todos</a>
    </div>
    <?php render_movement_rows($client['movements'], 3); ?>
  </div>

<?php elseif ($view === 'transfer' || $view === 'deposit'): ?>
  <?php $isDeposit = ($view === 'deposit'); ?>
  <div class="mb-4">
    <div class="onyx-eyebrow mb-1">Operación</div>
    <h1 class="h3 fw-bold mb-1"><?= $isDeposit ? 'Depositar fondos' : 'Nueva transferencia' ?></h1>
    <p class="onyx-muted small mb-0">
      <?= $isDeposit ? 'Agrega saldo a tu cuenta ONYX registrada.' : 'Envía fondos desde tu única cuenta registrada.' ?>
    </p>
  </div>

  <?php if (!empty($errorMsg)): ?>
    <div class="alert alert-danger small"><?= h($errorMsg) ?></div>
  <?php endif; ?>

  <?php if (!empty($successMsg)): ?>
    <div class="alert alert-success small"><?= h($successMsg) ?></div>
  <?php endif; ?>

  <div class="row g-4" style="max-width: 940px;">
    <div class="col-lg-8">
      <form method="POST" action="index.php?view=<?= h($view) ?>" class="onyx-card p-4 d-flex flex-column gap-3">
        <input type="hidden" name="action" value="<?= $isDeposit ? 'deposit' : 'transfer' ?>">

        <?php if (!$isDeposit): ?>
          <div>
            <label class="form-label small fw-semibold">Cuenta o cliente destinatario</label>
            <input type="text" name="recipient" class="form-control onyx-input" placeholder="Cuenta o destinatario" value="<?= h($_POST['recipient'] ?? '') ?>">
          </div>
        <?php endif; ?>

        <div>
          <label class="form-label small fw-semibold">Monto en MXN</label>
          <div class="input-group">
            <span class="input-group-text onyx-input fw-bold">$</span>
            <input type="number" step="0.01" name="amount" class="form-control onyx-input fs-5 fw-bold" placeholder="0.00" value="<?= h($_POST['amount'] ?? '') ?>">
            <span class="input-group-text onyx-input small onyx-muted">MXN</span>
          </div>
          <div class="form-text onyx-muted">Saldo disponible: $<?= format_money((float)$client['balance']) ?></div>
        </div>

        <div>
          <label class="form-label small fw-semibold">Código de seguridad</label>
          <input type="text" name="security_code" class="form-control onyx-input" placeholder="104829" value="<?= h($_POST['security_code'] ?? '') ?>">
        </div>

        <div class="row g-2 pt-2">
          <div class="col-sm-5">
            <a href="index.php?view=client" class="btn btn-onyx-secondary w-100 py-2">Cancelar</a>
          </div>
          <div class="col-sm-7">
            <button type="submit" class="btn btn-onyx-primary w-100 py-2">
              <?= $isDeposit ? 'Confirmar depósito' : 'Transferir fondos' ?>
            </button>
          </div>
        </div>
      </form>
    </div>

    <div class="col-lg-4">
      <div class="onyx-card p-4">
        <div class="onyx-eyebrow">Resumen</div>
        <h3 class="h5 fw-bold mt-1 mb-3"><?= $isDeposit ? 'Validaciones' : 'Tu transferencia' ?></h3>
        <div class="d-flex justify-content-between py-2 border-bottom border-secondary border-opacity-25 small">
          <span class="onyx-muted">Cuenta origen</span>
          <strong><?= h($client['account']) ?></strong>
        </div>
        <div class="d-flex justify-content-between py-2 border-bottom border-secondary border-opacity-25 small">
          <span class="onyx-muted">Monto mínimo</span>
          <strong>Mayor a $0.00</strong>
        </div>
        <div class="d-flex justify-content-between py-2 small">
          <span class="onyx-muted">Seguridad</span>
          <strong>Código obligatorio</strong>
        </div>
        <div class="pt-3 mt-2 border-top border-secondary border-opacity-25 onyx-muted" style="font-size: 0.76rem;">
          Cada operación genera un movimiento verificable en el historial.
        </div>
      </div>
    </div>
  </div>

<?php elseif ($view === 'movements'): ?>
  <div class="d-flex justify-content-between align-items-end mb-4">
    <div>
      <div class="onyx-eyebrow mb-1">Cuenta <?= h($client['account']) ?></div>
      <h1 class="h3 fw-bold mb-1">Movimientos</h1>
      <p class="onyx-muted small mb-0">Historial detallado de depósitos y transferencias.</p>
    </div>
    <a href="index.php?view=client" class="btn btn-onyx-secondary btn-sm px-3 py-2">Regresar</a>
  </div>

  <div class="onyx-card p-4">
    <div class="btn-group mb-3" role="group">
      <a href="index.php?view=movements&filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-light fw-bold' : 'btn-outline-light' ?>">Todos</a>
      <a href="index.php?view=movements&filter=in" class="btn btn-sm <?= $filter === 'in' ? 'btn-light fw-bold' : 'btn-outline-light' ?>">Depósitos</a>
      <a href="index.php?view=movements&filter=out" class="btn btn-sm <?= $filter === 'out' ? 'btn-light fw-bold' : 'btn-outline-light' ?>">Transferencias</a>
    </div>

    <?php
    $filteredMovs = array_values(array_filter($client['movements'], function ($m) use ($filter) {
        return $filter === 'all' || $m['direction'] === $filter;
    }));
    render_movement_rows($filteredMovs, 50);
    ?>
  </div>
<?php endif; ?>