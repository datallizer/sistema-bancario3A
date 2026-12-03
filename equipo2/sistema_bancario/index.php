<?php
$pageTitle = 'Tu dinero, más simple';
require_once __DIR__ . '/partials/head.php';
?>

<div class="container-fluid px-4 px-lg-5 py-4 min-vh-100 d-flex flex-column justify-content-between">
  <!-- Marca arriba en escritorio -->
  <div class="d-none d-lg-block pt-2">
    <a href="index.php" class="nb-wordmark fs-4">novabank<span class="nb-dot">.</span></a>
  </div>

  <div class="row align-items-center g-4 my-auto">
    <!-- Arte de órbitas arriba en móvil -->
    <div class="col-12 d-lg-none">
      <div class="position-relative mx-auto" style="height: 250px; max-width: 320px;">
        <div class="nb-orbit-stage">
          <div class="nb-ring" style="width: 240px; height: 240px; border: 1px solid rgba(0,0,0,0.06);"></div>
          <div class="nb-ring" style="width: 165px; height: 165px; border: 1px solid rgba(0,0,0,0.07);"></div>
          <div class="nb-lime-orbit-node" style="top: 66%; right: 26%;"></div>
          <div class="nb-hub-black" style="width: 84px; height: 84px; font-size: 1.5rem;">nb</div>
        </div>
      </div>
      <div class="text-center mb-2">
        <span class="nb-wordmark fs-4">novabank<span class="nb-dot">.</span></span>
      </div>
    </div>

    <!-- Columna Izquierda: Texto y CTA -->
    <div class="col-lg-6 text-center text-lg-start ps-lg-4">
      <h1 class="display-4 fw-bold mb-3" style="letter-spacing: -0.03em; font-weight: 800;">
        Tu dinero, más<br class="d-none d-lg-inline"> simple.
      </h1>
      <p class="text-muted fs-6 mb-4 mx-auto mx-lg-0" style="max-width: 430px;">
        Una cuenta que se mueve a tu ritmo. Sin comisiones ocultas, sin complicaciones.
      </p>

      <div class="d-grid d-sm-flex justify-content-center justify-content-lg-start gap-3 mb-3">
        <a href="registro.php" class="btn btn-nb-black px-4">
          Abrir cuenta <i class="bi bi-arrow-up-right ms-1"></i>
        </a>
        <a href="login.php" class="btn btn-nb-white px-4">
          Iniciar sesión
        </a>
      </div>

      <p class="text-muted mb-0" style="font-size: 0.72rem;">
        Al continuar aceptas nuestros Términos y Aviso de privacidad.
      </p>
    </div>

    <!-- Columna Derecha Escritorio: Panel con órbitas estáticas -->
    <div class="col-lg-6 d-none d-lg-block">
      <div class="nb-surface-card" style="height: 580px; border-radius: 32px;">
        <div class="nb-orbit-stage">
          <div class="nb-ring nb-ring-light-1"></div>
          <div class="nb-ring nb-ring-light-2"></div>
          <div class="nb-black-orbit-node"></div>
          <div class="nb-lime-orbit-node"></div>
          <div class="nb-hub-black">nb</div>
        </div>
      </div>
    </div>
  </div>

  <div class="d-none d-lg-block"></div>
</div>

<?php require_once __DIR__ . '/partials/scripts.php'; ?>