async function nbApi(action, data = {}) {
  const res = await fetch(`controllers/ApiController.php?action=${action}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action, ...data })
  });
  return await res.json();
}

document.addEventListener('DOMContentLoaded', () => {
  // 1. Mostrar/ocultar contraseña en Login
  const toggleLoginPass = document.getElementById('toggleLoginPass');
  const loginPass = document.getElementById('loginPass');
  if (toggleLoginPass && loginPass) {
    toggleLoginPass.addEventListener('click', () => {
      const isPass = loginPass.type === 'password';
      loginPass.type = isPass ? 'text' : 'password';
      toggleLoginPass.innerHTML = isPass
        ? '<i class="bi bi-eye-slash"></i>'
        : '<i class="bi bi-eye"></i>';
    });
  }

  // 2. Login real contra ApiController.php
  const loginForm = document.getElementById('loginForm');
  const loginAlert = document.getElementById('loginAlert');
  if (loginForm) {
    loginForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const username = document.getElementById('loginUser').value.trim();
      const password = document.getElementById('loginPass').value;

            const res = await nbApi('login', { username, password });
      if (res.status) {
        window.location.href = (res.user && res.user.role === 'admin') ? 'admin.php' : 'dashboard.php';
      } else if (loginAlert) {
        loginAlert.textContent = res.message || 'Credenciales incorrectas.';
        loginAlert.classList.remove('d-none');
      }
    });
  }

  // 3. Registro real contra ApiController.php
  const registerForm = document.getElementById('registerForm');
  const registerAlert = document.getElementById('registerAlert');
  if (registerForm) {
    registerForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const username = document.getElementById('regUsername').value.trim();
      const phone = document.getElementById('regPhone').value.trim();
      const password = document.getElementById('regPassword').value;
      const admin_code = document.getElementById('regAdminCode').value.trim();
      const is_admin = admin_code.length > 0;

      const res = await nbApi('register', { username, phone, password, is_admin, admin_code });
      if (registerAlert) {
        registerAlert.classList.remove('d-none', 'alert-danger', 'alert-success');
        registerAlert.classList.add(res.status ? 'alert-success' : 'alert-danger');
        registerAlert.textContent = res.message || (res.status ? 'Cuenta creada.' : 'Error al registrar.');
      }
      if (res.status) {
        setTimeout(() => { window.location.href = 'login.php'; }, 1200);
      }
    });
  }

  // 4. Cerrar sesión
  const logoutBtn = document.getElementById('logoutBtn');
  if (logoutBtn) {
    logoutBtn.addEventListener('click', async () => {
      await nbApi('logout');
      window.location.href = 'login.php';
    });
  }

  // 5. Ocultar/mostrar saldo en Dashboard
  const toggleBalanceBtn = document.getElementById('toggleBalanceBtn');
  const balanceDisplay = document.getElementById('balanceDisplay');
  if (toggleBalanceBtn && balanceDisplay) {
    let hidden = false;
    const originalHTML = balanceDisplay.innerHTML;
    toggleBalanceBtn.addEventListener('click', () => {
      hidden = !hidden;
      balanceDisplay.innerHTML = hidden ? '$ ••••••' : originalHTML;
      toggleBalanceBtn.innerHTML = hidden
        ? '<i class="bi bi-eye-slash"></i>'
        : '<i class="bi bi-eye"></i>';
    });
  }

  // 6. Transferencia real contra ApiController.php
  const transferForm = document.getElementById('transferForm');
  const transferToast = document.getElementById('transferToast');
  if (transferForm && transferToast) {
    transferForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const target = document.getElementById('destTarget').value.trim();
      const amount = parseFloat(document.getElementById('destAmount').value || 0);

      const res = await nbApi('transfer', { target, amount });
      transferToast.classList.remove('d-none', 'alert-success', 'alert-danger');
      transferToast.classList.add(res.status ? 'alert-success' : 'alert-danger');
      transferToast.textContent = res.message;
      if (res.status) transferForm.reset();
    });
  }

    // 7. Depósito real contra ApiController.php (depositos.php)
  const depositForm = document.getElementById('depositForm');
  const depositAlert = document.getElementById('depositAlert');
  const depositAmountInput = document.getElementById('depositAmount');
  const depositCodeInput = document.getElementById('depositCode');
  const use5000Btn = document.getElementById('use5000Btn');
  const summaryDepositAmount = document.getElementById('summaryDepositAmount');
  const summaryDepositTotal = document.getElementById('summaryDepositTotal');

  function updateDepositSummary() {
    const val = parseFloat(depositAmountInput?.value || 0);
    const formatted = `$${val.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} MXN`;
    if (summaryDepositAmount) summaryDepositAmount.textContent = formatted;
    if (summaryDepositTotal) summaryDepositTotal.textContent = formatted;
  }

  if (depositAmountInput) {
    depositAmountInput.addEventListener('input', updateDepositSummary);
  }

  if (use5000Btn && depositAmountInput) {
    use5000Btn.addEventListener('click', () => {
      depositAmountInput.value = '5000';
      if (depositCodeInput && !depositCodeInput.value) {
        depositCodeInput.value = 'DEP-5000-MXN';
      }
      updateDepositSummary();
    });
  }

  if (depositForm && depositAlert) {
    depositForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const code = depositCodeInput.value.trim();
      const amount = parseFloat(depositAmountInput.value || 0);

      const res = await nbApi('deposit', { code, amount });
      depositAlert.classList.remove('d-none', 'alert-success', 'alert-danger');
      depositAlert.classList.add(res.status ? 'alert-success' : 'alert-danger');
      depositAlert.textContent = res.message;

      if (res.status) {
        depositForm.reset();
        updateDepositSummary();
        const sessionRes = await nbApi('session_info');
        const balEl = document.getElementById('depositCurrentBalance');
        if (sessionRes.status && balEl) {
          const newBal = parseFloat(sessionRes.user.balance).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
          balEl.textContent = `$${newBal}`;
        }
      }
    });
  }


  // 8. Cargar movimientos reales en Actividad
  const movementsList = document.getElementById('movementsList');
  if (movementsList) {
    (async () => {
      const res = await nbApi('movements');
      if (!res.status || !res.movements || res.movements.length === 0) {
        movementsList.innerHTML = '<p class="text-muted small py-3 mb-0">No tienes movimientos registrados aún.</p>';
        return;
      }
      movementsList.innerHTML = '';
      res.movements.forEach((m) => {
        const isOut = m.tipo_movimiento === 'ENVIADA';
        const typeAttr = isOut ? 'gasto' : 'ingreso';
        const sign = isOut ? '-' : '+';
        const title = isOut
          ? `Enviado a ${m.destinatario_usuario}`
          : (m.tipo_movimiento === 'RECIBIDA'
              ? `Recibido de ${m.origen_usuario}`
              : `Depósito (Código ${m.origen_cuenta})`);
        const initial = title.charAt(0).toUpperCase();
        const badgeStyle = isOut
          ? 'background: #09090b; color: #fff;'
          : 'background: #b4f056; color: #09090b;';
        const amountColor = isOut ? '' : 'style="color: #65a30d;"';

        movementsList.innerHTML += `
          <div class="movement-item d-flex justify-content-between align-items-center py-3 border-bottom" data-type="${typeAttr}">
            <div class="d-flex align-items-center gap-3">
              <span class="rounded-3 fw-bold d-inline-flex align-items-center justify-content-center" style="width: 42px; height: 42px; ${badgeStyle}">${initial}</span>
              <div>
                <div class="fw-bold small">${title}</div>
                <small class="text-muted" style="font-size: 0.75rem;">${m.fecha}</small>
              </div>
            </div>
            <span class="fw-bold small" ${amountColor}>${sign} $${parseFloat(m.cantidad).toFixed(2)}</span>
          </div>`;
      });
    })();
  }

  // 9. Filtro de movimientos en Actividad
  const filterMovementType = document.getElementById('filterMovementType');
  if (filterMovementType) {
    filterMovementType.addEventListener('change', () => {
      const val = filterMovementType.value;
      document.querySelectorAll('.movement-item').forEach((item) => {
        item.style.display = (val === 'all' || item.dataset.type === val) ? 'flex' : 'none';
      });
    });
  }

  // 10. Interactividad restante (Tarjetas, Perfil, Metas)
  const toggleCardDataBtn = document.getElementById('toggleCardDataBtn');
  const cardNumberText = document.getElementById('cardNumberText');
  const cardExpText = document.getElementById('cardExpText');
  const cardCvvText = document.getElementById('cardCvvText');
  if (toggleCardDataBtn && cardNumberText) {
    let visible = false;
    toggleCardDataBtn.addEventListener('click', () => {
      visible = !visible;
      cardNumberText.textContent = visible ? '4532 8910 2345 4821' : '•••• •••• •••• 4821';
      cardExpText.textContent = visible ? '09/29' : '••/••';
      cardCvvText.textContent = visible ? '814' : '•••';
      toggleCardDataBtn.innerHTML = visible
        ? '<i class="bi bi-eye-slash me-1"></i> Ocultar datos'
        : '<i class="bi bi-eye me-1"></i> Mostrar datos';
    });
  }

  const freezeCardSwitch = document.getElementById('freezeCardSwitch');
  const virtualCardEl = document.getElementById('virtualCardEl');
  if (freezeCardSwitch && virtualCardEl) {
    freezeCardSwitch.addEventListener('change', () => {
      virtualCardEl.style.opacity = freezeCardSwitch.checked ? '0.45' : '1';
    });
  }

  const copyClabeBtn = document.getElementById('copyClabeBtn');
  const clabeNumber = document.getElementById('clabeNumber');
  if (copyClabeBtn && clabeNumber) {
    copyClabeBtn.addEventListener('click', () => {
      navigator.clipboard?.writeText(clabeNumber.textContent.replace(/\s+/g, ''));
      copyClabeBtn.innerHTML = '<i class="bi bi-check2 me-2"></i>CLABE copiada';
      setTimeout(() => {
        copyClabeBtn.innerHTML = '<i class="bi bi-copy me-2"></i>Copiar CLABE';
      }, 2000);
    });
  }

  document.querySelectorAll('.btn-goal-add').forEach((btn) => {
    btn.addEventListener('click', () => {
      const bar = document.getElementById(btn.dataset.goal);
      if (!bar) return;
      const current = parseInt(bar.style.width, 10) || 0;
      bar.style.width = `${Math.min(100, current + 10)}%`;
    });
  });
});
