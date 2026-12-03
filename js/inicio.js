/**
 * Panel principal del cliente (inicio.html): saldo, número de cuenta, accesos rápidos y actividad reciente vía AJAX.
 */
document.addEventListener('DOMContentLoaded', async () => {
  const user = await UI.initProtectedShell({
    allowedRoles: ['client'],
    activePage: 'inicio',
  });
  if (!user) return;

  const alertBox = document.getElementById('dashboardAlert');
  const greetingEl = document.getElementById('dashboardGreeting');
  const balanceValueEl = document.getElementById('balanceValue');
  const accountNumberEl = document.getElementById('accountNumberValue');
  const incomeMonthEl = document.getElementById('incomeMonthValue');
  const expenseMonthEl = document.getElementById('expenseMonthValue');
  const totalMovCountEl = document.getElementById('totalMovCount');
  const netBalanceMonthEl = document.getElementById('netBalanceMonth');
  const recentListEl = document.getElementById('recentMovementsList');
  const recentEmptyEl = document.getElementById('recentMovementsEmpty');
  const btnToggleBalance = document.getElementById('btnToggleBalance');
  const btnCopyAccount = document.getElementById('btnCopyAccount');

  let balanceHidden = false;
  const currentBalance = Number(user.balance || 0);

  if (greetingEl) {
    greetingEl.textContent = `Hola, ${user.username}`;
  }
  if (accountNumberEl) {
    accountNumberEl.textContent = UI.formatAccountNumber(user.account_number, false);
  }

  const renderBalance = () => {
    if (!balanceValueEl) return;
    balanceValueEl.textContent = balanceHidden ? '$ ••••••' : UI.formatMoney(currentBalance, false);
  };
  renderBalance();

  if (btnToggleBalance) {
    btnToggleBalance.addEventListener('click', () => {
      balanceHidden = !balanceHidden;
      btnToggleBalance.setAttribute('aria-pressed', String(balanceHidden));
      btnToggleBalance.textContent = balanceHidden ? 'Mostrar saldo' : 'Ocultar saldo';
      renderBalance();
    });
  }

  if (btnCopyAccount) {
    btnCopyAccount.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(String(user.account_number || ''));
        UI.showToast('Número de cuenta copiado al portapapeles.', 'success');
      } catch (_err) {
        UI.showToast(`Tu número de cuenta es ${user.account_number}`, 'info');
      }
    });
  }

  // Cargar movimientos recientes y resumen mensual vía AJAX
  const movRes = await Api.getMovements();
  if (!movRes.status) {
    UI.showAlert(alertBox, movRes.message || 'No se pudieron cargar los movimientos recientes.', 'warning');
    return;
  }

  const movements = Array.isArray(movRes.movements) ? movRes.movements : [];
  const now = new Date();
  const currentMonth = now.getMonth();
  const currentYear = now.getFullYear();

  let monthlyIncome = 0;
  let monthlyExpense = 0;

  movements.forEach((mov) => {
    const dt = new Date(String(mov.fecha || '').replace(' ', 'T'));
    const isThisMonth = !Number.isNaN(dt.getTime()) && dt.getMonth() === currentMonth && dt.getFullYear() === currentYear;
    const amt = Number(mov.cantidad || 0);
    if (isThisMonth) {
      if (mov.tipo_movimiento === 'ENVIADA') {
        monthlyExpense += amt;
      } else {
        monthlyIncome += amt;
      }
    }
  });

  if (incomeMonthEl) incomeMonthEl.textContent = UI.formatMoney(monthlyIncome);
  if (expenseMonthEl) expenseMonthEl.textContent = UI.formatMoney(monthlyExpense);
  if (totalMovCountEl) totalMovCountEl.textContent = String(movements.length);
  if (netBalanceMonthEl) {
    const net = monthlyIncome - monthlyExpense;
    netBalanceMonthEl.textContent = `${net >= 0 ? '+' : '−'}${UI.formatMoney(Math.abs(net))}`;
  }

  renderRecentMovements(movements.slice(0, 5), recentListEl, recentEmptyEl);
});

function renderRecentMovements(items, listEl, emptyEl) {
  if (!listEl) return;
  if (!items || items.length === 0) {
    listEl.innerHTML = '';
    if (emptyEl) emptyEl.classList.remove('d-none');
    return;
  }
  if (emptyEl) emptyEl.classList.add('d-none');

  listEl.innerHTML = items
    .map((mov) => {
      const tipo = String(mov.tipo_movimiento || '').toUpperCase();
      const amountNum = Number(mov.cantidad || 0);

      let title = '';
      let subtitle = '';
      let initials = 'BB';
      let tone = 'tone-navy';
      let amountClass = 'amount-positive';
      let prefix = '+';

      if (tipo === 'DEPOSITO') {
        title = 'Depósito a tu cuenta';
        subtitle = `Depósito (${UI.escapeHtml(mov.origen_cuenta)}) · ${UI.escapeHtml(UI.formatDate(mov.fecha))}`;
        initials = 'DP';
        tone = 'tone-green';
      } else if (tipo === 'RECIBIDA') {
        title = `Recibido de @${UI.escapeHtml(mov.origen_usuario)}`;
        subtitle = `Transferencia recibida · ${UI.escapeHtml(UI.formatDate(mov.fecha))}`;
        initials = UI.getInitials(mov.origen_usuario);
        tone = UI.getToneClass(mov.origen_usuario);
      } else {
        title = `Enviado a @${UI.escapeHtml(mov.destinatario_usuario)}`;
        subtitle = `Transferencia enviada · ${UI.escapeHtml(UI.formatDate(mov.fecha))}`;
        initials = UI.getInitials(mov.destinatario_usuario);
        tone = UI.getToneClass(mov.destinatario_usuario);
        amountClass = 'amount-negative';
        prefix = '−';
      }

      return `
        <li class="list-group-item px-0 py-3 d-flex align-items-center gap-3 bg-transparent border-bottom">
          <span class="avatar-soft ${tone}">${UI.escapeHtml(initials)}</span>
          <div class="flex-grow-1 min-width-0">
            <div class="fw-semibold text-truncate">${title}</div>
            <small class="text-muted-bank d-block text-truncate">${subtitle}</small>
          </div>
          <span class="text-nowrap ${amountClass}">${prefix} ${UI.escapeHtml(UI.formatMoney(amountNum))}</span>
        </li>
      `;
    })
    .join('');
}
