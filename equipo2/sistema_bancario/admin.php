<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: login.php');
    exit;
}
$pageTitle = 'Panel de administración';
require_once __DIR__ . '/partials/head.php';
?>

<header class="bg-white border-bottom px-3 px-lg-5 py-3 sticky-top">
  <div class="d-flex justify-content-between align-items-center">
    <div class="d-flex align-items-center gap-3">
      <a href="admin.php" class="nb-wordmark fs-4">novabank<span class="nb-dot">.</span></a>
      <span class="badge rounded-pill text-dark fw-bold px-2 py-1" style="background: #ecfccb; font-size: 0.68rem;">ADMIN</span>
      <div class="d-none d-md-block border-start ps-3">
        <div class="fw-bold small" style="line-height: 1.1;">Clientes</div>
        <small class="text-muted" style="font-size: 0.72rem;">Panel de administración · <?= htmlspecialchars($_SESSION['user']['username']) ?></small>
      </div>
    </div>

    <button id="adminLogoutBtn" class="btn btn-nb-soft py-2 px-3 small">
      <i class="bi bi-chevron-left me-1"></i> Salir del panel
    </button>
  </div>
</header>

<main class="container-fluid px-3 px-lg-5 py-4" style="background-color: #f8f8f8; min-height: calc(100vh - 68px);">
  <div id="adminAlert" class="alert d-none rounded-4 border-0 mb-3 small" role="alert"></div>

  <div class="row g-4 align-items-stretch">
    
    <!-- Listado y busqueda de clientes -->
    <div class="col-lg-7">
      <div class="bg-white rounded-4 p-4 h-100 border">
        <div class="d-flex justify-content-between align-items-start mb-3">
          <div>
            <h2 class="h5 fw-bold mb-0">Listado de clientes</h2>
            <small id="clientCountLabel" class="text-muted" style="font-size: 0.76rem;">Cargando clientes...</small>
          </div>
          <span id="clientCountBadge" class="badge rounded-3 text-dark fw-bold px-2 py-1" style="background: #ecfccb;">0</span>
        </div>

        <!-- Buscador -->
        <div class="input-group mb-3 rounded-4 overflow-hidden" style="background-color: #f4f4f5;">
          <span class="input-group-text border-0 bg-transparent text-muted ps-3">
            <i class="bi bi-search"></i>
          </span>
          <input type="text" id="adminSearchInput" class="form-control border-0 bg-transparent shadow-none py-2 small" placeholder="Buscar por usuario, teléfono o cuenta">
        </div>

        <!-- Lista de clientes -->
        <div id="adminClientList" class="d-flex flex-column gap-2">
          <p class="text-muted small py-3 mb-0">Consultando base de datos...</p>
        </div>
      </div>
    </div>

    <!-- Columna Derecha-->
    <div class="col-lg-5">
      <div id="adminDetailCard" class="bg-white rounded-4 p-4 h-100 border d-flex flex-column justify-content-between">
        <div id="adminDetailBody">
          <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="d-flex align-items-center gap-3">
              <span id="detailInitials" class="rounded-4 fw-bold d-inline-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: #ecfccb; font-size: 1rem;">--</span>
              <div>
                <h5 id="detailName" class="fw-bold mb-0">Selecciona un cliente</h5>
                <small id="detailId" class="text-muted" style="font-size: 0.74rem;">ID: --</small>
              </div>
            </div>
            <span class="badge rounded-pill text-dark px-3 py-1" style="background: #ecfccb; font-size: 0.72rem;">Activo</span>
          </div>

          <div class="nb-hero-balance p-4 mb-3">
            <small class="text-secondary d-block mb-1" style="font-size: 0.74rem;">Saldo total</small>
            <div id="detailBalance" class="fw-bold mb-2" style="font-size: 2.1rem; letter-spacing: -0.03em;">$0.00</div>
            <small id="detailAccount" class="text-secondary" style="font-size: 0.74rem;">Cuenta: --</small>
          </div>

          <div class="row g-2 mb-3">
            <div class="col-6">
              <div class="p-3 rounded-4" style="background-color: #f7f7f8;">
                <small class="text-muted d-block" style="font-size: 0.68rem;">Teléfono</small>
                <span id="detailPhone" class="fw-bold d-block text-truncate" style="font-size: 0.78rem;">--</span>
              </div>
            </div>
            <div class="col-6">
              <div class="p-3 rounded-4" style="background-color: #f7f7f8;">
                <small class="text-muted d-block" style="font-size: 0.68rem;">Número de cuenta</small>
                <span id="detailFullAccount" class="fw-bold d-block text-truncate" style="font-size: 0.78rem;">--</span>
              </div>
            </div>
          </div>

          <!-- ultimos movimientos del cliente -->
          <div class="p-3 rounded-4 border mb-4">
            <div class="fw-bold small mb-2">Últimos movimientos del cliente</div>
            <div id="detailMovementsBox" class="small text-muted" style="max-height: 150px; overflow-y: auto;">
              Selecciona un cliente para ver su historial.
            </div>
          </div>
        </div>

        <!-- Regla de eliminación -->
        <div class="border-top pt-3">
          <div id="deleteRuleNotice" class="d-flex align-items-center gap-2 text-muted mb-3" style="font-size: 0.74rem;">
            <i class="bi bi-shield-check"></i>
            <span>Solo se pueden eliminar cuentas con saldo en $0.00.</span>
          </div>
          <button type="button" id="deleteClientBtn" class="btn w-100 py-3 rounded-4 fw-semibold" style="background-color: #f4f4f5; color: #a1a1aa;" disabled>
            <i class="bi bi-trash3 me-2"></i> Eliminar cliente
          </button>
        </div>
      </div>
    </div>

  </div>
