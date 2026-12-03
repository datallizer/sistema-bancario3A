<!doctype html>
<html lang="es">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="MiBanco: acceso, operaciones y administración bancaria.">
    <title>MiBanco</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  </head>
  <body class="bg-body-tertiary min-vh-100">
    <!-- Alerta global para mensajes de la API -->
    <div class="container position-fixed top-0 start-50 translate-middle-x mt-3 z-3" style="max-width: 560px;">
      <div class="alert alert-dismissible d-none shadow" id="global-alert" role="alert">
        <span id="global-alert-text"></span>
        <button type="button" class="btn-close" aria-label="Cerrar" onclick="hideAlert()"></button>
      </div>
    </div>

    <div class="tab-content" role="tablist" aria-label="Pantallas de MiBanco">
      <!-- Pantalla 1: Inicio de sesión -->
      <section class="tab-pane fade show active" id="acceso" role="tabpanel" tabindex="0">
        <nav class="navbar bg-primary py-3" data-bs-theme="dark">
          <div class="container-fluid px-4 px-lg-5">
            <button class="navbar-brand fw-bold btn btn-link text-decoration-none p-0" type="button" onclick="showView('acceso')">MiBanco</button>
          </div>
        </nav>
        <main class="container py-5">
          <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
              <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-lg-5">
                  <h1 class="h3 fw-bold mb-1">Iniciar sesión</h1>
                  <p class="text-secondary mb-4">Ingresa con tu usuario y contraseña</p>
                  <form id="form-login" onsubmit="event.preventDefault(); login();">
                    <div class="mb-3">
                      <label class="form-label fw-semibold" for="usuario">Usuario</label>
                      <input class="form-control form-control-lg" id="usuario" name="usuario" placeholder="Tu usuario" autocomplete="username" required>
                    </div>
                    <div class="mb-4">
                      <label class="form-label fw-semibold" for="contrasena">Contraseña</label>
                      <input class="form-control form-control-lg" id="contrasena" name="contrasena" type="password" placeholder="Tu contraseña" autocomplete="current-password" required>
                    </div>
                    <button class="btn btn-primary btn-lg w-100 fw-semibold" type="submit">Iniciar sesión</button>
                  </form>
                  <div class="d-flex justify-content-between gap-3 mt-4 small">
                    <p class="mb-0">¿No tienes cuenta?<br><button class="btn btn-link p-0 fw-semibold" type="button" onclick="showView('registro')">Regístrate</button></p>
                    <p class="mb-0 text-end">Acceso administrativo<br><button class="btn btn-link p-0 fw-semibold" type="button" onclick="promptAdminLogin()">Modo admin</button></p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </main>
      </section>

      <!-- Pantalla 2: Registro -->
      <section class="tab-pane fade" id="registro" role="tabpanel" tabindex="0">
        <nav class="navbar bg-primary py-3" data-bs-theme="dark">
          <div class="container-fluid px-4 px-lg-5">
            <button class="navbar-brand fw-bold btn btn-link text-decoration-none p-0" type="button" onclick="showView('acceso')">MiBanco</button>
          </div>
        </nav>
        <main class="container py-5">
          <div class="row justify-content-center">
            <div class="col-12 col-lg-8 col-xl-7">
              <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-lg-5">
                  <h1 class="h3 fw-bold mb-4">Crear cuenta</h1>
                  <form id="form-register" onsubmit="event.preventDefault(); registerUser();">
                    <fieldset class="mb-4">
                      <legend class="form-label fw-semibold fs-6">Tipo de cuenta</legend>
                      <div class="row g-2">
                        <div class="col-6">
                          <input class="btn-check" type="radio" name="tipo" id="tipo-cliente" value="cliente" checked onchange="toggleAdminField()">
                          <label class="btn btn-outline-primary w-100 py-2" for="tipo-cliente">Cliente</label>
                        </div>
                        <div class="col-6">
                          <input class="btn-check" type="radio" name="tipo" id="administrador" value="administrador" onchange="toggleAdminField()">
                          <label class="btn btn-outline-primary w-100 py-2" for="administrador">Administrador</label>
                        </div>
                      </div>
                    </fieldset>
                    <div class="row g-3">
                      <div class="col-md-6">
                        <label class="form-label fw-semibold" for="nuevo-usuario">Usuario</label>
                        <input class="form-control form-control-lg" id="nuevo-usuario" name="nuevo-usuario" placeholder="Elige un usuario" autocomplete="username" required>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label fw-semibold" for="telefono">Número telefónico</label>
                        <input class="form-control form-control-lg" id="telefono" name="telefono" inputmode="numeric" placeholder="10 dígitos" required>
                      </div>
                      <div class="col-md-6">
                        <label class="form-label fw-semibold" for="nueva-contrasena">Contraseña</label>
                        <input class="form-control form-control-lg" id="nueva-contrasena" name="nueva-contrasena" type="password" placeholder="Mínimo 4 caracteres" autocomplete="new-password" required>
                      </div>
                      <div class="col-md-6 d-none" id="admin-code-group">
                        <label class="form-label fw-semibold" for="codigo-admin">Código de administrador</label>
                        <input class="form-control form-control-lg" id="codigo-admin" name="codigo-admin" placeholder="Ej. ADM-2026-MASTER">
                      </div>
                      <div class="col-md-6 d-flex align-items-end" id="registro-ayuda">
                        <p class="text-secondary small mb-2">Los clientes solo necesitan completar estos datos y registrarse.</p>
                      </div>
                    </div>
                    <button class="btn btn-success btn-lg w-100 fw-semibold mt-4" type="submit">Registrarse</button>
                  </form>
                  <p class="text-center text-secondary small mt-4 mb-0">¿Ya tienes cuenta? <button class="btn btn-link p-0 fw-semibold btn-sm" type="button" onclick="showView('acceso')">Inicia sesión</button></p>
                </div>
              </div>
            </div>
          </div>
        </main>
      </section>

      <!-- Pantalla 3: Inicio del cliente -->
      <section class="tab-pane fade" id="inicio" role="tabpanel" tabindex="0">
        <nav class="navbar bg-primary py-3" data-bs-theme="dark">
          <div class="container-fluid px-4 px-lg-5">
            <button class="navbar-brand fw-bold btn btn-link text-decoration-none p-0" type="button" onclick="refreshAndGoHome()">MiBanco</button>
            <div class="d-flex align-items-center gap-3 text-white small">
              <span class="d-none d-sm-inline" data-usr-label></span>
              <button class="btn btn-link link-light fw-semibold p-0" type="button" onclick="logout()">Cerrar sesión</button>
            </div>
          </div>
        </nav>
        <main class="container py-5">
          <h1 class="h3 fw-bold mb-4">Hola, <span id="usr-name">-</span></h1>
          <div class="card border-0 bg-primary text-white shadow-sm mb-4">
            <div class="card-body p-4 p-lg-5">
              <div class="row align-items-center gy-4">
                <div class="col-md-7">
                  <p class="mb-1 fw-semibold">Saldo disponible</p>
                  <p class="display-5 fw-bold mb-0" id="usr-balance">$0.00</p>
                </div>
                <div class="col-md-5 text-md-end">
                  <p class="mb-1 fw-semibold">Número de cuenta</p>
                  <p class="h4 fw-bold mb-0" id="usr-account">-</p>
                </div>
              </div>
            </div>
          </div>
          <div class="row g-4">
            <div class="col-md-4">
              <button class="card h-100 w-100 border-0 shadow-sm text-start" type="button" onclick="openTransferView()">
                <span class="card-body p-4">
                  <span class="badge text-bg-primary fs-6 mb-3">Transferir</span>
                  <span class="h5 fw-bold d-block">Realizar transferencia</span>
                  <span class="text-secondary">Envía dinero a otra cuenta</span>
                </span>
              </button>
            </div>
            <div class="col-md-4">
              <button class="card h-100 w-100 border-0 shadow-sm text-start" type="button" onclick="openUserMovements()">
                <span class="card-body p-4">
                  <span class="badge text-bg-primary fs-6 mb-3">Historial</span>
                  <span class="h5 fw-bold d-block">Consultar movimientos</span>
                  <span class="text-secondary">Revisa tu historial</span>
                </span>
              </button>
            </div>
            <div class="col-md-4">
              <button class="card h-100 w-100 border-0 shadow-sm text-start" type="button" onclick="openDepositView()">
                <span class="card-body p-4">
                  <span class="badge text-bg-success fs-6 mb-3">Depositar</span>
                  <span class="h5 fw-bold d-block">Depositar dinero</span>
                  <span class="text-secondary">Agrega saldo a tu cuenta</span>
                </span>
              </button>
            </div>
          </div>
        </main>
      </section>

      <!-- Pantalla 4: Movimientos -->
      <section class="tab-pane fade" id="movimientos" role="tabpanel" tabindex="0">
        <nav class="navbar bg-primary py-3" data-bs-theme="dark">
          <div class="container-fluid px-4 px-lg-5">
            <button class="navbar-brand fw-bold btn btn-link text-decoration-none p-0" type="button" onclick="refreshAndGoHome()">MiBanco</button>
            <div class="d-flex align-items-center gap-3 text-white small">
              <span class="d-none d-sm-inline" data-usr-label></span>
              <button class="btn btn-link link-light fw-semibold p-0" type="button" onclick="logout()">Cerrar sesión</button>
            </div>
          </div>
        </nav>
        <main class="container py-5">
          <button class="btn btn-link p-0 fw-semibold text-decoration-none mb-4" type="button" onclick="refreshAndGoHome()">← Volver al inicio</button>
          <h1 class="h3 fw-bold mb-1">Movimientos</h1>
          <p class="text-secondary mb-4">Historial de transferencias y depósitos de tu cuenta</p>
          <div class="table-responsive rounded shadow-sm">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-secondary">
                <tr>
                  <th class="p-3">Fecha del movimiento</th>
                  <th class="p-3 text-end">Cantidad</th>
                  <th class="p-3">Detalle / Destinatario</th>
                </tr>
              </thead>
              <tbody class="table-group-divider" id="movements-tbody">
                <tr><td class="p-3 text-secondary" colspan="3">Cargando movimientos...</td></tr>
              </tbody>
            </table>
          </div>
        </main>
      </section>

      <!-- Pantalla 5: Transferencia -->
      <section class="tab-pane fade" id="transferencia" role="tabpanel" tabindex="0">
        <nav class="navbar bg-primary py-3" data-bs-theme="dark">
          <div class="container-fluid px-4 px-lg-5">
            <button class="navbar-brand fw-bold btn btn-link text-decoration-none p-0" type="button" onclick="refreshAndGoHome()">MiBanco</button>
            <div class="d-flex align-items-center gap-3 text-white small">
              <span class="d-none d-sm-inline" data-usr-label></span>
              <button class="btn btn-link link-light fw-semibold p-0" type="button" onclick="logout()">Cerrar sesión</button>
            </div>
          </div>
        </nav>
        <main class="container py-5">
          <button class="btn btn-link p-0 fw-semibold text-decoration-none mb-4" type="button" onclick="refreshAndGoHome()">← Volver al inicio</button>
          <div class="row justify-content-center">
            <div class="col-12 col-lg-7 col-xl-6">
              <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-lg-5">
                  <h1 class="h3 fw-bold mb-1">Realizar transferencia</h1>
                  <p class="text-secondary mb-4">Saldo disponible: <strong class="text-dark" id="tr-balance">$0.00</strong></p>
                  <form id="form-transfer" onsubmit="event.preventDefault(); submitTransfer();">
                    <label class="form-label fw-semibold" for="destinatario">Cuenta o cliente a buscar</label>
                    <div class="input-group mb-2">
                      <input class="form-control form-control-lg" id="destinatario" name="destinatario" placeholder="Número de cuenta o usuario" oninput="searchRecipients()" autocomplete="off" required>
                      <button class="btn btn-outline-primary fw-semibold" type="button" onclick="searchRecipients(true)">Buscar</button>
                    </div>
                    <div class="list-group mb-3 d-none" id="tr-suggestions"></div>
                    <div class="alert alert-primary mb-4 d-none" id="tr-recipient-alert" role="status">
                      <small class="fw-semibold d-block">Destinatario seleccionado</small>
                      <strong id="tr-recipient-label"></strong>
                    </div>
                    <div class="mb-4">
                      <label class="form-label fw-semibold" for="cantidad-transferencia">Cantidad a transferir</label>
                      <input class="form-control form-control-lg" id="cantidad-transferencia" name="cantidad-transferencia" type="number" step="0.01" min="0.01" inputmode="decimal" placeholder="$0.00" required>
                    </div>
                    <button class="btn btn-primary btn-lg w-100 fw-semibold" type="submit">Transferir</button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </main>
      </section>

      <!-- Pantalla 6: Depósito -->
      <section class="tab-pane fade" id="deposito" role="tabpanel" tabindex="0">
        <nav class="navbar bg-primary py-3" data-bs-theme="dark">
          <div class="container-fluid px-4 px-lg-5">
            <button class="navbar-brand fw-bold btn btn-link text-decoration-none p-0" type="button" onclick="refreshAndGoHome()">MiBanco</button>
            <div class="d-flex align-items-center gap-3 text-white small">
              <span class="d-none d-sm-inline" data-usr-label></span>
              <button class="btn btn-link link-light fw-semibold p-0" type="button" onclick="logout()">Cerrar sesión</button>
            </div>
          </div>
        </nav>
        <main class="container py-5">
          <button class="btn btn-link p-0 fw-semibold text-decoration-none mb-4" type="button" onclick="refreshAndGoHome()">← Volver al inicio</button>
          <div class="row justify-content-center">
            <div class="col-12 col-lg-7 col-xl-6">
              <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-lg-5">
                  <h1 class="h3 fw-bold mb-1">Depositar dinero</h1>
                  <p class="text-secondary mb-4">Cuenta destino: <strong class="text-dark" id="dep-account">-</strong></p>
                  <form id="form-deposit" onsubmit="event.preventDefault(); submitDeposit();">
                    <div class="mb-3">
                      <label class="form-label fw-semibold" for="cantidad-deposito">Cantidad a ingresar a la cuenta</label>
                      <input class="form-control form-control-lg" id="cantidad-deposito" name="cantidad-deposito" type="number" step="0.01" min="0.01" inputmode="decimal" placeholder="$0.00" required>
                    </div>
                    <div class="mb-4">
                      <label class="form-label fw-semibold" for="codigo">Código de validación</label>
                      <input class="form-control form-control-lg" id="codigo" name="codigo" placeholder="Ingresa el código (ej. DEP-500-MXN)" required>
                      <div class="form-text">El código lo proporciona el banco para validar el depósito.</div>
                    </div>
                    <button class="btn btn-success btn-lg w-100 fw-semibold" type="submit">Depositar</button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </main>
      </section>

      <!-- Pantalla 7: Lista de clientes -->
      <section class="tab-pane fade" id="admin" role="tabpanel" tabindex="0">
        <nav class="navbar bg-primary py-3" data-bs-theme="dark">
          <div class="container-fluid px-4 px-lg-5">
            <div class="d-flex align-items-center gap-3">
              <button class="navbar-brand fw-bold btn btn-link text-decoration-none p-0" type="button" onclick="loadAdminClients()">MiBanco</button>
              <span class="badge rounded-pill text-bg-light text-primary">Administrador</span>
            </div>
            <div class="d-flex align-items-center gap-3 text-white small">
              <span class="d-none d-sm-inline" data-admin-label>Admin</span>
              <button class="btn btn-link link-light fw-semibold p-0" type="button" onclick="logout()">Cerrar sesión</button>
            </div>
          </div>
        </nav>
        <main class="container py-5">
          <div class="row align-items-end g-3 mb-4">
            <div class="col-md">
              <h1 class="h3 fw-bold mb-1">Clientes</h1>
              <p class="text-secondary mb-0">Selecciona un cliente para ver su detalle</p>
            </div>
            <div class="col-md-5 col-lg-4">
              <label class="visually-hidden" for="buscar">Buscar cliente</label>
              <input class="form-control form-control-lg" id="buscar" name="buscar" type="search" placeholder="Buscar cliente" oninput="filterAdminClients()">
            </div>
          </div>
          <div class="table-responsive rounded shadow-sm">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-secondary">
                <tr>
                  <th class="p-3">Usuario</th>
                  <th class="p-3">Teléfono</th>
                  <th class="p-3">Número de cuenta</th>
                  <th class="p-3 text-end">Saldo</th>
                  <th class="p-3 text-end">Detalle</th>
                </tr>
              </thead>
              <tbody class="table-group-divider" id="admin-clients-tbody">
                <tr><td class="p-3 text-secondary" colspan="5">Cargando clientes...</td></tr>
              </tbody>
            </table>
          </div>
        </main>
      </section>

      <!-- Pantalla 8: Detalle del cliente -->
      <section class="tab-pane fade" id="detalle-cliente" role="tabpanel" tabindex="0">
        <nav class="navbar bg-primary py-3" data-bs-theme="dark">
          <div class="container-fluid px-4 px-lg-5">
            <div class="d-flex align-items-center gap-3">
              <button class="navbar-brand fw-bold btn btn-link text-decoration-none p-0" type="button" onclick="loadAdminClients()">MiBanco</button>
              <span class="badge rounded-pill text-bg-light text-primary">Administrador</span>
            </div>
            <div class="d-flex align-items-center gap-3 text-white small">
              <span class="d-none d-sm-inline" data-admin-label>Admin</span>
              <button class="btn btn-link link-light fw-semibold p-0" type="button" onclick="logout()">Cerrar sesión</button>
            </div>
          </div>
        </nav>
        <main class="container py-5">
          <button class="btn btn-link p-0 fw-semibold text-decoration-none mb-4" type="button" onclick="loadAdminClients()">← Volver a clientes</button>
          <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
              <div class="row gy-4">
                <div class="col-md-4">
                  <p class="text-secondary small mb-1">Usuario</p>
                  <p class="h5 fw-bold mb-0" id="det-username">-</p>
                </div>
                <div class="col-md-4">
                  <p class="text-secondary small mb-1">Número de cuenta</p>
                  <p class="h5 fw-bold mb-0" id="det-account">-</p>
                </div>
                <div class="col-md-4">
                  <p class="text-secondary small mb-1">Saldo</p>
                  <p class="h5 fw-bold text-success mb-0" id="det-balance">$0.00</p>
                </div>
              </div>
            </div>
          </div>
          <h1 class="h4 fw-bold mb-3">Movimientos del cliente</h1>
          <div class="table-responsive rounded shadow-sm">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-secondary">
                <tr>
                  <th class="p-3">Fecha del movimiento</th>
                  <th class="p-3 text-end">Cantidad</th>
                  <th class="p-3">Detalle / Destinatario</th>
                </tr>
              </thead>
              <tbody class="table-group-divider" id="det-movements-tbody">
                <tr><td class="p-3 text-secondary" colspan="3">Cargando movimientos...</td></tr>
              </tbody>
            </table>
          </div>
        </main>
      </section>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="App.js"></script>
  </body>
</html>
