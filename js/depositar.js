/**
 * Vista de depósito (depositar.html): validación en cliente, envío de código SMS y confirmación vía AJAX.
 */
document.addEventListener('DOMContentLoaded', async () => {
  const user = await UI.initProtectedShell({
    allowedRoles: ['client'],
    activePage: 'depositar',
  });
  if (!user) return;

  const form = document.getElementById('depositForm');
  const alertBox = document.getElementById('depositAlert');
  const smsBanner = document.getElementById('depositSmsBanner');
  const accountDisplay = document.getElementById('depositAccountDisplay');
  const currentBalanceDisplay = document.getElementById('depositCurrentBalance');
  const amountInput = document.getElementById('depositAmount');
  const codeInput = document.getElementById('depositCode');
  const btnSendSms = document.getElementById('btnSendDepositSms');
  const btnSubmit = document.getElementById('btnSubmitDeposit');
  const btnConfirmModal = document.getElementById('btnConfirmDepositModal');

  const summaryAmount = document.getElementById('summaryDepositAmount');
  const summaryTotal = document.getElementById('summaryDepositTotal');
  const summaryNewBalance = document.getElementById('summaryDepositNewBalance');
  const modalAmount = document.getElementById('modalDepositAmount');
  const modalAccount = document.getElementById('modalDepositAccount');
  const modalCode = document.getElementById('modalDepositCode');

  let currentBalance = Number(user.balance || 0);

  const syncAccountHeader = () => {
    if (accountDisplay) {
      accountDisplay.textContent = UI.formatAccountNumber(user.account_number, false);
    }
    if (currentBalanceDisplay) {
      currentBalanceDisplay.textContent = UI.formatMoney(currentBalance);
    }
  };

  const syncSummary = () => {
    const val = parseFloat(amountInput.value);
    const validAmount = Number.isFinite(val) && val > 0 ? val : 0;
    if (summaryAmount) summaryAmount.textContent = UI.formatMoney(validAmount);
    if (summaryTotal) summaryTotal.textContent = UI.formatMoney(validAmount);
    if (summaryNewBalance) summaryNewBalance.textContent = UI.formatMoney(currentBalance + validAmount);
  };

  syncAccountHeader();
  syncSummary();

  [amountInput, codeInput].forEach((el) => {
    el.addEventListener('input', () => {
      UI.setFieldError(el, '');
      syncSummary();
    });
  });

  const validateAmountInput = (errorMessageIfInvalid) => {
    const raw = amountInput.value.trim();
    const amount = parseFloat(raw);
    if (!raw || !Number.isFinite(amount) || amount <= 0) {
      UI.setFieldError(amountInput, errorMessageIfInvalid);
      return null;
    }
    if (!/^\d+(\.\d{1,2})?$/.test(raw)) {
      UI.setFieldError(amountInput, 'El monto puede tener máximo 2 decimales.');
      return null;
    }
    return amount;
  };

  // Solicitar código SMS vía AJAX
  btnSendSms.addEventListener('click', async () => {
    UI.clearAlert(alertBox);
    const amount = validateAmountInput(
      'Primero ingresa una cantidad válida mayor a $0.00 antes de solicitar el código SMS.'
    );

    if (amount === null) {
      amountInput.focus();
      return;
    }
    UI.setFieldError(amountInput, '');

    UI.setButtonLoading(btnSendSms, true, 'Enviando...');
    const res = await Api.sendSmsCode({
      operation: 'deposit',
      amount,
    });
    UI.setButtonLoading(btnSendSms, false);

    if (!res.status) {
      UI.showAlert(alertBox, res.message || 'No se pudo generar el código SMS.', 'danger');
      return;
    }

    const smsMsg = `${res.message} Código de validación para pruebas: ${res.demo_code}`;
    UI.showToast(smsMsg, 'info', 'SMS BestBank$');
    if (smsBanner) {
      UI.showAlert(smsBanner, smsMsg, 'info');
    }
  });

  // Validar formulario y abrir modal Bootstrap de confirmación
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    UI.clearAlert(alertBox);
    UI.clearFormValidation(form);

    const amount = validateAmountInput('Ingresa un monto numérico mayor a $0.00 MXN.');
    const code = codeInput.value.trim();
    let valid = amount !== null;

    if (!code) {
      UI.setFieldError(codeInput, 'Ingresa el código de validación enviado por SMS.');
      valid = false;
    }

    if (!valid) return;

    if (modalAmount) modalAmount.textContent = UI.formatMoney(amount);
    if (modalAccount) modalAccount.textContent = UI.formatAccountNumber(user.account_number, false);
    if (modalCode) modalCode.textContent = code;

    UI.openModal('confirmDepositModal');
  });

  // Confirmar depósito vía AJAX desde el modal
  btnConfirmModal.addEventListener('click', async () => {
    const amount = parseFloat(amountInput.value);
    const code = codeInput.value.trim();

    UI.setButtonLoading(btnConfirmModal, true, 'Acreditando...');
    UI.setButtonLoading(btnSubmit, true, 'Procesando...');

    const res = await Api.deposit(amount, code);

    UI.setButtonLoading(btnConfirmModal, false);
    UI.setButtonLoading(btnSubmit, false);
    UI.closeModal('confirmDepositModal');

    if (!res.status) {
      UI.showAlert(alertBox, res.message || 'No se pudo procesar el depósito.', 'danger');
      UI.showToast(res.message || 'Error al realizar el depósito.', 'danger');
      return;
    }

    if (typeof res.balance !== 'undefined') {
      currentBalance = Number(res.balance);
    } else {
      currentBalance += amount;
    }

    form.reset();
    UI.clearFormValidation(form);
    if (smsBanner) UI.clearAlert(smsBanner);
    syncAccountHeader();
    syncSummary();

    UI.showAlert(alertBox, res.message, 'success');
    UI.showToast(res.message, 'success', 'Depósito acreditado');
  });
});
