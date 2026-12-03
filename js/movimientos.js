/**
 * Vista de movimientos (movimientos.html): tabla responsiva vía AJAX, filtros dinámicos y soporte de consulta admin.
 */
document.addEventListener('DOMContentLoaded', async () => {
  const params = new URLSearchParams(window.location.search);
  const inspectedUserId = params.get('user_id');

  const user = await UI.initProtectedShell({
    allowedRoles: inspectedUserId ? ['admin'] : ['client', 'admin'],
    activePage: inspectedUserId ? 'clientes' : 'movimientos',
  });
  if (!user) return;

  // Si un administrador entra a movimientos.html sin user_id, dirigir al panel de clientes
  if (user.role === 'admin' && !inspectedUserId) {
    window.location.replace('clientes.html');
    return;
  }

  const alertBox = document.getElementById('movementsAlert');
  const adminContextBanner = document.getElementById('adminClientBanner');
  const adminContextText = document.getElementById('adminClientBannerText');
  const adminBackLink = document.getElementById('adminClientBackLink');
  const searchInput = document.getElementById('movementSearch');
  const filterButtons = document.querySelectorAll('[data-mov-filter]');
  const tbody = document.getElementById('movementsTableBody');
  const emptyBox = document.getElementById('movementsEmptyState');
  const totalInEl = document.getElementById('movTotalIn');
  const totalOutEl = document.getElementById('movTotalOut');
  const totalCountEl = document.getElementById('movTotalCount');
  const btnRefresh = document.getElementById('btnRefreshMovements');
  const btnExportCsv = document.getElementById('btnExportCsv');

  let allMovements = [];
  let activeFilter = 'ALL';

  const applyFilters = () => {
    const filtered = UI.filterMovements(allMovements, activeFilter, searchInput.value);
    UI.renderMovementsTable(filtered, tbody, emptyBox);
  };

  const updateSummaryStats = (items) => {
    let totalIn = 0;
    let totalOut = 0;
    items.forEach((mov) => {
      const amt = Number(mov.cantidad || 0);
      if (String(mov.tipo_movimiento).toUpperCase() === 'ENVIADA') {
        totalOut += amt;
      } else {
        totalIn += amt;
      }
    });
    if (totalInEl) totalInEl.textContent = UI.formatMoney(totalIn);
    if (totalOutEl) totalOutEl.textContent = UI.formatMoney(totalOut);
    if (totalCountEl) totalCountEl.textContent = String(items.length);
  };

  const loadMovements = async () => {
    UI.clearAlert(alertBox);
    if (btnRefresh) UI.setButtonLoading(btnRefresh, true, 'Actualizando...');

    const res = inspectedUserId
      ? await Api.getAdminClientDetail(inspectedUserId)
      : await Api.getMovements();

    if (btnRefresh) UI.setButtonLoading(btnRefresh, false);

    if (!res.status) {
      UI.showAlert(alertBox, res.message || 'No se pudieron obtener los movimientos.', 'danger');
      allMovements = [];
      applyFilters();
      return;
    }

    if (inspectedUserId && res.client && adminContextBanner) {
      adminContextBanner.classList.remove('d-none');
      adminContextText.textContent = `Consultando historial de @${res.client.username} · Cuenta ${UI.formatAccountNumber(res.client.account_number, false)} · Saldo ${UI.formatMoney(res.client.balance)}`;
      const headingEl = document.querySelector('main h2');
      if (headingEl) headingEl.textContent = `Movimientos de @${res.client.username}`;
      if (adminBackLink) {
        adminBackLink.setAttribute('href', `cliente-detalle.html?user_id=${encodeURIComponent(inspectedUserId)}`);
      }
    }

    allMovements = Array.isArray(res.movements) ? res.movements : [];
    updateSummaryStats(allMovements);
    applyFilters();
  };

  UI.bindFilterPills(filterButtons, 'data-mov-filter', (nextFilter) => {
    activeFilter = nextFilter;
    applyFilters();
  });

  searchInput.addEventListener('input', applyFilters);

  if (btnRefresh) {
    btnRefresh.addEventListener('click', loadMovements);
  }

  if (btnExportCsv) {
    btnExportCsv.addEventListener('click', () => {
      if (allMovements.length === 0) {
        UI.showToast('No hay movimientos para exportar.', 'warning');
        return;
      }
      const headers = ['Fecha', 'Tipo', 'Monto', 'Origen Usuario', 'Origen Cuenta', 'Destinatario Usuario', 'Destinatario Cuenta'];
      const rows = allMovements.map((m) => [
        m.fecha,
        m.tipo_movimiento,
        m.cantidad,
        m.origen_usuario,
        m.origen_cuenta,
        m.destinatario_usuario,
        m.destinatario_cuenta,
      ]);
      const csvContent = [headers, ...rows]
        .map((row) => row.map((cell) => `"${String(cell ?? '').replace(/"/g, '""')}"`).join(','))
        .join('\r\n');
      const blob = new Blob([`\uFEFF${csvContent}`], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = `bestbank-movimientos-${new Date().toISOString().slice(0, 10)}.csv`;
      document.body.appendChild(link);
      link.click();
      link.remove();
      URL.revokeObjectURL(url);
      UI.showToast('Estado de cuenta CSV descargado.', 'success');
    });
  }

  await loadMovements();
});
