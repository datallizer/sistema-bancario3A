/**
 * Vista de detalle de cliente (cliente-detalle.html): perfil, saldo, historial de movimientos y eliminación (saldo $0.00).
 */
document.addEventListener('DOMContentLoaded', async () => {
  const user = await UI.initProtectedShell({
    allowedRoles: ['admin'],
    activePage: 'clientes',
  });
  if (!user) return;

  const params = new URLSearchParams(window.location.search);
  const clientUserId = Number(params.get('user_id') || params.get('id') || 0);
  if (!clientUserId) {
    window.location.replace('clientes.html');
    return;
  }

  const alertBox = document.getElementById('detailAlert');
  const avatarEl = document.getElementById('detailAvatar');
  const usernameEl = document.getElementById('detailUsername');
  const phoneEl = document.getElementById('detailPhone');
  const accountEl = document.getElementById('detailAccountNumber');
  const balanceEl = document.getElementById('detailBalance');
  const createdAtEl = document.getElementById('detailCreatedAt');
  const linkFullMovements = document.getElementById('linkClientMovementsView');
  const btnDeleteClient = document.getElementById('btnOpenDeleteClient');
  const deleteHintEl = document.getElementById('detailDeleteHint');
  const btnConfirmDelete = document.getElementById('btnConfirmDetailDelete');
  const deleteModalClientName = document.getElementById('detailDeleteClientName');

  const searchInput = document.getElementById('detailMovementSearch');
  const filterButtons = document.querySelectorAll('[data-detail-filter]');
  const tbody = document.getElementById('detailMovementsBody');
  const emptyBox = document.getElementById('detailMovementsEmpty');

  let currentClient = null;
  let allMovements = [];
  let activeFilter = 'ALL';

  const applyMovementFilters = () => {
    const filtered = UI.filterMovements(allMovements, activeFilter, searchInput.value);
    UI.renderMovementsTable(filtered, tbody, emptyBox);
  };

  const res = await Api.getAdminClientDetail(clientUserId);
  if (!res.status || !res.client) {
    UI.showAlert(alertBox, res.message || 'No se pudo cargar la información del cliente.', 'danger');
    if (btnDeleteClient) btnDeleteClient.disabled = true;
    applyMovementFilters();
    return;
  }

  currentClient = res.client;
  allMovements = Array.isArray(res.movements) ? res.movements : [];

  const balanceNum = Number(currentClient.balance || 0);
  const canDelete = Math.abs(balanceNum) <= 0.001;

  if (avatarEl) {
    avatarEl.textContent = UI.getInitials(currentClient.username);
    avatarEl.className = `avatar-soft ${UI.getToneClass(currentClient.username)}`;
  }
  if (usernameEl) usernameEl.textContent = `@${currentClient.username}`;
  if (phoneEl) phoneEl.textContent = currentClient.phone || '—';
  if (accountEl) accountEl.textContent = UI.formatAccountNumber(currentClient.account_number, false);
  if (balanceEl) balanceEl.textContent = UI.formatMoney(balanceNum);
  if (createdAtEl) createdAtEl.textContent = UI.formatDate(currentClient.created_at);
  if (linkFullMovements) {
    linkFullMovements.setAttribute('href', `movimientos.html?user_id=${encodeURIComponent(clientUserId)}`);
  }

  if (btnDeleteClient) {
    btnDeleteClient.disabled = !canDelete;
    if (deleteHintEl) {
      deleteHintEl.textContent = canDelete
        ? 'La cuenta tiene saldo en $0.00 y puede ser eliminada.'
        : 'Para eliminar esta cuenta, su saldo debe estar en $0.00 MXN.';
    }
    btnDeleteClient.addEventListener('click', () => {
      if (!canDelete) return;
      if (deleteModalClientName) deleteModalClientName.textContent = `@${currentClient.username}`;
      UI.openModal('deleteDetailClientModal');
    });
  }

  if (btnConfirmDelete) {
    btnConfirmDelete.addEventListener('click', async () => {
      UI.setButtonLoading(btnConfirmDelete, true, 'Eliminando...');
      const delRes = await Api.deleteClient(clientUserId);
      UI.setButtonLoading(btnConfirmDelete, false);
      UI.closeModal('deleteDetailClientModal');

      if (!delRes.status) {
        UI.showAlert(alertBox, delRes.message || 'No se pudo eliminar al cliente.', 'danger');
        return;
      }

      window.location.replace('clientes.html?deleted=1');
    });
  }

  UI.bindFilterPills(filterButtons, 'data-detail-filter', (nextFilter) => {
    activeFilter = nextFilter;
    applyMovementFilters();
  });

  if (searchInput) {
    searchInput.addEventListener('input', applyMovementFilters);
  }

  applyMovementFilters();
});