</main>

<script>
  document.addEventListener('DOMContentLoaded', async function () {
    async function nbApi(action, data = {}) {
      const res = await fetch(`controllers/ApiController.php?action=${encodeURIComponent(action)}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action, ...data })
      });
      return await res.json();
    }

    const formatMoney = (num) =>

      parseFloat(num || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const adminClientList = document.getElementById('adminClientList');
    const adminSearchInput = document.getElementById('adminSearchInput');
    const deleteClientBtn = document.getElementById('deleteClientBtn');
    const deleteRuleNotice = document.getElementById('deleteRuleNotice');
    const adminAlert = document.getElementById('adminAlert');
    const detailMovementsBox = document.getElementById('detailMovementsBox');

    let clientsData = [];
    let selectedClient = null;

    function showAdminAlert(msg, isSuccess = true) {
      adminAlert.className = 'alert rounded-4 border-0 mb-3 small';
      adminAlert.style.background = isSuccess ? '#ecfccb' : '#fee2e2';
      adminAlert.style.color = isSuccess ? '#09090b' : '#991b1b';
      adminAlert.innerHTML = `<i class="bi ${isSuccess ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'} me-2"></i>${msg}`;
    }

    async function selectClient(client) {
      selectedClient = client;
      const balance = parseFloat(client.balance || '0');
      const initials = client.username.substring(0, 2).toUpperCase();
      const last4 = String(client.account_number).slice(-4);

      document.getElementById('detailInitials').textContent = initials;
      document.getElementById('detailName').textContent = client.username;
      document.getElementById('detailId').textContent = `ID Usuario: #${client.id}`;
      document.getElementById('detailBalance').textContent = `$${formatMoney(balance)}`;
      document.getElementById('detailAccount').textContent = `•••• ${last4} · Cuenta principal`;
      document.getElementById('detailPhone').textContent = client.phone || 'Sin teléfono';
      document.getElementById('detailFullAccount').textContent = client.account_number;

      if (balance > 0) {
        deleteClientBtn.disabled = true;
        deleteClientBtn.style.backgroundColor = '#f4f4f5';
        deleteClientBtn.style.color = '#a1a1aa';
        deleteRuleNotice.innerHTML =
          '<i class="bi bi-shield-check"></i><span>Este cliente está protegido por tener saldo disponible mayor a $0.00.</span>';
      } else {
        deleteClientBtn.disabled = false;
        deleteClientBtn.style.backgroundColor = '#dc2626';
        deleteClientBtn.style.color = '#ffffff';
        deleteRuleNotice.innerHTML =
          '<i class="bi bi-check-circle text-success"></i><span>Saldo en $0.00: cuenta elegible para baja del sistema.</span>';
      }

      detailMovementsBox.innerHTML = 'Cargando movimientos...';
      const detailRes = await nbApi('admin_client_detail', { user_id: client.id });
      if (detailRes.status && detailRes.movements && detailRes.movements.length > 0) {
        detailMovementsBox.innerHTML = detailRes.movements.map(m => {
          const sign = m.tipo_movimiento === 'ENVIADA' ? '-' : '+';
          return `<div class="d-flex justify-content-between py-1 border-bottom">
            <span>${m.tipo_movimiento} (${m.fecha})</span>
            <strong>${sign}$${formatMoney(m.cantidad)}</strong>
          </div>`;
        }).join('');
      } else {
        detailMovementsBox.innerHTML = 'Sin movimientos registrados.';
      }
    }

    function renderClientsList(list) {
      document.getElementById('clientCountBadge').textContent = list.length;
      document.getElementById('clientCountLabel').textContent = `${list.length} cliente(s) registrado(s)`;

      if (list.length === 0) {
        adminClientList.innerHTML = '<p class="text-muted small py-3 mb-0">No se encontraron clientes registrados.</p>';
        return;
      }

      adminClientList.innerHTML = '';
      list.forEach((c, idx) => {
        const initials = c.username.substring(0, 2).toUpperCase();
        const item = document.createElement('div');
        item.className = `admin-client-item ${idx === 0 ? 'active' : ''} p-3 rounded-4 d-flex justify-content-between align-items-center`;
        item.setAttribute('role', 'button');
        item.style.cursor = 'pointer';
        item.innerHTML = `
          <div class="d-flex align-items-center gap-3">
            <span class="rounded-3 fw-bold d-inline-flex align-items-center justify-content-center bg-white border" style="width: 42px; height: 42px; font-size: 0.85rem;">${initials}</span>
            <div>
              <div class="fw-bold small">${c.username}</div>
              <small class="text-muted" style="font-size: 0.74rem;">Cuenta: ${c.account_number} · Saldo: $${formatMoney(c.balance)}</small>
            </div>
          </div>
          <div class="d-flex align-items-center gap-2">
            <span class="badge rounded-pill text-dark" style="background: ${parseFloat(c.balance) > 0 ? '#d9f99d' : '#f4f4f5'}; font-size: 0.7rem;">
              ${parseFloat(c.balance) > 0 ? 'Con saldo' : 'En $0.00'}
            </span>
            <i class="bi bi-chevron-right text-muted small"></i>
          </div>
        `;
        item.addEventListener('click', () => {
          document.querySelectorAll('.admin-client-item').forEach(el => el.classList.remove('active'));
          item.classList.add('active');
          selectClient(c);
        });
        adminClientList.appendChild(item);
      });

      selectClient(list[0]);
    }

    async function loadClients() {
      const res = await nbApi('admin_clients');
      if (res.status && res.clients) {
        clientsData = res.clients;
        renderClientsList(clientsData);
      } else {
        adminClientList.innerHTML = `<p class="text-danger small py-3 mb-0">${res.message || 'Error al cargar clientes.'}</p>`;
      }
    }

    adminSearchInput.addEventListener('input', function () {
      const term = adminSearchInput.value.toLowerCase().trim();
      const filtered = clientsData.filter(c =>
        c.username.toLowerCase().includes(term) ||
        String(c.phone || '').toLowerCase().includes(term) ||
        String(c.account_number || '').toLowerCase().includes(term)
      );
      renderClientsList(filtered);
    });

    deleteClientBtn.addEventListener('click', async function () {
      if (!selectedClient || deleteClientBtn.disabled) return;
      if (!confirm(`¿Seguro que deseas eliminar permanentemente la cuenta de ${selectedClient.username}?`)) return;

      const res = await nbApi('admin_delete_client', { user_id: selectedClient.id });
      showAdminAlert(res.message, res.status);
      if (res.status) {
        await loadClients();
      }
    });

    document.getElementById('adminLogoutBtn').addEventListener('click', async () => {
      await nbApi('logout');
      window.location.href = 'login.php';
    });

    await loadClients();
  });

  </script>

<?php require_once __DIR__ . '/partials/scripts.php'; ?>

