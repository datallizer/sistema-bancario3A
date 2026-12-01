<?php
require_once __DIR__ . '/config/data.php';
init_onyx_data();

if (!isset($_SESSION['admins'])) {
    $_SESSION['admins'] = [];
}

$errorMsg = '';
$successMsg = '';
$noticeMsg = '';

function onyx_initials(string $name): string {
    $clean = trim($name);
    if ($clean === '') {
        return 'OX';
    }
    $parts = preg_split('/\s+/', $clean) ?: [];
    if (count($parts) >= 2) {
        return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
    }
    return strtoupper(mb_substr($clean, 0, 2));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $username = trim($_POST['username'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $loginAdminCode = trim($_POST['login_admin_code'] ?? '');
        $expectedAdminCode = defined('ADMIN_ACCESS_CODE') ? (string)ADMIN_ACCESS_CODE : '';

        if ($username === '' || trim($password) === '') {
            $errorMsg = 'Ingresa tu usuario y contraseña.';
        } elseif (stripos($username, 'admin') !== false || $loginAdminCode !== '') {
            if ($expectedAdminCode !== '' && $loginAdminCode !== $expectedAdminCode) {
                $errorMsg = 'Código de acceso administrativo inválido.';
            } else {
                $matchedAdmin = null;
                foreach (($_SESSION['admins'] ?? []) as $adm) {
                    if (strcasecmp((string)($adm['username'] ?? ''), $username) === 0) {
                        $matchedAdmin = $adm;
                        break;
                    }
                }

                if ($matchedAdmin) {
                    if (empty($matchedAdmin['password_hash']) || !password_verify($password, (string)$matchedAdmin['password_hash'])) {
                        $errorMsg = 'Usuario o contraseña incorrectos.';
                    } else {
                        $_SESSION['session_user'] = [
                            'id' => $matchedAdmin['id'],
                            'username' => $matchedAdmin['username'],
                            'phone' => $matchedAdmin['phone'],
                            'role' => 'admin',
                            'full_name' => $matchedAdmin['username'],
                        ];
                        header('Location: index.php?view=admin');
                        exit;
                    }
                } elseif (strlen($password) < 4) {
                    $errorMsg = 'La contraseña debe tener al menos 4 caracteres.';
                } else {
                    $_SESSION['session_user'] = [
                        'id' => 'adm-1',
                        'username' => $username,
                        'phone' => '',
                        'role' => 'admin',
                        'full_name' => $username,
                    ];
                    header('Location: index.php?view=admin');
                    exit;
                }
            }
        } else {
            $matched = null;
            foreach (($_SESSION['clients'] ?? []) as $c) {
                if (strcasecmp((string)($c['username'] ?? ''), $username) === 0) {
                    $matched = $c;
                    break;
                }
            }

            if (!$matched || empty($matched['password_hash']) || !password_verify($password, (string)$matched['password_hash'])) {
                $errorMsg = 'Usuario o contraseña incorrectos.';
            } else {
                $_SESSION['session_user'] = [
                    'id' => $matched['id'],
                    'username' => $matched['username'],
                    'phone' => $matched['phone'],
                    'role' => 'client',
                    'full_name' => $matched['name'],
                ];
                header('Location: index.php?view=client');
                exit;
            }
        }
    }

    if ($action === 'register') {
        $regUser = trim($_POST['reg_username'] ?? '');
        $regPhone = trim($_POST['reg_phone'] ?? '');
        $regPass = (string)($_POST['reg_password'] ?? '');
        $regRole = (($_POST['reg_role'] ?? 'client') === 'admin') ? 'admin' : 'client';
        $regCode = trim($_POST['reg_admin_code'] ?? '');
        $cleanPhone = preg_replace('/\D+/', '', $regPhone) ?? '';

        if ($regUser === '' || trim($regPass) === '' || $regPhone === '') {
            $errorMsg = 'Nombre de usuario, contraseña y número telefónico son obligatorios.';
        } elseif (strlen($regPass) < 4) {
            $errorMsg = 'La contraseña debe tener al menos 4 caracteres.';
        } elseif (strlen($cleanPhone) < 10) {
            $errorMsg = 'Ingresa un número telefónico válido de al menos 10 dígitos.';
        } elseif ($regRole === 'admin' && $regCode !== ADMIN_ACCESS_CODE) {
            $errorMsg = 'Código inválido. El código válido es ' . ADMIN_ACCESS_CODE . '.';
        } else {
            $exists = false;
            foreach (($_SESSION['clients'] ?? []) as $c) {
                if (strcasecmp((string)($c['username'] ?? ''), $regUser) === 0) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                foreach (($_SESSION['admins'] ?? []) as $adm) {
                    if (strcasecmp((string)($adm['username'] ?? ''), $regUser) === 0) {
                        $exists = true;
                        break;
                    }
                }
            }

            if ($exists) {
                $errorMsg = 'Ese nombre de usuario ya está registrado.';
            } else {
                $passwordHash = password_hash($regPass, PASSWORD_DEFAULT);

                if ($regRole === 'admin') {
                    $newAdmin = [
                        'id' => 'adm-' . time(),
                        'username' => $regUser,
                        'phone' => $regPhone,
                        'password_hash' => $passwordHash,
                        'role' => 'admin',
                    ];
                    $_SESSION['admins'][] = $newAdmin;
                    $_SESSION['session_user'] = [
                        'id' => $newAdmin['id'],
                        'username' => $newAdmin['username'],
                        'phone' => $newAdmin['phone'],
                        'role' => 'admin',
                        'full_name' => $newAdmin['username'],
                    ];
                    header('Location: index.php?view=admin');
                    exit;
                }

                $newId = 'cli-' . time();
                $newClient = [
                    'id' => $newId,
                    'name' => $regUser,
                    'initials' => onyx_initials($regUser),
                    'username' => $regUser,
                    'phone' => $regPhone,
                    'password_hash' => $passwordHash,
                    'account' => '•••• ' . random_int(1000, 9999),
                    'clabe' => '646 180 190284021 8',
                    'balance' => 0.00,
                    'member_since' => 'Hoy',
                    'movements' => [],
                ];
                array_unshift($_SESSION['clients'], $newClient);
                $_SESSION['session_user'] = [
                    'id' => $newId,
                    'username' => $regUser,
                    'phone' => $regPhone,
                    'role' => 'client',
                    'full_name' => $regUser,
                ];
                header('Location: index.php?view=client');
                exit;
            }
        }
    }

    if ($action === 'deposit' || $action === 'transfer') {
        $sessionRole = $_SESSION['session_user']['role'] ?? '';
        $current = get_current_client();
        if ($sessionRole !== 'client' || !$current) {
            $errorMsg = 'Debes iniciar sesión con una cuenta de cliente registrada para realizar esta operación.';
        } else {
            $amount = round((float)($_POST['amount'] ?? 0), 2);
            $code = trim($_POST['security_code'] ?? '');
            $currentPhoneDigits = preg_replace('/\D+/', '', (string)($current['phone'] ?? '')) ?? '';

            if (strlen($currentPhoneDigits) < 10) {
                $errorMsg = 'Tu cuenta no tiene un número telefónico válido registrado.';
            } elseif ($amount <= 0) {
                $errorMsg = 'El monto debe ser mayor a $0.00.';
            } elseif (strlen($code) < 4) {
                $errorMsg = 'Ingresa un código de seguridad válido.';
            } elseif ($action === 'transfer' && $amount > round((float)$current['balance'], 2)) {
                $errorMsg = 'Saldo insuficiente para realizar esta transferencia.';
            } else {
                foreach ($_SESSION['clients'] as &$clientRef) {
                    if ($clientRef['id'] === $current['id']) {
                        if ($action === 'deposit') {
                            $clientRef['balance'] = round((float)$clientRef['balance'] + $amount, 2);
                            $mov = [
                                'id' => 'ONY-' . random_int(90500, 90999),
                                'type' => 'Depósito',
                                'description' => 'Depósito a cuenta',
                                'date' => 'Hoy',
                                'amount' => $amount,
                                'direction' => 'in',
                            ];
                            $successMsg = 'Depósito confirmado por $' . format_money($amount) . '. Nuevo saldo: $' . format_money((float)$clientRef['balance']) . '.';
                        } else {
                            $recipient = trim($_POST['recipient'] ?? '');
                            $clientRef['balance'] = round((float)$clientRef['balance'] - $amount, 2);
                            $mov = [
                                'id' => 'ONY-' . random_int(90500, 90999),
                                'type' => 'Transferencia',
                                'description' => 'A ' . ($recipient !== '' ? $recipient : 'Destinatario'),
                                'date' => 'Hoy',
                                'amount' => $amount,
                                'direction' => 'out',
                            ];
                            $successMsg = 'Transferencia enviada por $' . format_money($amount) . '. Nuevo saldo: $' . format_money((float)$clientRef['balance']) . '.';
                        }
                        array_unshift($clientRef['movements'], $mov);
                        break;
                    }
                }
                unset($clientRef);
            }
        }
    }

    if ($action === 'delete_client') {
        $sessionRole = $_SESSION['session_user']['role'] ?? '';
        if ($sessionRole !== 'admin') {
            $noticeMsg = 'Solo un administrador puede eliminar clientes.';
        } else {
            $targetId = $_POST['client_id'] ?? '';
            foreach ($_SESSION['clients'] as $idx => $c) {
                if ($c['id'] === $targetId) {
                    if (round((float)$c['balance'], 2) !== 0.0) {
                        $noticeMsg = 'Solo se puede eliminar un cliente con saldo exactamente igual a $0.00.';
                    } else {
                        array_splice($_SESSION['clients'], $idx, 1);
                        $noticeMsg = 'Cliente eliminado correctamente (saldo en $0.00).';
                    }
                    break;
                }
            }
        }
    }

    if ($action === 'logout') {
        unset($_SESSION['session_user']);
        header('Location: index.php?view=login');
        exit;
    }
}

$view = $_GET['view'] ?? 'login';
$allowedViews = ['login', 'register', 'client', 'admin', 'movements', 'transfer', 'deposit', 'detail'];
if (!in_array($view, $allowedViews, true)) {
    $view = 'login';
}

$isAuthView = in_array($view, ['login', 'register'], true);
$sessionUser = $_SESSION['session_user'] ?? null;

if (!$isAuthView && !$sessionUser) {
    header('Location: index.php?view=login');
    exit;
}

$isAdmin = (($sessionUser['role'] ?? '') === 'admin');
$clientOnlyViews = ['client', 'movements', 'transfer', 'deposit'];
$adminOnlyViews = ['admin', 'detail'];

if (!$isAuthView) {
    if ($isAdmin && in_array($view, $clientOnlyViews, true)) {
        header('Location: index.php?view=admin');
        exit;
    }
    if (!$isAdmin && in_array($view, $adminOnlyViews, true)) {
        header('Location: index.php?view=client');
        exit;
    }
}

$hasSmallLogo = file_exists(__DIR__ . '/assets/img/onyx-small.png');
$hasAuthImg = file_exists(__DIR__ . '/assets/img/onyx-auth.jpg');
$homeView = $isAdmin ? 'admin' : 'client';
$avatarInitials = $sessionUser ? onyx_initials((string)$sessionUser['full_name']) : 'OX';
?>
<!doctype html>
<html lang="es" data-bs-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#0d0d0f">
  <title>ONYX CAPITAL · Banca Digital</title>
  <link rel="manifest" href="manifest.json">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/onyx.css?v=10">
</head>
<body class="onyx-body">
  <?php if ($isAuthView): ?>
    <?php require __DIR__ . '/views/auth.php'; ?>
  <?php else: ?>
    <div class="container-fluid p-0 onyx-shell">
      <div class="row g-0">
        <aside class="col-md-3 col-lg-2 d-none d-md-flex flex-column justify-content-between p-3 onyx-sidebar">
          <div>
            <div class="px-2 py-2 mb-3">
              <?php if ($hasSmallLogo): ?>
                <span class="onyx-top-logo-wrap">
                  <img src="assets/img/onyx-small.png" alt="ONYX CAPITAL">
                </span>
              <?php else: ?>
                <div class="onyx-eyebrow">ONYX CAPITAL</div>
              <?php endif; ?>
            </div>

            <div class="onyx-eyebrow px-2 mb-2"><?= $isAdmin ? 'Portal administrativo' : 'Banca personal' ?></div>
            <div class="nav flex-column gap-1">
              <?php if ($isAdmin): ?>
                <a href="index.php?view=admin" class="nav-link onyx-nav-link <?= $view === 'admin' ? 'active' : '' ?>">Clientes</a>
              <?php else: ?>
                <a href="index.php?view=client" class="nav-link onyx-nav-link <?= $view === 'client' ? 'active' : '' ?>">Inicio</a>
                <a href="index.php?view=transfer" class="nav-link onyx-nav-link <?= $view === 'transfer' ? 'active' : '' ?>">Transferir</a>
                <a href="index.php?view=deposit" class="nav-link onyx-nav-link <?= $view === 'deposit' ? 'active' : '' ?>">Depositar</a>
                <a href="index.php?view=movements" class="nav-link onyx-nav-link <?= $view === 'movements' ? 'active' : '' ?>">Movimientos</a>
              <?php endif; ?>
            </div>
          </div>

          <div class="pt-3 d-flex flex-column gap-2">
            <form method="POST" action="index.php">
              <input type="hidden" name="action" value="logout">
              <button type="submit" class="btn btn-onyx-secondary btn-sm w-100">Cerrar sesión</button>
            </form>

            <div class="onyx-secure-box d-flex gap-2 align-items-center">
              <span class="badge text-bg-dark border border-success text-success">✓</span>
              <div style="font-size: 0.72rem; line-height: 1.3;">
                <strong class="d-block text-white">Conexión cifrada</strong>
                <span class="onyx-muted">Protección de extremo a extremo</span>
              </div>
            </div>
          </div>
        </aside>

        <div class="col-md-9 col-lg-10 d-flex flex-column min-vh-100">
          <header class="px-4 d-flex justify-content-between align-items-center onyx-topbar">
            <div class="d-flex align-items-center gap-2">
              <a href="index.php?view=<?= h($homeView) ?>" class="d-md-none d-flex align-items-center gap-2 text-decoration-none" title="Inicio">
                <?php if ($hasAuthImg): ?>
                  <img src="assets/img/onyx-auth.jpg" alt="ONYX CAPITAL" class="onyx-mobile-stone-badge">
                <?php elseif ($hasSmallLogo): ?>
                  <img src="assets/img/onyx-small.png" alt="ONYX CAPITAL" class="onyx-mobile-brand-logo">
                <?php endif; ?>
                <span class="onyx-mobile-brand-wordmark">
                  <strong>ONYX</strong>
                  <small>CAPITAL</small>
                </span>
              </a>

              <div class="d-none d-md-block">
                <strong class="small">Hola, <?= h((string)$sessionUser['full_name']) ?></strong>
              </div>
            </div>

            <div class="d-flex align-items-center gap-2 gap-sm-3">
              <a href="index.php?view=<?= h($homeView) ?>" class="d-md-none onyx-mobile-bell-btn <?= $view === $homeView ? 'is-active' : '' ?>" title="Resumen" aria-label="Resumen">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
                  <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                </svg>
              </a>
              <span class="onyx-session-pill d-none d-sm-inline">● Sesión protegida</span>
              <div class="d-flex align-items-center gap-2">
                <span class="onyx-avatar"><?= h($avatarInitials) ?></span>
                <div class="d-none d-sm-block small">
                  <div class="fw-semibold"><?= h((string)$sessionUser['full_name']) ?></div>
                  <div class="onyx-muted" style="font-size: 0.72rem;"><?= $isAdmin ? 'Administrador' : 'Cliente' ?></div>
                </div>
              </div>
            </div>
          </header>

          <main class="p-4 flex-grow-1">
            <?php
            if ($isAdmin) {
                require __DIR__ . '/views/admin_dashboard.php';
            } else {
                require __DIR__ . '/views/client_dashboard.php';
            }
            ?>
          </main>
        </div>
      </div>

      <nav class="d-md-none onyx-mobile-nav" aria-label="Navegación móvil">
        <?php if ($isAdmin): ?>
          <a href="index.php?view=admin" class="onyx-mobile-nav-item <?= $view === 'admin' ? 'active' : '' ?>">
            <span>Inicio</span>
          </a>
        <?php else: ?>
          <a href="index.php?view=client" class="onyx-mobile-nav-item <?= $view === 'client' ? 'active' : '' ?>">
            <span>Inicio</span>
          </a>
          <a href="index.php?view=transfer" class="onyx-mobile-nav-item <?= $view === 'transfer' ? 'active' : '' ?>">
            <span>Transferir</span>
          </a>
          <a href="index.php?view=deposit" class="onyx-mobile-nav-item <?= $view === 'deposit' ? 'active' : '' ?>">
            <span>Depositar</span>
          </a>
          <a href="index.php?view=movements" class="onyx-mobile-nav-item <?= $view === 'movements' ? 'active' : '' ?>">
            <span>Movimientos</span>
          </a>
        <?php endif; ?>
        <form method="POST" action="index.php" class="d-flex flex-fill m-0">
          <input type="hidden" name="action" value="logout">
          <button type="submit" class="onyx-mobile-nav-item w-100">Salir</button>
        </form>
      </nav>
    </div>
  <?php endif; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    if ("serviceWorker" in navigator) {
      window.addEventListener("load", () => {
        navigator.serviceWorker.register("sw.js").catch(() => {});
      });
    }
  </script>
</body>
</html>