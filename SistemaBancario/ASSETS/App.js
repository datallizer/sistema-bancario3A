let currentUser = null;
let adminClientsCache = [];
let alertTimer = null;

/**
 * Envía peticiones JSON al controlador PHP.
 */
async function apiRequest(action, data = {}) {
  try {
    const response = await fetch(`../CONTROLLERS/ApiController.php?action=${encodeURIComponent(action)}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify(data)
    });
    return await response.json();
  } catch (error) {
    return { status: false, message: 'Error de comunicación con el servidor PHP.' };
  }
}

function formatMoney(value) {
  const num = Number.parseFloat(value) || 0;
  return '$' + num.toLocaleString('es-MX', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2
  });
}

function formatAccountNumber(accountNumber) {
  const raw = String(accountNumber || '').replace(/\s+/g, '');
  return raw.replace(/(.{4})/g, '$1 ').trim();
}

function hideAlert() {
  const box = document.getElementById('global-alert');
  box.classList.add('d-none');
  box.classList.remove('alert-success', 'alert-danger', 'alert-info');
  if (alertTimer) {
    clearTimeout(alertTimer);
    alertTimer = null;
  }
}

function showAlert(msg, isSuccess = null) {
  const box = document.getElementById('global-alert');
  const text = document.getElementById('global-alert-text');
  text.textContent = msg;
  box.classList.remove('d-none', 'alert-success', 'alert-danger', 'alert-info');
  if (isSuccess === true) {
    box.classList.add('alert-success');
  } else if (isSuccess === false) {
    box.classList.add('alert-danger');
  } else {
    box.classList.add('alert-info');
  }
  if (alertTimer) {
    clearTimeout(alertTimer);
  }
  alertTimer = setTimeout(hideAlert, 5500);
}

function showView(viewId) {
  document.querySelectorAll('.tab-pane').forEach((sec) => {
    sec.classList.remove('show', 'active');
  });
  const target = document.getElementById(viewId);
  if (target) {
    target.classList.add('show', 'active');
  }
  window.scrollTo({ top: 0, behavior: 'instant' });
}

function promptAdminLogin() {
  showAlert('Ingresa tus credenciales de administrador para abrir el panel.', null);
  document.getElementById('usuario').focus();
}

function toggleAdminField() {
  const isAdmin = document.getElementById('administrador').checked;
  const codeGroup = document.getElementById('admin-code-group');
  const codeInput = document.getElementById('codigo-admin');
  const helpBox = document.getElementById('registro-ayuda');

  if (isAdmin) {
    codeGroup.classList.remove('d-none');
    codeInput.required = true;
    helpBox.classList.add('d-none');
  } else {
    codeGroup.classList.add('d-none');
    codeInput.required = false;
    codeInput.value = '';
    helpBox.classList.remove('d-none');
  }
}

async function registerUser() {
  const isAdmin = document.getElementById('administrador').checked;
  const payload = {
    username: document.getElementById('nuevo-usuario').value,
    password: document.getElementById('nueva-contrasena').value,
    phone: document.getElementById('telefono').value,
    is_admin: isAdmin,
    admin_code: document.getElementById('codigo-admin').value
  };
  const res = await apiRequest('register', payload);
  showAlert(res.message, res.status);
  if (res.status) {
    document.getElementById('form-register').reset();
    document.getElementById('tipo-cliente').checked = true;
    toggleAdminField();
    showView('acceso');
  }
}

async function login() {
  const usernameEl = document.getElementById('usuario');
  const passwordEl = document.getElementById('contrasena');
  const res = await apiRequest('login', {
    username: usernameEl.value,
    password: passwordEl.value
  });
  if (!res.status) {
    showAlert(res.message, false);
    return;
  }
  currentUser = res.user;
  usernameEl.value = '';
  passwordEl.value = '';
  hideAlert();

  if (currentUser.role === 'admin') {
    await loadAdminClients();
  } else {
    renderUserDashboard();
  }
}

async function logout() {
  const res = await apiRequest('logout');
  currentUser = null;
  adminClientsCache = [];
  showAlert(res.message || 'Sesión cerrada.', true);
  showView('acceso');
}

function updateNavbarUserLabels() {
  const username = currentUser ? currentUser.username : '';
  document.querySelectorAll('[data-usr-label]').forEach((el) => {
    el.textContent = username;
  });
  document.querySelectorAll('[data-admin-label]').forEach((el) => {
    el.textContent = username || 'Admin';
  });
}

function renderUserDashboard() {
  if (!currentUser) {
    showView('acceso');
    return;
  }
  updateNavbarUserLabels();
  document.getElementById('usr-name').textContent = currentUser.username;
  document.getElementById('usr-account').textContent = formatAccountNumber(currentUser.account_number);
  document.getElementById('usr-balance').textContent = formatMoney(currentUser.balance);
  showView('inicio');
}

async function refreshAndGoHome() {
  const res = await apiRequest('session_info');
  if (res.status && res.user) {
    currentUser = res.user;
    if (currentUser.role === 'admin') {
      await loadAdminClients();
    } else {
      renderUserDashboard();
    }
  } else {
    currentUser = null;
    showView('acceso');
  }
}

function openTransferView() {
  if (!currentUser) {
    showView('acceso');
    return;
  }
  updateNavbarUserLabels();
  document.getElementById('tr-balance').textContent = formatMoney(currentUser.balance);
  document.getElementById('form-transfer').reset();
  document.getElementById('tr-suggestions').classList.add('d-none');
  document.getElementById('tr-suggestions').innerHTML = '';
  document.getElementById('tr-recipient-alert').classList.add('d-none');
  document.getElementById('tr-recipient-label').textContent = '';
  showView('transferencia');
}

function openDepositView() {
  if (!currentUser) {
    showView('acceso');
    return;
  }
  updateNavbarUserLabels();
  document.getElementById('dep-account').textContent = formatAccountNumber(currentUser.account_number);
  document.getElementById('form-deposit').reset();
  showView('deposito');
}

function selectRecipient(item) {
  document.getElementById('destinatario').value = item.account_number;
  document.getElementById('tr-suggestions').classList.add('d-none');
  document.getElementById('tr-recipient-label').textContent = `${item.username} · ${formatAccountNumber(item.account_number)}`;
  document.getElementById('tr-recipient-alert').classList.remove('d-none');
}

async function searchRecipients(explicitSearch = false) {
  const input = document.getElementById('destinatario');
  const q = input.value.trim();
  const box = document.getElementById('tr-suggestions');
  const recipientAlert = document.getElementById('tr-recipient-alert');

  if (q.length < 1) {
    box.classList.add('d-none');
    box.innerHTML = '';
    recipientAlert.classList.add('d-none');
    return;
  }

  const res = await apiRequest('search_clients', { query: q });
  box.innerHTML = '';

  if (res.status && Array.isArray(res.results) && res.results.length > 0) {
    if (explicitSearch && res.results.length === 1) {
      selectRecipient(res.results[0]);
      return;
    }
    box.classList.remove('d-none');
    res.results.forEach((item) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'list-group-item list-group-item-action';
      btn.textContent = `${item.username} · ${formatAccountNumber(item.account_number)}`;
      btn.addEventListener('click', () => selectRecipient(item));
      box.appendChild(btn);
    });
  } else {
    box.classList.add('d-none');
    recipientAlert.classList.add('d-none');
    if (explicitSearch) {
      showAlert(res.status ? 'No se encontraron destinatarios con ese criterio.' : res.message, false);
    }
  }
}

async function submitTransfer() {
  const target = document.getElementById('destinatario').value.trim();
  const amount = Number.parseFloat(document.getElementById('cantidad-transferencia').value);
  const res = await apiRequest('transfer', { target, amount });
  showAlert(res.message, res.status);
  if (res.status) {
    document.getElementById('form-transfer').reset();
    document.getElementById('tr-suggestions').classList.add('d-none');
    document.getElementById('tr-recipient-alert').classList.add('d-none');
    await refreshAndGoHome();
  }
}

async function submitDeposit() {
  const amount = Number.parseFloat(document.getElementById('cantidad-deposito').value);
  const code = document.getElementById('codigo').value.trim();
  const res = await apiRequest('deposit', { amount, code });
  showAlert(res.message, res.status);
  if (res.status) {
    document.getElementById('form-deposit').reset();
    await refreshAndGoHome();
  }
}

function buildMovementRow(m) {
  const tr = document.createElement('tr');
  const isOutgoing = m.tipo_movimiento === 'ENVIADA';
  const sign = isOutgoing ? '-' : '+';

  const tdDate = document.createElement('td');
  tdDate.className = 'p-3';
  tdDate.textContent = m.fecha;

  const tdAmount = document.createElement('td');
  tdAmount.className = `p-3 text-end fw-bold ${isOutgoing ? 'text-danger' : 'text-success'}`;
  tdAmount.textContent = `${sign}${formatMoney(m.cantidad)} MXN`;

  const tdDetail = document.createElement('td');
  tdDetail.className = 'p-3';
  if (m.tipo_movimiento === 'ENVIADA') {
    tdDetail.textContent = `${m.destinatario_usuario} (${formatAccountNumber(m.destinatario_cuenta)})`;
  } else if (m.tipo_movimiento === 'RECIBIDA') {
    tdDetail.textContent = `Recibido de ${m.origen_usuario} (${formatAccountNumber(m.origen_cuenta)})`;
  } else {
    tdDetail.textContent = `Depósito (Código ${m.origen_cuenta})`;
  }

  tr.append(tdDate, tdAmount, tdDetail);
  return tr;
}

function renderEmptyRow(tbody, colspan, message) {
  tbody.innerHTML = '';
  const tr = document.createElement('tr');
  const td = document.createElement('td');
  td.colSpan = colspan;
  td.className = 'p-3 text-secondary';
  td.textContent = message;
  tr.appendChild(td);
  tbody.appendChild(tr);
}

async function openUserMovements() {
  updateNavbarUserLabels();
  const tbody = document.getElementById('movements-tbody');
  renderEmptyRow(tbody, 3, 'Cargando movimientos...');
  showView('movimientos');

  const res = await apiRequest('movements');
  if (!res.status) {
    showAlert(res.message, false);
    renderEmptyRow(tbody, 3, res.message || 'No fue posible cargar los movimientos.');
    return;
  }
  if (!res.movements || res.movements.length === 0) {
    renderEmptyRow(tbody, 3, 'No existen movimientos registrados en esta cuenta.');
    return;
  }
  tbody.innerHTML = '';
  res.movements.forEach((m) => tbody.appendChild(buildMovementRow(m)));
}

function renderAdminClientsTable(clients) {
  const tbody = document.getElementById('admin-clients-tbody');
  if (!clients || clients.length === 0) {
    renderEmptyRow(tbody, 5, 'No hay clientes para mostrar.');
    return;
  }

  tbody.innerHTML = '';
  clients.forEach((c) => {
    const tr = document.createElement('tr');

    const tdUser = document.createElement('td');
    tdUser.className = 'p-3 fw-semibold';
    tdUser.textContent = c.username;

    const tdPhone = document.createElement('td');
    tdPhone.className = 'p-3';
    tdPhone.textContent = c.phone;

    const tdAccount = document.createElement('td');
    tdAccount.className = 'p-3';
    tdAccount.textContent = formatAccountNumber(c.account_number);

    const tdBalance = document.createElement('td');
    tdBalance.className = 'p-3 text-end fw-semibold';
    tdBalance.textContent = formatMoney(c.balance);

    const tdAction = document.createElement('td');
    tdAction.className = 'p-3 text-end';
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn-link p-0 fw-semibold';
    btn.textContent = 'Ver detalle';
    btn.addEventListener('click', () => viewClientDetail(c.id));
    tdAction.appendChild(btn);

    tr.append(tdUser, tdPhone, tdAccount, tdBalance, tdAction);
    tbody.appendChild(tr);
  });
}

function filterAdminClients() {
  const term = document.getElementById('buscar').value.trim().toLowerCase();
  if (!term) {
    renderAdminClientsTable(adminClientsCache);
    return;
  }
  const filtered = adminClientsCache.filter((c) =>
    String(c.username).toLowerCase().includes(term) ||
    String(c.account_number).toLowerCase().includes(term) ||
    String(c.phone).toLowerCase().includes(term)
  );
  renderAdminClientsTable(filtered);
}

async function loadAdminClients() {
  updateNavbarUserLabels();
  const tbody = document.getElementById('admin-clients-tbody');
  renderEmptyRow(tbody, 5, 'Cargando clientes...');
  showView('admin');

  const res = await apiRequest('admin_clients');
  if (!res.status) {
    showAlert(res.message, false);
    renderEmptyRow(tbody, 5, res.message || 'No fue posible cargar los clientes.');
    return;
  }
  adminClientsCache = res.clients || [];
  filterAdminClients();
}

async function viewClientDetail(userId) {
  updateNavbarUserLabels();
  const res = await apiRequest('admin_client_detail', { user_id: userId });
  if (!res.status) {
    showAlert(res.message, false);
    return;
  }
  document.getElementById('det-username').textContent = res.client.username;
  document.getElementById('det-account').textContent = formatAccountNumber(res.client.account_number);
  document.getElementById('det-balance').textContent = formatMoney(res.client.balance);

  const tbody = document.getElementById('det-movements-tbody');
  if (!res.movements || res.movements.length === 0) {
    renderEmptyRow(tbody, 3, 'El cliente no registra movimientos.');
  } else {
    tbody.innerHTML = '';
    res.movements.forEach((m) => tbody.appendChild(buildMovementRow(m)));
  }
  showView('detalle-cliente');
}

window.addEventListener('DOMContentLoaded', async () => {
  const res = await apiRequest('session_info');
  if (res.status && res.user) {
    currentUser = res.user;
    if (currentUser.role === 'admin') {
      await loadAdminClients();
    } else {
      renderUserDashboard();
    }
  } else {
    showView('acceso');
  }
});
