<?php
// Consume $clients desde el controlador/backend (con respaldo temporal si aún se prueba en sesión)
$clientList = $clients ?? ($_SESSION['clients'] ?? []);

$search = trim($_GET['q'] ?? '');
$selectedId = (string)($_GET['client_id'] ?? ($clientList[1]['id'] ?? ($clientList[0]['id'] ?? '')));
$detailClient = $clientList[0] ?? null;

foreach ($clientList as $c) {
    if ((string)$c['id'] === $selectedId) {
        $detailClient = $c;
        break;
    }
}

$totalBalance = array_reduce($clientList, fn($sum, $c) => $sum + (float)($c['balance'] ?? 0), 0.0);
$zeroBalanceCount = count(array_filter($clientList, fn($c) => round((float)($c['balance'] ?? 0), 2) === 0.0));
?>

<?php if ($view === 'admin'): ?>
  <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end mb-4 gap-3">
    <div>
      <div class="onyx-eyebrow mb-1">Administración</div>
      <h1 class="h3 fw-bold mb-1">Directorio de clientes</h1>
      <p class="onyx-muted small mb-0">Consulta perfiles, cuentas y movimientos con acceso controlado.</p>
    </div>
    <a href="index.php?view=register" class="btn btn-onyx-primary btn-sm px-3 py-2">+ Nuevo cliente</a>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-md-4">
      <div class="onyx-card p-3">
        <div class="onyx-muted small">Clientes registrados</div>
        <div class="fs-4 fw-bold my-1"><?= count($clientList) ?></div>
        <div class="onyx-muted" style="font-size: 0.75rem;">Cuentas activas en sistema</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="onyx-card p-3">
        <div class="onyx-muted small">Saldo administrado</div>
        <div class="fs-4 fw-bold my-1">$<?= format_money($totalBalance) ?></div>
        <div class="onyx-muted" style="font-size: 0.75rem;">Consistencia verificada</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="onyx-card p-3">
        <div class="onyx-muted small">Cuentas en $0.00</div>
        <div class="fs-4 fw-bold my-1"><?= $zeroBalanceCount ?></div>
        <div class="onyx-muted" style="font-size: 0.75rem;">Elegibles para eliminar</div>
      </div>
    </div>
  </div>

  <?php if (!empty($noticeMsg)): ?>
    <div class="alert alert-info small"><?= h($noticeMsg) ?></div>
  <?php endif; ?>

  <div class="onyx-card p-4">
    <form method="GET" action="index.php" class="mb-3" style="max-width: 360px;">
      <input type="hidden" name="view" value="admin">
      <input type="text" name="q" class="form-control onyx-input form-control-sm" placeholder="Buscar por nombre, cuenta o teléfono" value="<?= h($search) ?>">
    </form>

    <div class="table-responsive">
      <table class="table table-dark table-borderless align-middle mb-0 small">
        <thead class="border-bottom border-secondary border-opacity-25 onyx-muted">
          <tr>
            <th>Cliente</th>
            <th>Cuenta única</th>
            <th>Saldo</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($clientList)): ?>
            <tr>
              <td colspan="4" class="text-center onyx-muted py-4">No hay clientes registrados.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($clientList as $c): ?>
              <?php
              if ($search !== '') {
                  $haystack = strtolower(($c['name'] ?? '') . ' ' . ($c['phone'] ?? '') . ' ' . ($c['account'] ?? ''));
                  if (strpos($haystack, strtolower($search)) === false) {
                      continue;
                  }
              }
              $canDelete = (round((float)($c['balance'] ?? 0), 2) === 0.0);
              ?>
              <tr class="border-bottom border-secondary border-opacity-25">
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <span class="onyx-avatar"><?= h($c['initials'] ?? strtoupper(substr((string)($c['name'] ?? 'CL'), 0, 2))) ?></span>
                    <div>
                      <div class="fw-semibold"><?= h($c['name'] ?? '') ?></div>
                      <div class="onyx-muted" style="font-size: 0.75rem;"><?= h($c['phone'] ?? '') ?></div>
                    </div>
                  </div>
                </td>
                <td><?= h($c['account'] ?? '') ?></td>
                <td class="fw-bold">$<?= format_money((float)($c['balance'] ?? 0)) ?></td>
                <td>
                  <div class="d-flex gap-2">
                    <a href="index.php?view=detail&client_id=<?= urlencode((string)$c['id']) ?>" class="btn btn-onyx-secondary btn-sm py-1 px-2">Detalle</a>
                    <form method="POST" action="index.php?view=admin" class="d-inline">
                      <input type="hidden" name="action" value="delete_client">
                      <input type="hidden" name="client_id" value="<?= h((string)$c['id']) ?>">
                      <button type="submit" class="btn btn-danger btn-sm py-1 px-2" <?= $canDelete ? '' : 'disabled' ?>>
                        Eliminar
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <div class="pt-3 mt-2 onyx-muted small">
      i   La eliminación solo se habilita cuando el saldo es exactamente $0.00.
    </div>
  </div>

