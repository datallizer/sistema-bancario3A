<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sistema Bancario - Consola de Asociados</title>

<style>
/* DISEÑO GENERAL */
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
}

body {
    background: #fff0f7;
    color: #4d1734;
    padding: 25px;
    min-height: 100vh;
}

/* CONTENEDOR PRINCIPAL */
.console-wrapper {
    max-width: 1100px;
    margin: 20px auto;
    background: #ffffff;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 25px rgba(230, 0, 126, 0.18);
}

/* ENCABEZADO */
.console-header {
    background: linear-gradient(90deg, #c90068, #ff1493);
    color: white;
    padding: 22px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: bold;
    font-size: 16px;
}

/* PANTALLAS */
.view-section {
    display: none !important;
    padding: 35px;
}

.view-section.active {
    display: block !important;
}

/* TÍTULOS */
h2 {
    color: #e6007e;
    margin-bottom: 25px;
    padding-bottom: 12px;
    border-bottom: 3px solid #ff69b4;
    font-size: 24px;
}

h3 {
    color: #c90068;
    margin: 20px 0;
}

/* FORMULARIOS */
.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    margin-bottom: 8px;
    font-weight: bold;
    color: #68113e;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #ffc1df;
    border-radius: 8px;
    background: #fffafd;
    font-size: 15px;
    color: #4d1734;
    outline: none;
}

input:focus {
    border-color: #e6007e;
    box-shadow: 0 0 6px rgba(230, 0, 126, 0.2);
}

input[type="checkbox"] {
    width: auto;
    accent-color: #e6007e;
    margin-right: 7px;
}

/* BOTONES */
button {
    background: #e6007e;
    color: white;
    border: none;
    padding: 13px 20px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    margin: 5px;
    transition: 0.2s;
}

button:hover {
    background: #bd0066;
}

.btn-secondary {
    background: #ffe0ef;
    color: #c90068;
    border: 1px solid #ff9dcc;
}

.btn-secondary:hover {
    background: #ffc1df;
    color: #8d004a;
}

/* RESUMEN DE CUENTA */
.summary-box {
    background: #fff0f7;
    border-left: 6px solid #e6007e;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 25px;
    line-height: 2;
}

/* TABLAS */
table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    background: white;
}

th {
    background: #e6007e;
    color: white;
    padding: 15px;
    text-align: left;
}

td {
    padding: 14px;
    border-bottom: 1px solid #ffd1e6;
    color: #68113e;
}

tr:nth-child(even) {
    background: #fff0f7;
}

tr:hover {
    background: #ffe0ef;
}

/* MENSAJES */
.alert-box {
    padding: 12px;
    margin-bottom: 10px;
    border-radius: 8px;
    background: #ffe0ef;
    color: #a00055;
    border: 1px solid #ff9dcc;
}

/* BÚSQUEDA DE CLIENTES */
.autocomplete-list {
    background: white;
    border: 1px solid #ff9dcc;
    border-radius: 8px;
    margin-top: 5px;
    box-shadow: 0 3px 10px rgba(230, 0, 126, 0.12);
}

.autocomplete-list div {
    padding: 12px;
    cursor: pointer;
    border-bottom: 1px solid #ffe0ef;
}

.autocomplete-list div:hover {
    background: #ffe0ef;
}

/* ELEMENTOS OCULTOS */
.hidden {
    display: none !important;
}

/* DISEÑO PARA CELULARES */
@media (max-width: 700px) {
    body {
        padding: 10px;
    }

    .console-wrapper {
        margin: 5px auto;
    }

    .view-section {
        padding: 20px;
    }

    .console-header {
        flex-direction: column;
        gap: 12px;
        text-align: center;
    }

    h2 {
        font-size: 20px;
    }

    button {
        max-width: 100%;
    }

    table {
        display: block;
        overflow-x: auto;
        white-space: nowrap;
    }
}
</style>
</head>

<body>

