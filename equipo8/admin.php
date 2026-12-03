<?php
$pageTitle = 'Gestión de clientes — ByteBank';
$headerTitle = 'Gestión de clientes';
$headerSubtitle = 'Administra las cuentas registradas';
$userName = 'Administrador';
$userInitials = 'AD';

$kpis = [
    [
        'label' => 'Clientes activos',
        'value' => '0',
        'note' => 'Cuentas registradas',
        'icon' => 'bi-people',
    ],
    [
        'label' => 'Saldo administrado',
        'value' => '$0.00',
        'note' => 'Total en cuentas',
        'icon' => 'bi-credit-card',
    ],
    [
        'label' => 'Operaciones hoy',
        'value' => '0',
        'note' => 'Actividad del sistema',
        'icon' => 'bi-arrow-left-right',
    ],
];

$clients = [];

ob_start();
?>
<div class="container-xxl py-4 px-3 px-sm-4 px-lg-5">
  <div class="row g-3 mb-4">
    <?php foreach ($kpis as $index => $kpi): ?>
      <div class="col-sm-4">
        <div class="bb-panel p-4 d-flex align-items-center gap-3 h-100">
          <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width:44px;height:44px;background-color:#e6f5eb;color:#267a50;">
            <i class="bi <?= htmlspecialchars($kpi['icon'], ENT_QUOTES, 'UTF-8') ?> fs-5"></i>
          </span>
          <div class="min-w-0">
            <div class="text-secondary fw-bold" style="font-size:0.6875rem;">
              <?= htmlspecialchars($kpi['label'], ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div id="admin-kpi-<?= $index ?>" class="fw-black fs-4 mt-0" style="letter-spacing:-0.04em;color:#1d3028;">
              <?= htmlspecialchars($kpi['value'], ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div class="fw-semibold" style="font-size:0.625rem;color:#459269;">
              <?= htmlspecialchars($kpi['note'], ENT_QUOTES, 'UTF-8') ?>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Tabla de clientes registrados -->
  <section class="bb-panel">
    <div class="p-4 p-sm-5 border-bottom d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
      <div>
        <h2 class="fw-bolder fs-6 mb-1" style="color:#263830;">Clientes registrados</h2>
        <p class="text-secondary small mb-0" style="font-size:0.75rem;">
          Consulta y administra la información de cada cliente
        </p>
      </div>

      <form id="admin-search-form" method="GET" action="admin.php" class="d-flex align-items-center gap-2">
        <div class="input-group" style="max-width:260px;">
          <span class="input-group-text bg-light border-end-0 rounded-start-3 text-secondary" style="border-color:#dfe6e2;">
            <i class="bi bi-search small"></i>
          </span>
          <input
            type="search"
            id="admin-search-input"
            name="q"
            placeholder="Buscar cliente..."
            class="form-control form-control-sm bg-light border-start-0 rounded-end-3"
            style="min-height:38px;border-color:#dfe6e2;font-size:0.75rem;"
          >
        </div>
      </form>
    </div>

    <div id="admin-alert" class="alert alert-danger mx-4 mt-3 mb-0 py-2 px-3 small fw-semibold rounded-3 d-none" role="alert"></div>

    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" style="min-width:680px;">
        <thead style="background-color:#f8faf8;">
          <tr class="text-uppercase text-secondary" style="font-size:0.625rem;letter-spacing:0.12em;">
            <th class="px-4 py-3 fw-bolder border-0">Cliente</th>
            <th class="px-3 py-3 fw-bolder border-0">Cuenta</th>
            <th class="px-3 py-3 fw-bolder border-0">Saldo</th>
            <th class="px-3 py-3 fw-bolder border-0">Estado</th>
            <th class="px-4 py-3 fw-bolder border-0 text-end">Acciones</th>
          </tr>
        </thead>
        <tbody id="admin-clients-tbody" class="border-top">
          <tr>
            <td colspan="5" class="px-4 py-4 text-center text-secondary small">
              Cargando clientes...
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="px-4 py-3 border-top d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2 text-secondary" style="font-size:0.6875rem;">
      <div id="admin-count-label">
        Mostrando 0 clientes
      </div>
      <div class="d-flex gap-1">
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-2 py-1 px-2" style="font-size:0.6875rem;">Anterior</button>
        <button type="button" class="btn btn-sm rounded-2 py-1 px-2 text-white fw-bold" style="background-color:var(--bb-dark);font-size:0.6875rem;">1</button>
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-2 py-1 px-2" style="font-size:0.6875rem;">2</button>
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-2 py-1 px-2" style="font-size:0.6875rem;">Siguiente</button>
      </div>
    </div>
  </section>
</div>

<script>
  (function () {
    const tbody = document.getElementById('admin-clients-tbody');
    const searchInput = document.getElementById('admin-search-input');
    const searchForm = document.getElementById('admin-search-form');
    const countLabel = document.getElementById('admin-count-label');
    const alertBox = document.getElementById('admin-alert');

    const palettes = ['#dff3e7', '#e7e4fa', '#f9e6d9', '#dcebf6'];
    let allClients = [];

    function showError(msg) {
      if (!alertBox) return;
      alertBox.textContent = msg;
      alertBox.classList.remove('d-none');
    }

    function escapeHtml(str) {
  return String(str ?? '').replace(/[&<>"']/g, function (m) {
    if (m === '&') return '&amp;';
    if (m === '<') return '&lt;';
    if (m === '>') return '&gt;';
    if (m === '"') return '&quot;';
    if (m === "'") return '&#039;';
    return m;
  });
}

    function formatMoney(num) {
      const n = Number(num) || 0;
      return '$' + n.toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
      });
    }

    function getInitials(username) {
      const clean = String(username || 'BB').trim();
      const parts = clean.split(/[\s._-]+/).filter(Boolean);
      return parts.length >= 2
        ? (parts[0][0] + parts[1][0]).toUpperCase()
        : clean.slice(0, 2).toUpperCase();
    }

    function applyAdminUI(u) {
      const username = u.username || 'Administrador';
      const initials = getInitials(username);

      document.querySelectorAll('header .rounded-circle.fw-bolder').forEach(function (badge) {
        if (!badge.querySelector('i')) badge.textContent = initials;
      });
      const headerUserNameEl = document.querySelector('header .d-none.d-sm-block.lh-sm .fw-bold');
      if (headerUserNameEl) headerUserNameEl.textContent = username;
    }

    function updateKpis(clients) {
      const totalClients = clients.length;
      const totalBalance = clients.reduce(function (acc, c) {
        return acc + (Number(c.balance) || 0);
      }, 0);

      const kpi0 = document.getElementById('admin-kpi-0');
      const kpi1 = document.getElementById('admin-kpi-1');
      if (kpi0) kpi0.textContent = totalClients.toLocaleString('en-US');
      if (kpi1) kpi1.textContent = formatMoney(totalBalance);
    }

    function renderClients(list) {
      if (!tbody) return;
      if (!Array.isArray(list) || list.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-4 text-center text-secondary small">No hay clientes registrados para mostrar.</td></tr>';
        if (countLabel) countLabel.textContent = 'Mostrando 0 clientes';
        return;
      }

      const rows = list.map(function (c, idx) {
        const id = c.id ?? '';
        const username = c.username || 'Cliente';
        const phone = c.phone || '';
        const account = c.account_number || '—';
        const balance = formatMoney(c.balance);
        const initials = getInitials(username);
        const bg = palettes[idx % palettes.length];

        return (
          '<tr class="small">' +
            '<td class="px-4 py-3">' +
              '<div class="d-flex align-items-center gap-3">' +
                '<span class="d-inline-flex align-items-center justify-content-center rounded-circle fw-black flex-shrink-0" style="width:36px;height:36px;font-size:0.6875rem;background-color:' + bg + ';color:#30463d;">' +
                  escapeHtml(initials) +
                '</span>' +
                '<div class="min-w-0">' +
                  '<div class="fw-bolder text-truncate" style="color:#2b3c35;">' + escapeHtml(username) + '</div>' +
                  '<div class="text-secondary" style="font-size:0.6875rem;">' + escapeHtml(phone ? ('Tel: ' + phone) : ('@' + username)) + '</div>' +
                '</div>' +
              '</div>' +
            '</td>' +
            '<td class="px-3 py-3 fw-semibold text-secondary">' + escapeHtml(account) + '</td>' +
            '<td class="px-3 py-3 fw-bolder" style="color:#2b3c35;">' + escapeHtml(balance) + '</td>' +
            '<td class="px-3 py-3"><span class="bb-badge-active">Activo</span></td>' +
            '<td class="px-4 py-3 text-end text-nowrap">' +
              '<a href="detail.php?id=' + encodeURIComponent(String(id)) + '" class="fw-bolder text-decoration-none me-2" style="color:#267a50;font-size:0.75rem;">Ver detalle</a>' +
            '</td>' +
          '</tr>'
        );
      }).join('');

      tbody.innerHTML = rows;
      if (countLabel) {
        countLabel.textContent = 'Mostrando ' + list.length + ' de ' + allClients.length + ' clientes';
      }
    }

    function applyFilter() {
      const q = (searchInput?.value || '').trim().toLowerCase();
      if (!q) {
        renderClients(allClients);
        return;
      }
      const filtered = allClients.filter(function (c) {
        const u = String(c.username || '').toLowerCase();
        const acc = String(c.account_number || '').toLowerCase();
        const ph = String(c.phone || '').toLowerCase();
        return u.includes(q) || acc.includes(q) || ph.includes(q);
      });
      renderClients(filtered);
    }

    searchInput?.addEventListener('input', applyFilter);
    searchForm?.addEventListener('submit', function (e) {
      e.preventDefault();
      applyFilter();
    });

    document.addEventListener('DOMContentLoaded', async function () {
      const sessionRes = await bbApi('session_info');
      if (!sessionRes || !sessionRes.status || !sessionRes.user) {
        window.location.href = 'login.php';
        return;
      }
      if (sessionRes.user.role !== 'admin') {
        window.location.href = 'client.php';
        return;
      }
      applyAdminUI(sessionRes.user);

      const res = await bbApi('admin_clients');
      if (!res || !res.status) {
        showError(res?.message || 'No fue posible cargar la lista de clientes.');
        if (tbody) {
          tbody.innerHTML = '<tr><td colspan="5" class="px-4 py-4 text-center text-secondary small">Sin datos disponibles.</td></tr>';
        }
        return;
      }

      allClients = Array.isArray(res.clients) ? res.clients : [];
      updateKpis(allClients);
      renderClients(allClients);
    });
  })();
</script>
<?php
$appContent = ob_get_clean();
$currentScreen = 'admin';
$isAdmin = true;

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/app_shell.php';
require __DIR__ . '/includes/scripts.php';
?>