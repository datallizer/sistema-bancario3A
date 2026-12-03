<?php
session_start();
if (isset($_SESSION['user'])) {
    header('Location: dashboard.php');
    exit;
}
$pageTitle = 'Iniciar sesión';
require_once __DIR__ . '/partials/head.php';
?>

<div class="container-fluid p-3 p-lg-4 min-vh-100 d-flex align-items-center">
  <div class="row g-0 w-100 align-items-stretch">
    
    <!-- Panel Izquierdo Oscuro (Escritorio) -->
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
          Tu banca, siempre contigo.
        </h2>
      </div>
    </div>

    <!-- Panel Derecho: Formulario -->
    <div class="col-lg-6 d-flex flex-column justify-content-between px-3 px-sm-5 py-4">
      <div class="d-lg-none">
        <a href="index.php" class="btn rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: #f4f4f5;">
          <i class="bi bi-chevron-left text-dark"></i>
        </a>
      </div>

      <div class="mx-auto w-100 my-auto py-4" style="max-width: 390px;">
        <div class="d-inline-flex align-items-center justify-content-center bg-black text-white fw-bold mb-4" style="width: 48px; height: 48px; border-radius: 14px; font-size: 1.25rem;">
          nb
        </div>

        <h1 class="fw-bold mb-1" style="font-size: 2rem; letter-spacing: -0.03em;">Qué gusto verte</h1>
        <p class="text-muted small mb-4">Ingresa tus datos para continuar.</p>

        <div id="loginAlert" class="alert alert-danger d-none rounded-4 small py-2"></div>

        <form id="loginForm">
          <div class="mb-3">
            <label for="loginUser" class="form-label small fw-bold mb-1">Usuario</label>
            <input type="text" id="loginUser" class="form-control nb-input" placeholder="Tu nombre de usuario" required>
          </div>

          <div class="mb-2">
            <label for="loginPass" class="form-label small fw-bold mb-1">Contraseña</label>
            <div class="position-relative">
              <input type="password" id="loginPass" class="form-control nb-input pe-5" placeholder="••••••••••••" required>
              <button type="button" id="toggleLoginPass" class="btn border-0 bg-transparent text-muted position-absolute top-50 end-0 translate-middle-y pe-3">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>

          <div class="text-end mb-4">
            <a href="#" class="text-muted text-decoration-none" style="font-size: 0.78rem;">¿Olvidaste tu contraseña?</a>
          </div>

          <button type="submit" class="btn btn-nb-black w-100 py-3">
            Iniciar sesión
          </button>
        </form>
      </div>

      <p class="text-center text-muted mb-0" style="font-size: 0.8rem;">
        ¿Aún no tienes cuenta? <a href="registro.php" class="text-dark fw-bold text-decoration-none">Ábrela en minutos</a>
      </p>
    </div>

  </div>
</div>

<?php require_once __DIR__ . '/partials/scripts.php'; ?>