<div class="console-wrapper">

    <!-- ENCABEZADO -->
    <div class="console-header">
        <span>SISTEMA BANCARIO CORPORATIVO // TERMINAL DE ASOCIADOS</span>

        <button id="btn-logout"
        class="btn-secondary hidden"
        onclick="logout()">
        CERRAR SESIÓN
        </button>
    </div>

    <div style="padding: 14px 20px 0 20px;">
        <div id="global-alert" class="alert-box"></div>
    </div>

    <!-- PANTALLA 1: LOGIN -->
    <section id="view-login" class="view-section active">

        <h2>1. Inicio de Sesión</h2>

        <div class="form-group">
            <label for="login-username">Usuario:</label>
            <input type="text" id="login-username"
            placeholder="Ingrese su nombre de usuario">
        </div>

        <div class="form-group">
            <label for="login-password">Contraseña:</label>
            <input type="password" id="login-password"
            placeholder="Ingrese su contraseña">
        </div>

        <button onclick="login()">INICIAR SESIÓN</button>

        <button class="btn-secondary"
        onclick="showView('view-register')">
        CREAR CUENTA NUEVA
        </button>

    </section>

    <!-- PANTALLA 2: REGISTRO -->
    <section id="view-register" class="view-section">

        <h2>2. Registro de Usuario</h2>

        <div class="form-group">
            <label for="reg-username">Usuario:</label>
            <input type="text" id="reg-username">
        </div>

        <div class="form-group">
            <label for="reg-password">Contraseña:</label>
            <input type="password" id="reg-password">
        </div>

        <div class="form-group">
            <label for="reg-phone">Número telefónico:</label>
            <input type="text" id="reg-phone">
        </div>

        <div class="form-group">
            <label>
                <input type="checkbox" id="reg-is-admin"
                onchange="toggleAdminField()">
                Registrar como Administrador
            </label>
        </div>

        <div id="admin-code-group" class="form-group hidden">
            <label for="reg-admin-code">
                Código de verificación (Administrador):
            </label>

            <input type="text" id="reg-admin-code"
            placeholder="Ej: ADM-2026-MASTER">
        </div>

        <button onclick="registerUser()">REGISTRARSE</button>

        <button class="btn-secondary"
        onclick="showView('view-login')">
        VOLVER A LOGIN
        </button>

    </section>

    <!-- PANTALLA 3: USUARIO -->
    <section id="view-user" class="view-section">

        <h2>3. Consola de Usuario Asociado</h2>

        <div class="summary-box">

            <div>
                <strong>Titular:</strong>
                <span id="usr-name">-</span>
            </div>

            <div>
                <strong>Número de cuenta:</strong>
                <span id="usr-account">-</span>
            </div>

            <div>
                <strong>Saldo actual:</strong>
                $<span id="usr-balance">0.00</span> MXN
            </div>

        </div>

        <button onclick="showView('view-transfer')">
            REALIZAR TRANSFERENCIAS
        </button>

        <button class="btn-secondary"
        onclick="openUserMovements()">
            CONSULTAR MOVIMIENTOS
        </button>

        <button class="btn-secondary"
        onclick="showView('view-deposit')">
            DEPOSITAR DINERO
        </button>

    </section>

    <!-- PANTALLA 4: ADMINISTRADOR -->
    <section id="view-admin" class="view-section">

        <h2>4. Consola de Administrador - Ver Clientes</h2>

        <table>

            <thead>
                <tr>
                    <th>Usuario</th>
                    <th>Teléfono</th>
                    <th>Número de Cuenta</th>
                    <th>Saldo</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody id="admin-clients-tbody"></tbody>

        </table>

    </section>

    <!-- PANTALLA 5: MOVIMIENTOS -->
    <section id="view-movements" class="view-section">

        <h2>5. Historial de Movimientos</h2>

        <table>

            <thead>
                <tr>
                    <th>Fecha del movimiento</th>
                    <th>Cantidad transferida</th>
                    <th>Destinatario</th>
                </tr>
            </thead>

            <tbody id="movements-tbody"></tbody>

        </table>

        <br>

        <button class="btn-secondary"
        onclick="refreshAndGoHome()">
            VOLVER AL PANEL
        </button>

    </section>

    <!-- PANTALLA 6: TRANSFERENCIAS -->
    <section id="view-transfer" class="view-section">

        <h2>6. Realizar Transferencia</h2>

        <div class="form-group">

            <label for="tr-target">
                Cuenta o cliente a buscar:
            </label>

            <input type="text" id="tr-target"
            onkeyup="searchRecipients()"
            autocomplete="off"
            placeholder="Usuario o cuenta...">

            <div id="tr-suggestions"
            class="autocomplete-list hidden"></div>

        </div>

        <div class="form-group">

            <label for="tr-amount">
                Cantidad a depositar / transferir ($ MXN):
            </label>

            <input type="number" id="tr-amount"
            step="0.01" min="0.01">

        </div>

        <button onclick="submitTransfer()">TRANSFERIR</button>

        <button class="btn-secondary"
        onclick="refreshAndGoHome()">
            CANCELAR / VOLVER
        </button>

    </section>

    <!-- PANTALLA 7: DEPÓSITO -->
    <section id="view-deposit" class="view-section">

        <h2>7. Depositar Dinero a la Cuenta</h2>

        <div class="form-group">

            <label for="dep-amount">
                Cantidad a ingresar a la cuenta ($ MXN):
            </label>

            <input type="number" id="dep-amount"
            step="0.01" min="0.01">

        </div>

        <div class="form-group">

            <label for="dep-code">
                Código de validación:
            </label>

            <input type="text" id="dep-code"
            placeholder="Ej: DEP-1000-MXN">

        </div>

        <button onclick="submitDeposit()">DEPOSITAR DINERO</button>

        <button class="btn-secondary"
        onclick="refreshAndGoHome()">
            VOLVER AL PANEL
        </button>

    </section>

    <!-- PANTALLA 8: DETALLE DEL CLIENTE -->
    <section id="view-client-detail" class="view-section">

        <h2>8. Detalle de Cliente en Consulta</h2>

        <div class="summary-box">

            <div>
                <strong>Usuario:</strong>
                <span id="det-username">-</span>
            </div>

            <div>
                <strong>Número de cuenta:</strong>
                <span id="det-account">-</span>
            </div>

            <div>
                <strong>Saldo:</strong>
                $<span id="det-balance">0.00</span> MXN
            </div>

        </div>

        <h3>Movimientos del cliente en consulta:</h3>

        <table>

            <thead>
                <tr>
                    <th>Fecha del movimiento</th>
                    <th>Cantidad transferida</th>
                    <th>Destinatario</th>
                </tr>
            </thead>

            <tbody id="det-movements-tbody"></tbody>

        </table>

        <br>

        <button class="btn-secondary"
        onclick="loadAdminClients()">
            VOLVER A CLIENTES
        </button>

    </section>

</div>

<!-- CONEXIÓN CON JAVASCRIPT -->
<script src="assets/js/app.js"></script>

</body>
</html>