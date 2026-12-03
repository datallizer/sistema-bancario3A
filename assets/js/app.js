let currentUser = null;
let selectedRecipient = null;
let searchToken = 0;

async function apiRequest(action, data = {}) {
    const response = await fetch(`controllers/ApiController.php?action=${action}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    const result = await response.json();
    if (!response.ok) throw new Error(result.message || 'Error de comunicación con el servidor.');
    return result;
}

function showAlert(msg) {
    const box = document.getElementById('global-alert');
    box.textContent = msg;
    box.style.display = 'block';
    setTimeout(() => { box.style.display = 'none'; }, 5000);
}

function showView(viewId) {
    document.querySelectorAll('.view-section').forEach(sec => sec.classList.remove('active'));
    document.getElementById(viewId).classList.add('active');
}

function toggleAdminField() {
    const checked = document.getElementById('reg-is-admin').checked;
    document.getElementById('admin-code-group').classList.toggle('hidden', !checked);
}

function formatMoney(value) {
    return Number(value).toLocaleString('es-MX', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

async function registerUser() {
    const payload = {
        username: document.getElementById('reg-username').value,
        password: document.getElementById('reg-password').value,
        phone: document.getElementById('reg-phone').value,
        is_admin: document.getElementById('reg-is-admin').checked,
        admin_code: document.getElementById('reg-admin-code').value
    };
    const res = await apiRequest('register', payload);
    showAlert(res.message);
    if (res.status) {
        document.getElementById('reg-username').value = '';
        document.getElementById('reg-password').value = '';
        document.getElementById('reg-phone').value = '';
        document.getElementById('reg-is-admin').checked = false;
        document.getElementById('reg-admin-code').value = '';
        document.getElementById('admin-code-group').classList.add('hidden');
        showView('view-login');
    }
}

async function login() {
    const res = await apiRequest('login', {
        username: document.getElementById('login-username').value,
        password: document.getElementById('login-password').value
    });
    if (!res.status) return showAlert(res.message);

    currentUser = res.user;
    document.getElementById('btn-logout').classList.remove('hidden');

    if (currentUser.role === 'admin') {
        loadAdminClients();
    } else {
        renderUserDashboard();
    }
}

async function logout() {
    await apiRequest('logout');
    currentUser = null;
    selectedRecipient = null;
    document.getElementById('btn-logout').classList.add('hidden');
    document.getElementById('login-username').value = '';
    document.getElementById('login-password').value = '';
    showView('view-login');
}

// Consulta el saldo actualizado en el servidor y muestra el panel del cliente
async function renderUserDashboard() {
    const res = await apiRequest('session_info');
    if (!res.status) {
        showAlert(res.message);
        showView('view-login');
        return;
    }
    currentUser = res.user;
    document.getElementById('usr-name').textContent = currentUser.username;
    document.getElementById('usr-account').textContent = currentUser.account_number;
    document.getElementById('usr-balance').textContent = formatMoney(currentUser.balance);
    showView('view-user');
}

// Vista de administrador: directorio de clientes
async function loadAdminClients() {
    const res = await apiRequest('admin_clients');
    if (!res.status) return showAlert(res.message);

    const tbody = document.getElementById('admin-clients-tbody');
    tbody.innerHTML = '';

    res.clients.forEach(client => {
        const row = document.createElement('tr');
        [client.id, client.username, client.phone, client.account_number, '$' + formatMoney(client.balance)]
            .forEach(value => {
                const cell = document.createElement('td');
                cell.textContent = value;
                row.appendChild(cell);
            });

        const actionCell = document.createElement('td');
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = 'Detalles de cliente';
        button.addEventListener('click', () => viewClientDetail(client.id));
        actionCell.appendChild(button);
        row.appendChild(actionCell);

        tbody.appendChild(row);
    });

    showView('view-admin');
}

// Vista de detalle de un cliente (solo administrador)
async function viewClientDetail(userId) {
    const res = await apiRequest('admin_client_detail', { user_id: userId });
    if (!res.status) return showAlert(res.message);

    document.getElementById('det-username').textContent = res.client.username;
    document.getElementById('det-account').textContent = res.client.account_number;
    document.getElementById('det-balance').textContent = formatMoney(res.client.balance);

    renderMovements('det-movements-tbody', res.movements, false);
    showView('view-client-detail');
}

// Dibuja una tabla de movimientos: Fecha / Cantidad / Destinatario
function renderMovements(tbodyId, movements, showSign = true) {
    const tbody = document.getElementById(tbodyId);
    tbody.innerHTML = '';

    if (!movements || movements.length === 0) {
        const row = document.createElement('tr');
        const cell = document.createElement('td');
        cell.colSpan = 3;
        cell.textContent = 'No hay movimientos registrados.';
        row.appendChild(cell);
        tbody.appendChild(row);
        return;
    }

    movements.forEach(m => {
        let sign = '';
        let destino = '';

        if (m.tipo_movimiento === 'ENVIADA') {
            sign = '-';
            destino = `${m.destinatario_usuario} (${m.destinatario_cuenta})`;
        } else if (m.tipo_movimiento === 'RECIBIDA') {
            sign = '+';
            destino = `${m.destinatario_usuario} (Recibido de ${m.origen_usuario})`;
        } else {
            sign = '+';
            destino = `${m.destinatario_usuario} (Depósito / Recibido)`;
        }

        const row = document.createElement('tr');
        [m.fecha, (showSign ? sign : '') + '$' + formatMoney(m.cantidad) + ' MXN', destino]
            .forEach(value => {
                const cell = document.createElement('td');
                cell.textContent = value;
                row.appendChild(cell);
            });
        tbody.appendChild(row);
    });
}

async function openUserMovements() {
    const res = await apiRequest('movements');
    if (!res.status) return showAlert(res.message);
    renderMovements('movements-tbody', res.movements, true);
    showView('view-movements');
}

function refreshAndGoHome() {
    document.getElementById('tr-target').value = '';
    document.getElementById('tr-amount').value = '';
    document.getElementById('tr-suggestions').innerHTML = '';
    document.getElementById('tr-suggestions').classList.add('hidden');
    document.getElementById('dep-amount').value = '';
    document.getElementById('dep-code').value = '';
    selectedRecipient = null;

    if (!currentUser) {
        showView('view-login');
    } else if (currentUser.role === 'admin') {
        loadAdminClients();
    } else {
        renderUserDashboard();
    }
}

// Búsqueda en tiempo real de destinatarios (AJAX)
async function searchRecipients() {
    const box = document.getElementById('tr-suggestions');
    const query = document.getElementById('tr-target').value.trim();
    const token = ++searchToken;

    selectedRecipient = null;
    box.innerHTML = '';

    if (query === '') {
        box.classList.add('hidden');
        return;
    }

    const res = await apiRequest('search_clients', { query });
    if (token !== searchToken) return; // llegó una respuesta más reciente
    if (!res.status) return showAlert(res.message);

    box.innerHTML = '';
    if (res.results.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'autocomplete-item';
        empty.textContent = 'No se encontraron destinatarios.';
        box.appendChild(empty);
    } else {
        res.results.forEach(client => {
            const item = document.createElement('div');
            item.className = 'autocomplete-item';
            item.textContent = `${client.username} (${client.account_number})`;
            item.addEventListener('click', () => selectRecipient(client));
            box.appendChild(item);
        });
    }
    box.classList.remove('hidden');
}

function selectRecipient(client) {
    selectedRecipient = client;
    document.getElementById('tr-target').value = `${client.username} (${client.account_number})`;
    const box = document.getElementById('tr-suggestions');
    box.innerHTML = '';
    box.classList.add('hidden');
}

async function submitTransfer() {
    const target = selectedRecipient
        ? selectedRecipient.account_number
        : document.getElementById('tr-target').value.trim();
    const amount = parseFloat(document.getElementById('tr-amount').value);

    const res = await apiRequest('transfer', { target, amount: isNaN(amount) ? 0 : amount });
    showAlert(res.message);

    if (res.status) {
        document.getElementById('tr-target').value = '';
        document.getElementById('tr-amount').value = '';
        selectedRecipient = null;
        renderUserDashboard();
    }
}

async function submitDeposit() {
    const amount = parseFloat(document.getElementById('dep-amount').value);
    const code = document.getElementById('dep-code').value;

    const res = await apiRequest('deposit', { amount: isNaN(amount) ? 0 : amount, code });
    showAlert(res.message);

    if (res.status) {
        document.getElementById('dep-amount').value = '';
        document.getElementById('dep-code').value = '';
        renderUserDashboard();
    }
}
