<?php
if (!isset($activePage)) {
  $activePage = 'dashboard';
}
?>
<!-- Sidebar Escritorio -->
<aside class="nb-sidebar d-none d-lg-flex flex-column justify-content-between p-4">
  <div>
    <a href="dashboard.php" class="nb-wordmark fs-4 d-block">novabank<span class="nb-dot">.</span></a>
    <small class="text-muted d-block mb-4" style="font-size: 0.78rem;">Banca digital</small>

    <div class="text-uppercase text-muted fw-bold mb-2 px-2" style="font-size: 0.68rem; letter-spacing: 0.06em;">
      Menú principal
    </div>

    <nav class="d-flex flex-column gap-1">
      <a href="dashboard.php" class="nb-nav-item <?= $activePage === 'dashboard' ? 'active' : '' ?>">
        <i class="bi bi-house-door"></i> Inicio
      </a>
      <a href="tarjetas.php" class="nb-nav-item <?= $activePage === 'tarjetas' ? 'active' : '' ?>">
        <i class="bi bi-credit-card"></i> Tarjetas
      </a>
      <a href="actividad.php" class="nb-nav-item <?= $activePage === 'actividad' ? 'active' : '' ?>">
        <i class="bi bi-bar-chart-line"></i> Actividad
      </a>
      <a href="metas.php" class="nb-nav-item <?= $activePage === 'metas' ? 'active' : '' ?>">
        <i class="bi bi-bullseye"></i> Metas
      </a>
      <a href="perfil.php" class="nb-nav-item <?= $activePage === 'perfil' ? 'active' : '' ?>">
        <i class="bi bi-person"></i> Perfil
      </a>
    </nav>
  </div>

  <div>
    <div class="nb-help-box mb-3">
      <div class="nb-help-icon mb-2">
        <i class="bi bi-shield-check"></i>
      </div>
      <div class="fw-bold small">¿Necesitas ayuda?</div>
      <div class="text-muted mb-2" style="font-size: 0.75rem;">Estamos para ti 24/7</div>
      <a href="perfil.php" class="text-dark fw-semibold" style="font-size: 0.78rem;">Contactar soporte</a>
    </div>

    <div class="border-top pt-3 d-flex align-items-center justify-content-between">
      <a href="perfil.php" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
        <span class="rounded-3 fw-bold d-inline-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background: #ecfccb; font-size: 0.8rem;">MR</span>
        <div>
          <div class="fw-bold" style="font-size: 0.82rem; line-height: 1.1;">Mariana Ríos</div>
          <small class="text-muted" style="font-size: 0.7rem;">Cuenta personal</small>
        </div>
      </a>
      <a href="perfil.php" class="text-muted text-decoration-none"><i class="bi bi-three-dots"></i></a>
    </div>
  </div>
</aside>

<!-- Header Superior Móvil -->
<header class="d-flex d-lg-none justify-content-between align-items-center px-3 py-3 border-bottom bg-white sticky-top">
  <a href="dashboard.php" class="nb-wordmark fs-5">novabank<span class="nb-dot">.</span></a>
  <a href="perfil.php" class="rounded-3 fw-bold text-dark text-decoration-none d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: #ecfccb; font-size: 0.78rem;">MR</a>
</header>

<!-- Barra Inferior Móvil -->
<nav class="nb-mobile-nav d-flex d-lg-none justify-content-around py-2">
  <a href="dashboard.php" class="text-center <?= $activePage === 'dashboard' ? 'active' : '' ?>">
    <i class="bi bi-house-door d-block fs-5"></i>Inicio
  </a>
  <a href="tarjetas.php" class="text-center <?= $activePage === 'tarjetas' ? 'active' : '' ?>">
    <i class="bi bi-credit-card d-block fs-5"></i>Tarjetas
  </a>
  <a href="actividad.php" class="text-center <?= $activePage === 'actividad' ? 'active' : '' ?>">
    <i class="bi bi-bar-chart-line d-block fs-5"></i>Actividad
  </a>
  <a href="metas.php" class="text-center <?= $activePage === 'metas' ? 'active' : '' ?>">
    <i class="bi bi-bullseye d-block fs-5"></i>Metas
  </a>
  <a href="perfil.php" class="text-center <?= $activePage === 'perfil' ? 'active' : '' ?>">
    <i class="bi bi-person d-block fs-5"></i>Perfil
  </a>
</nav>