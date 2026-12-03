<?php
$pageTitle = 'Perfil';
$activePage = 'perfil';
require_once __DIR__ . '/partials/head.php';
require_once __DIR__ . '/partials/navbar.php';
?>

<main class="nb-main">
  <div class="nb-topbar d-flex justify-content-between align-items-center">
    <h1 class="h3 fw-bold mb-0" style="letter-spacing: -0.02em;">Perfil</h1>
    <button class="btn rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: #f4f4f5;">
      <i class="bi bi-gear"></i>
    </button>
  </div>

  <div class="p-3 p-lg-4">
    <div class="row g-4 align-items-stretch">
      <!-- Tarjeta izquierda de usuario -->
      <div class="col-lg-5">
        <div class="nb-surface-card h-100 d-flex flex-column justify-content-between align-items-center text-center py-5">
          <div class="mt-2">
            <div class="nb-avatar-lg mx-auto mb-3">
              ME
              <span class="nb-verified-badge"><i class="bi bi-check"></i></span>
            </div>
            <h4 class="fw-bold mb-1">TU</h4>
            <div class="text-muted small mb-3"></div>
            <span class="badge rounded-pill text-dark px-3 py-2" style="background: #d9f99d; font-weight: 600;">
              Cuenta verificada
            </span>
          </div>

          <div class="pt-5 mt-4">
            <div class="fw-bold">novabank</div>
            <small class="text-muted" style="font-size: 0.72rem;">Versión 2.4.1</small>
          </div>
        </div>
      </div>

      <!-- Columna derecha: CLABE y opciones -->
      <div class="col-lg-7">
        <div class="nb-hero-balance mb-4" style="padding: 1.65rem;">
          <div class="text-secondary text-uppercase mb-2" style="font-size: 0.7rem; letter-spacing: 0.06em;">
            Cuenta NovaBank
          </div>
          <div class="text-secondary" style="font-size: 0.75rem;">CLABE</div>
          <div id="clabeNumber" class="fs-4 fw-bold mb-3" style="letter-spacing: 0.03em;">
            646 180 157029834821
          </div>
          <button type="button" id="copyClabeBtn" class="btn w-100 text-white py-2 small fw-semibold" style="background: #27272a; border-radius: 12px;">
            <i class="bi bi-copy me-2"></i>Copiar CLABE
          </button>
        </div>

        <div class="nb-surface-card mb-4">
          <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-3">
              <span class="rounded-3 bg-white d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                <i class="bi bi-person"></i>
              </span>
              <div>
                <div class="fw-bold small">Datos personales</div>
                <small class="text-muted" style="font-size: 0.75rem;">Nombre, correo y teléfono</small>
              </div>
            </div>
            <i class="bi bi-chevron-right text-muted"></i>
          </div>

          <div class="d-flex justify-content-between align-items-center pb-3 mb-3 border-bottom">
            <div class="d-flex align-items-center gap-3">
              <span class="rounded-3 bg-white d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                <i class="bi bi-shield-check"></i>
              </span>
              <div>
                <div class="fw-bold small">Seguridad</div>
                <small class="text-muted" style="font-size: 0.75rem;">Face ID, contraseña y dispositivos</small>
              </div>
            </div>
            <i class="bi bi-chevron-right text-muted"></i>
          </div>

          <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
              <span class="rounded-3 bg-white d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                <i class="bi bi-lock"></i>
              </span>
              <div>
                <div class="fw-bold small">Privacidad</div>
                <small class="text-muted" style="font-size: 0.75rem;">Permisos y uso de datos</small>
              </div>
            </div>
            <i class="bi bi-chevron-right text-muted"></i>
          </div>
        </div>

        <a href="login.php" class="btn btn-outline-danger rounded-4 px-4 py-2 small fw-semibold">
          Cerrar sesión
        </a>
      </div>
    </div>
  </div>
</main>

<?php require_once __DIR__ . '/partials/scripts.php'; ?>