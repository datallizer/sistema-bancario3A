<?php
$isRegister = (($view ?? 'login') === 'register');
$selectedRole = (($_POST['reg_role'] ?? 'client') === 'admin') ? 'admin' : 'client';
$hasAuthImg = file_exists(__DIR__ . '/../assets/img/onyx-auth.jpg');
$adminCodePlaceholder = defined('ADMIN_ACCESS_CODE') ? ADMIN_ACCESS_CODE : 'ONYX-ADM-9482';
?>
<div class="container-fluid p-0">
  <div class="row g-0 min-vh-100">
    <div class="col-lg-5 d-none d-lg-flex flex-column justify-content-between p-5 onyx-brand-panel">
      <?php if ($hasAuthImg): ?>
        <img
          src="assets/img/onyx-auth.jpg"
          alt="ONYX CAPITAL"
          class="onyx-hero-logo"
        >
      <?php endif; ?>

      <div class="onyx-eyebrow">ONYX CAPITAL</div>

      <div class="onyx-auth-copy-bottom">
        <div class="onyx-eyebrow mb-2">ONYX CAPITAL</div>
        <h2 class="h1 fw-bold mb-3">Tu capital, protegido con precisión.</h2>
        <p class="onyx-muted mb-0">Una experiencia bancaria privada, simple y segura para cada movimiento.</p>
      </div>

      <div class="onyx-muted small"><?= $isRegister ? '02 / 02' : '01 / 02' ?></div>
    </div>

    <div class="col-lg-7 d-flex align-items-center justify-content-center p-3 p-md-5 onyx-shell onyx-auth-mobile-stage">
      <div class="w-100 onyx-auth-form-panel" style="max-width: <?= $isRegister ? '580px' : '400px' ?>;">
        <?php if ($isRegister): ?>
          <div class="d-flex d-lg-none justify-content-between align-items-center mb-1 pb-2 border-bottom border-secondary border-opacity-25">
            <span class="onyx-eyebrow">ONYX CAPITAL</span>
            <a href="index.php?view=login" class="btn btn-onyx-secondary btn-sm py-1 px-2">
              ← Iniciar sesión
            </a>
          </div>
        <?php endif; ?>

        <?php if ($hasAuthImg): ?>
          <div class="d-lg-none onyx-auth-mobile-hero-wrap">
            <img src="assets/img/onyx-auth.jpg" alt="ONYX CAPITAL" class="onyx-auth-mobile-hero">
          </div>
        <?php endif; ?>

        <div class="onyx-auth-mobile-body">
          <div class="onyx-eyebrow d-none d-lg-block mb-1"><?= $isRegister ? 'Nueva cuenta' : 'Acceso seguro' ?></div>
          <h1 class="h2 fw-bold mb-1 onyx-auth-mobile-title">
            <?= $isRegister ? 'Crea tu perfil' : 'Bienvenido a <span class="text-white">ONYX CAPITAL</span>' ?>
          </h1>
          <p class="onyx-muted small mb-3 d-none d-lg-block">
            <?= $isRegister
              ? 'Nombre de usuario, contraseña y teléfono son obligatorios.'
              : 'Ingresa tus credenciales para continuar.' ?>
          </p>

          <?php if (!empty($errorMsg)): ?>
            <div class="alert alert-danger py-2 small" role="alert">
              <?= h($errorMsg) ?>
            </div>
          <?php endif; ?>

          <?php if (!empty($successMsg)): ?>
            <div class="alert alert-success py-2 small" role="alert">
              <?= h($successMsg) ?>
            </div>
          <?php endif; ?>

          <?php if ($isRegister): ?>
            <form method="POST" action="index.php?view=register" class="row g-3" novalidate>
              <input type="hidden" name="action" value="register">

              <div class="col-12">
                <div class="btn-group w-100" role="group" aria-label="Tipo de perfil">
                  <input type="radio" class="btn-check" name="reg_role" id="roleClient" value="client" <?= $selectedRole === 'client' ? 'checked' : '' ?>>
                  <label class="btn btn-outline-light btn-sm" for="roleClient">Cliente</label>

                  <input type="radio" class="btn-check" name="reg_role" id="roleAdmin" value="admin" <?= $selectedRole === 'admin' ? 'checked' : '' ?>>
                  <label class="btn btn-outline-light btn-sm" for="roleAdmin">Administrador</label>
                </div>
              </div>

              <div class="col-md-6">
                <label class="form-label small fw-semibold" for="regUsername">Nombre de usuario</label>
                <input type="text" id="regUsername" name="reg_username" class="form-control onyx-input" placeholder="ej. valeria.admin" autocomplete="username" required value="<?= h($_POST['reg_username'] ?? '') ?>">
              </div>

              <div class="col-md-6">
                <label class="form-label small fw-semibold" for="regPhone">Número telefónico</label>
                <input type="tel" id="regPhone" name="reg_phone" class="form-control onyx-input" placeholder="+52 55 2840 1936" autocomplete="tel" required value="<?= h($_POST['reg_phone'] ?? '') ?>">
              </div>

              <div class="col-md-6">
                <label class="form-label small fw-semibold" for="regPassword">Contraseña</label>
                <input type="password" id="regPassword" name="reg_password" class="form-control onyx-input" placeholder="••••••••" autocomplete="new-password" required>
              </div>

              <div class="col-md-6">
                <label class="form-label small fw-semibold" for="regAdminCode">Código de administrador (si aplica)</label>
                <input type="text" id="regAdminCode" name="reg_admin_code" class="form-control onyx-input" placeholder="<?= h($adminCodePlaceholder) ?>" value="<?= h($_POST['reg_admin_code'] ?? '') ?>">
              </div>

              <div class="col-12 pt-2 d-flex flex-column gap-2">
                <button type="submit" class="btn btn-onyx-primary w-100 py-2">Crear cuenta</button>
                <a href="index.php?view=login" class="btn btn-onyx-secondary w-100 py-2">Volver a inicio de sesión</a>
              </div>
            </form>

            <div class="text-center mt-4 small onyx-muted">
              ¿Ya tienes una cuenta? <a href="index.php?view=login" class="text-white">Iniciar sesión</a>
            </div>
          <?php else: ?>
            <form method="POST" action="index.php?view=login" class="d-flex flex-column gap-3" novalidate>
              <input type="hidden" name="action" value="login">

              <div>
                <label class="form-label small fw-semibold d-none d-lg-block" for="loginUsername">Nombre de usuario</label>
                <input type="text" id="loginUsername" name="username" class="form-control onyx-input onyx-auth-field" placeholder="Nombre de usuario" autocomplete="username" required value="<?= h($_POST['username'] ?? '') ?>">
              </div>

              <div>
                <label class="form-label small fw-semibold d-none d-lg-block" for="loginPassword">Contraseña</label>
                <input type="password" id="loginPassword" name="password" class="form-control onyx-input onyx-auth-field" placeholder="Contraseña" autocomplete="current-password" required>
              </div>

              <div>
                <label class="form-label small fw-semibold d-none d-lg-block" for="loginAdminCode">Código de administrador (si aplica)</label>
                <input type="password" id="loginAdminCode" name="login_admin_code" class="form-control onyx-input onyx-auth-field" placeholder="Código de administrador (si aplica)" autocomplete="one-time-code" value="<?= h($_POST['login_admin_code'] ?? '') ?>">
              </div>

              <div class="d-none d-lg-flex justify-content-between align-items-center small">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" name="remember" id="rememberCheck" <?= isset($_POST['remember']) || $_SERVER['REQUEST_METHOD'] !== 'POST' ? 'checked' : '' ?>>
                  <label class="form-check-label onyx-muted" for="rememberCheck">Recordarme</label>
                </div>
                <a href="index.php?view=register" class="text-white">Crear cuenta</a>
              </div>

              <button type="submit" class="btn btn-onyx-primary w-100 py-2 mt-1">Iniciar sesión</button>

              <div class="p-3 rounded-3 onyx-card small onyx-muted mt-2 d-none d-lg-block">
                <strong class="text-white d-block mb-1">Acceso según tu perfil</strong>
                Inicia sesión con tu cuenta registrada de cliente o administrador para acceder a tu portal.
              </div>
            </form>

            <div class="text-center mt-4 small onyx-muted">
              ¿Aún no tienes una cuenta? <a href="index.php?view=register" class="text-white">Crear cuenta</a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>