<?php
$pageTitle = 'Abrir cuenta';
require_once __DIR__ . '/partials/head.php';
?>

<div class="container-fluid p-3 p-lg-4 min-vh-100 d-flex align-items-center">
  <div class="row g-0 w-100 align-items-stretch">
    <div class="col-lg-6 d-none d-lg-flex flex-column justify-content-between p-4 p-xl-5 nb-login-dark-panel">
      <div class="nb-ring nb-login-ring-1"></div>
      <div class="nb-ring nb-login-ring-2"></div>
      <div class="nb-login-lime-core"></div>

      <div class="position-relative" style="z-index: 2;">
        <a href="index.php" class="btn rounded-circle text-white d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: rgba(255,255,255,0.12);">
          <i class="bi bi-chevron-left"></i>
        </a>
      </div>

      <div class="position-relative" style="z-index: 2;">
        <h2 class="text-white fw-bold mb-0" style="font-size: 2.35rem; letter-spacing: -0.03em;">
          Abre tu cuenta en minutos.
        </h2>
      </div>
    </div>

    <div class="col-lg-6 d-flex flex-column justify-content-between px-3 px-sm-5 py-4">
      <div class="d-lg-none">
        <a href="index.php" class="btn rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: #f4f4f5;">
          <i class="bi bi-chevron-left text-dark"></i>
        </a>
      </div>

      <div class="mx-auto w-100 my-auto py-3" style="max-width: 390px;">
        <div class="d-inline-flex align-items-center justify-content-center bg-black text-white fw-bold mb-4" style="width: 48px; height: 48px; border-radius: 14px; font-size: 1.25rem;">
          nb
        </div>

        <h1 class="fw-bold mb-1" style="font-size: 1.9rem; letter-spacing: -0.03em;">Crea tu cuenta</h1>
        <p class="text-muted small mb-4">Sin anualidad y con tarjeta virtual inmediata.</p>

        <div id="registerAlert" class="alert d-none rounded-4 small py-2"></div>

        <form id="registerForm">
          <div class="mb-3">
            <label for="regUsername" class="form-label small fw-bold mb-1">Nombre de usuario</label>
            <input type="text" id="regUsername" class="form-control nb-input" placeholder="mariana_rios" required>
          </div>
          <div class="mb-3">
            <label for="regPhone" class="form-label small fw-bold mb-1">Teléfono celular</label>
            <input type="tel" id="regPhone" class="form-control nb-input" placeholder="4491234567" required>
          </div>
          <div class="mb-3">
            <label for="regPassword" class="form-label small fw-bold mb-1">Contraseña</label>
            <input type="password" id="regPassword" class="form-control nb-input" placeholder="Mínimo 6 caracteres" required>
          </div>
          <div class="mb-4">
            <label for="regAdminCode" class="form-label small fw-bold mb-1">Código de administrador (opcional)</label>
            <input type="text" id="regAdminCode" class="form-control nb-input" placeholder="Dejar vacío para cliente">
          </div>

          <button type="submit" class="btn btn-nb-black w-100 py-3">
            Crear cuenta
          </button>
        </form>
      </div>

      <p class="text-center text-muted mb-0" style="font-size: 0.8rem;">
        ¿Ya tienes cuenta? <a href="login.php" class="text-dark fw-bold text-decoration-none">Inicia sesión</a>
      </p>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/partials/scripts.php'; ?>