<?php elseif ($view === 'detail'): ?>
  <div class="d-flex justify-content-between align-items-center mb-4">
    <div>
      <div class="onyx-eyebrow mb-1">Directorio de clientes</div>
      <h1 class="h3 fw-bold mb-1">Detalle del cliente</h1>
      <p class="onyx-muted small mb-0">Información y actividad de la cuenta seleccionada.</p>
    </div>
    <a href="index.php?view=admin" class="btn btn-onyx-secondary btn-sm px-3 py-2">← Regresar</a>
  </div>

  <?php if (!$detailClient): ?>
    <div class="onyx-card p-4">
      <p class="onyx-muted small mb-0">No se encontró información de cliente para mostrar.</p>
    </div>
  <?php else: ?>
    <?php $canDeleteDetail = (round((float)($detailClient['balance'] ?? 0), 2) === 0.0); ?>
    <div class="onyx-card p-4 mb-4">
      <div class="d-flex align-items-center gap-3 mb-4">
        <div class="onyx-avatar" style="width: 56px; height: 56px; font-size: 1rem;">
          <?= h($detailClient['initials'] ?? strtoupper(substr((string)($detailClient['name'] ?? 'CL'), 0, 2))) ?>
        </div>
        <div>
          <div style="color: #75bca4;" class="small">● Cliente activo</div>
          <h2 class="h4 fw-bold mb-0"><?= h($detailClient['name'] ?? '') ?></h2>
          <div class="onyx-muted small">Cliente desde <?= h($detailClient['member_since'] ?? '') ?></div>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-sm-6 col-md-3">
          <div class="p-3 rounded-3 onyx-input">
            <div class="onyx-muted small">Nombre de usuario</div>
            <strong class="small"><?= h($detailClient['username'] ?? '') ?></strong>
          </div>
        </div>
        <div class="col-sm-6 col-md-3">
          <div class="p-3 rounded-3 onyx-input">
            <div class="onyx-muted small">Número telefónico</div>
            <strong class="small"><?= h($detailClient['phone'] ?? '') ?></strong>
          </div>
        </div>
        <div class="col-sm-6 col-md-3">
          <div class="p-3 rounded-3 onyx-input">
            <div class="onyx-muted small">Cuenta única</div>
            <strong class="small"><?= h($detailClient['account'] ?? '') ?></strong>
          </div>
        </div>
        <div class="col-sm-6 col-md-3">
          <div class="p-3 rounded-3 onyx-input">
            <div class="onyx-muted small">Saldo actual</div>
            <strong class="small">$<?= format_money((float)($detailClient['balance'] ?? 0)) ?></strong>
          </div>
        </div>
      </div>

      <div class="d-flex flex-wrap gap-2">
        <form method="POST" action="index.php?view=admin" class="d-inline">
          <input type="hidden" name="action" value="delete_client">
          <input type="hidden" name="client_id" value="<?= h((string)$detailClient['id']) ?>">
          <button type="submit" class="btn btn-danger btn-sm px-3 py-2" <?= $canDeleteDetail ? '' : 'disabled' ?>>
            Eliminar cliente
          </button>
        </form>
        <a href="index.php?view=admin" class="btn btn-onyx-secondary btn-sm px-3 py-2">Volver al directorio</a>
      </div>
    </div>

    <div class="onyx-card p-4">
      <div class="onyx-eyebrow">Actividad reciente</div>
      <h3 class="h5 fw-bold mb-3">Movimientos de la cuenta</h3>
      <?php render_movement_rows($detailClient['movements'] ?? [], 20); ?>
    </div>
  <?php endif; ?>
<?php endif; ?>