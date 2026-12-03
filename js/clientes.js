/**
 * Panel de administrador (clientes.html): listado dinámico de clientes, búsqueda, detalle y eliminación (saldo $0.00).
 */
document.addEventListener('DOMContentLoaded', async () => {
  const user = await UI.initProtectedShell({
    allowedRoles: ['admin'],
    activePage: 'clientes',
  });
  if (!user) return;

  const alertBox = document.getElementById('clientsAlert');
  const searchInput = document.getElementById('clientSearch');
  const filterButtons = document.querySelectorAll('[data-client-filter]');
  const tbody = document.getElementById('clientsTableBody');
  const emptyBox = document.getElementById('clientsEmptyState');
  const kpiTotalClients = document.getElementById('kpiTotalClients');
  const kpiTotalBalance = document.getElementById('kpiTotalBalance');
  const kpiZeroBalance = document.getElementById('kpiZeroBalance');
  const btnRefresh = document.getElementById('btnRefreshClients');

  const deleteModalClientName = document.getElementById('deleteModalClientName');
  const deleteModalClientAccount = document.getElementById('deleteModalClientAccount');
  const btnConfirmDelete = document.getElementById('btnConfirmDeleteClient');

  let allClients = [];
  let activeFilter = 'ALL';
  let pendingDeleteClient = null;

  const params = new URLSearchParams(window.location.search);
  if (params.get('deleted') === '1') {
    UI.showAlert(alertBox, 'Cliente eliminado correctamente de la plataforma.', 'success');
  }

  const updateKpis = (clients) => {
    const total = clients.length;
    const sumBalance = clients.reduce((acc, c) => acc + Number(c.balance || 0), 0);
    const zeroCount = clients.filter((c) => Math.abs(Number(c.balance || 0)) <= 0.001).length;

    if (kpiTotalClients) kpiTotalClients.textContent = String(total);
    if (kpiTotalBalance) kpiTotalBalance.textContent = UI.formatMoney(sumBalance);
    if (kpiZeroBalance) kpiZeroBalance.textContent = String(zeroCount);
  };

  const renderTable = () => {
    const query = (searchInput.value || '').trim().toLowerCase();
    const filtered = allClients.filter((client) => {
      const bal = Number(client.balance || 0);
      const isZero = Math.abs(bal) <= 0.001;

      if (activeFilter === 'ZERO' && !isZero) return false;
      if (activeFilter === 'WITH_BALANCE' && isZero) return false;

      if (!query) return true;
      const haystack = [client.username, client.phone, client.account_number, client.balance]
        .join(' ')
        .toLowerCase();
      return haystack.includes(query);
    });

    if (filtered.length === 0) {
      tbody.innerHTML = '';
      emptyBox.classList.remove('d-none');
      return;
    }

    emptyBox.classList.add('d-none');
    tbody.innerHTML = filtered
      .map((client) => {
        const bal = Number(client.balance || 0);
        const isZero = Math.abs(bal) <= 0.001;
        const tone = UI.getToneClass(client.username);
        const initials = UI.getInitials(client.username);
        const detailUrl = `cliente-detalle.html?user_id=${encodeURIComponent(client.id)}`;

        const deleteBtnHtml = isZero
          ? `<button type="button" class="btn btn-sm btn-outline-danger" data-delete-id="${UI.escapeHtml(client.id)}">Eliminar</button>`
          : `<button type="button" class="btn btn-sm btn-outline-secondary" disabled title="Requiere saldo en $0.00 para eliminar">Eliminar</button>`;

        return `
          <tr>
            <td>
              <div class="d-flex align-items-center gap-3">
                <span class="avatar-soft ${tone}">${UI.escapeHtml(initials)}</span>
                <div>
                  <strong class="d-block">@${UI.escapeHtml(client.username)}</strong>
                  <small class="text-muted-bank">ID #${UI.escapeHtml(client.id)}</small>
                </div>
              </div>
            </td>
            <td class="text-nowrap">${UI.escapeHtml(client.phone || '—')}</td>
            <td class="text-nowrap font-monospace">${UI.escapeHtml(UI.formatAccountNumber(client.account_number, false))}</td>
            <td class="text-nowrap fw-semibold ${isZero ? 'text-muted-bank' : 'amount-positive'}">${UI.escapeHtml(UI.formatMoney(bal))}</td>
            <td>
              ${
                isZero
                  ? '<span class="badge rounded-pill text-bg-light border text-secondary">Saldo $0.00</span>'
                  : '<span class="badge rounded-pill badge-mov-deposit">Con fondos</span>'
              }
            </td>
            <td class="text-end text-nowrap">
              <div class="d-inline-flex gap-2">
                <a href="${detailUrl}" class="btn btn-sm btn-bank-outline">Ver detalle</a>
                ${deleteBtnHtml}
              </div>
            </td>
          </tr>
        `;
      })
      .join('');

    tbody.querySelectorAll('[data-delete-id]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const id = Number(btn.getAttribute('data-delete-id'));
        const client = allClients.find((c) => Number(c.id) === id);
        if (!client) return;
        pendingDeleteClient = client;
        if (deleteModalClientName) deleteModalClientName.textContent = `@${client.username}`;
        if (deleteModalClientAccount) {
          deleteModalClientAccount.textContent = UI.formatAccountNumber(client.account_number, false);
        }
        UI.openModal('deleteClientModal');
      });
    });
  };

  const loadClients = async () => {
    UI.clearAlert(alertBox);
    if (btnRefresh) UI.setButtonLoading(btnRefresh, true, 'Actualizando...');

    const res = await Api.getAdminClients();
    if (btnRefresh) UI.setButtonLoading(btnRefresh, false);

    if (!res.status) {
      UI.showAlert(alertBox, res.message || 'No se pudo cargar la lista de clientes.', 'danger');
      allClients = [];
      updateKpis([]);
      renderTable();
      return;
    }

    allClients = Array.isArray(res.clients) ? res.clients : [];
    updateKpis(allClients);
    renderTable();
  };

  filterButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      filterButtons.forEach((other) => other.classList.remove('active'));
      btn.classList.add('active');
      activeFilter = btn.getAttribute('data-client-filter') || 'ALL';
      renderTable();
    });
  });

  searchInput.addEventListener('input', renderTable);

  if (btnRefresh) {
    btnRefresh.addEventListener('click', loadClients);
  }

  btnConfirmDelete.addEventListener('click', async () => {
    if (!pendingDeleteClient) return;

    UI.setButtonLoading(btnConfirmDelete, true, 'Eliminando...');
    const res = await Api.deleteClient(pendingDeleteClient.id);
    UI.setButtonLoading(btnConfirmDelete, false);
    UI.closeModal('deleteClientModal');

    if (!res.status) {
      UI.showAlert(alertBox, res.message || 'No fue posible eliminar al cliente.', 'danger');
      UI.showToast(res.message || 'Error al eliminar cliente.', 'danger');
      return;
    }

    allClients = allClients.filter((c) => Number(c.id) !== Number(pendingDeleteClient.id));
    pendingDeleteClient = null;
    updateKpis(allClients);
    renderTable();

    UI.showAlert(alertBox, res.message, 'success');
    UI.showToast(res.message, 'success', 'Cliente eliminado');
  });

  await loadClients();
});
