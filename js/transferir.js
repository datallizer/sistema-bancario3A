/**
 * Vista de transferencias (transferir.html): búsqueda asíncrona de destinatarios, validación SMS y transferencia vía AJAX.
 */
document.addEventListener('DOMContentLoaded', async () => {
  const user = await UI.initProtectedShell({
    allowedRoles: ['client'],
    activePage: 'transferir',
  });
  if (!user) return;

  const form = document.getElementById('transferForm');
  const alertBox = document.getElementById('transferAlert');
  const smsBanner = document.getElementById('transferSmsBanner');
  const currentBalanceDisplay = document.getElementById('transferCurrentBalance');
  const searchInput = document.getElementById('recipientSearch');
  const resultsDropdown = document.getElementById('recipientResults');
  const recipientPreview = document.getElementById('recipientPreview');
  const recipientAvatar = document.getElementById('recipientAvatar');
  const recipientNameEl = document.getElementById('recipientPreviewName');
  const recipientAccEl = document.getElementById('recipientPreviewAccount');
  const btnClearRecipient = document.getElementById('btnClearRecipient');
  const amountInput = document.getElementById('transferAmount');
  const smsCodeInput = document.getElementById('transferSmsCode');
  const btnSendSms = document.getElementById('btnSendTransferSms');
  const btnSubmit = document.getElementById('btnSubmitTransfer');
  const btnConfirmModal = document.getElementById('btnConfirmTransferModal');

  const summaryRecipient = document.getElementById('summaryTransferRecipient');
  const summaryAmount = document.getElementById('summaryTransferAmount');
  const summaryTotal = document.getElementById('summaryTransferTotal');
  const summaryRemaining = document.getElementById('summaryTransferRemaining');

  const modalRecipient = document.getElementById('modalTransferRecipient');
  const modalAmount = document.getElementById('modalTransferAmount');
  const modalSmsCode = document.getElementById('modalTransferSmsCode');

  let currentBalance = Number(user.balance || 0);
  let selectedRecipient = null;
  let searchDebounce = null;
  let searchSeq = 0;

  const syncBalanceDisplay = () => {
    if (currentBalanceDisplay) {
      currentBalanceDisplay.textContent = UI.formatMoney(currentBalance);
    }
  };

  const getTargetValue = () => {
    if (selectedRecipient) {
      return selectedRecipient.account_number;
    }
    return searchInput.value.trim();
  };

  const syncSummary = () => {
    const targetLabel = selectedRecipient
      ? `@${selectedRecipient.username} (${UI.formatAccountNumber(selectedRecipient.account_number, true)})`
      : searchInput.value.trim() || 'Por definir';
    const val = parseFloat(amountInput.value);
    const validAmount = Number.isFinite(val) && val > 0 ? val : 0;
    const remaining = currentBalance - validAmount;

    if (summaryRecipient) summaryRecipient.textContent = targetLabel;
    if (summaryAmount) summaryAmount.textContent = UI.formatMoney(validAmount);
    if (summaryTotal) summaryTotal.textContent = UI.formatMoney(validAmount);
    if (summaryRemaining) {
      summaryRemaining.textContent = UI.formatMoney(remaining);
      summaryRemaining.classList.toggle('text-danger', remaining < 0);
    }
  };

  const hideDropdown = () => {
    resultsDropdown.classList.add('d-none');
    resultsDropdown.innerHTML = '';
  };

  const selectRecipient = (clientObj) => {
    selectedRecipient = clientObj;
    searchInput.value = `${clientObj.username} (${clientObj.account_number})`;
    UI.setFieldError(searchInput, '');
    hideDropdown();

    if (recipientPreview) {
      recipientPreview.classList.remove('d-none');
      recipientAvatar.textContent = UI.getInitials(clientObj.username);
      recipientAvatar.className = `avatar-soft ${UI.getToneClass(clientObj.username)}`;
      recipientNameEl.textContent = `@${clientObj.username}`;
      recipientAccEl.textContent = `Cuenta ${UI.formatAccountNumber(clientObj.account_number, false)}`;
    }
    syncSummary();
  };

  const clearRecipient = () => {
    selectedRecipient = null;
    if (recipientPreview) recipientPreview.classList.add('d-none');
    syncSummary();
  };

  if (btnClearRecipient) {
    btnClearRecipient.addEventListener('click', () => {
      searchInput.value = '';
      clearRecipient();
      searchInput.focus();
    });
  }

  // Búsqueda asíncrona de destinatarios con AJAX
  searchInput.addEventListener('input', () => {
    selectedRecipient = null;
    if (recipientPreview) recipientPreview.classList.add('d-none');
    UI.setFieldError(searchInput, '');
    syncSummary();

    const query = searchInput.value.trim();
    clearTimeout(searchDebounce);

    if (query.length < 1) {
      hideDropdown();
      return;
    }

    searchDebounce = setTimeout(async () => {
      const seq = ++searchSeq;
      resultsDropdown.classList.remove('d-none');
      resultsDropdown.innerHTML = `
        <div class="p-3 text-center small text-muted-bank">
          <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
          Buscando clientes...
        </div>
      `;

      const res = await Api.searchClients(query);
      if (seq !== searchSeq) return;
      if (!res.status) {
        resultsDropdown.innerHTML = `<div class="p-3 small text-danger">${UI.escapeHtml(res.message || 'Error al buscar.')}</div>`;
        return;
      }

      const items = Array.isArray(res.results) ? res.results : [];
      if (items.length === 0) {
        resultsDropdown.innerHTML = '<div class="p-3 small text-muted-bank">No se encontraron clientes coincidentes.</div>';
        return;
      }

      resultsDropdown.innerHTML = items
        .map(
          (item, index) => `
          <button type="button" class="autocomplete-item" data-result-index="${index}">
            <div>
              <strong class="d-block small">@${UI.escapeHtml(item.username)}</strong>
              <small class="text-muted-bank">${UI.escapeHtml(UI.formatAccountNumber(item.account_number, false))}</small>
            </div>
            <span class="badge text-bg-light border">Seleccionar</span>
          </button>
        `
        )
        .join('');

      resultsDropdown.querySelectorAll('[data-result-index]').forEach((btn) => {
        btn.addEventListener('click', () => {
          const idx = Number(btn.getAttribute('data-result-index'));
          if (items[idx]) selectRecipient(items[idx]);
        });
      });
    }, 250);
  });

  document.addEventListener('click', (event) => {
    if (!event.target.closest('.recipient-search-wrapper')) {
      hideDropdown();
    }
  });

  [amountInput, smsCodeInput].forEach((el) => {
    el.addEventListener('input', () => {
      UI.setFieldError(el, '');
      syncSummary();
    });
  });

  syncBalanceDisplay();
  syncSummary();

  const validateAmountField = () => {
    const raw = amountInput.value.trim();
    const amount = parseFloat(raw);
    if (!raw || !Number.isFinite(amount) || amount <= 0) {
      UI.setFieldError(amountInput, 'Ingresa una cantidad mayor a $0.00 MXN.');
      return null;
    }
    if (!/^\d+(\.\d{1,2})?$/.test(raw)) {
      UI.setFieldError(amountInput, 'El monto puede tener máximo 2 decimales.');
      return null;
    }
    if (amount > currentBalance) {
      UI.setFieldError(amountInput, `Saldo insuficiente. Disponible: ${UI.formatMoney(currentBalance)}.`);
      return null;
    }
    return amount;
  };

  // Solicitar código SMS de validación para transferencia
  btnSendSms.addEventListener('click', async () => {
    UI.clearAlert(alertBox);
    const target = getTargetValue();

    let valid = true;
    if (!target) {
      UI.setFieldError(searchInput, 'Selecciona o escribe el usuario o número de cuenta destinatario.');
      valid = false;
    }
    const amount = validateAmountField();
    if (amount === null) {
      valid = false;
    }
    if (!valid) return;

    UI.setButtonLoading(btnSendSms, true, 'Enviando...');
    const res = await Api.sendSmsCode({
      operation: 'transfer',
      target,
      amount,
    });
    UI.setButtonLoading(btnSendSms, false);

    if (!res.status) {
      UI.showAlert(alertBox, res.message || 'No se pudo enviar el código SMS.', 'danger');
      return;
    }

    const smsMsg = `${res.message} Código SMS para pruebas: ${res.demo_code}`;
    UI.showToast(smsMsg, 'info', 'SMS BestBank$');
    if (smsBanner) {
      UI.showAlert(smsBanner, smsMsg, 'info');
    }
  });

  // Validar campos y abrir modal de confirmación
  form.addEventListener('submit', (event) => {
    event.preventDefault();
    UI.clearAlert(alertBox);
    UI.clearFormValidation(form);

    const target = getTargetValue();
    const smsCode = smsCodeInput.value.trim();

    let valid = true;
    if (!target) {
      UI.setFieldError(searchInput, 'Indica el usuario o cuenta destinatario.');
      valid = false;
    }
    const amount = validateAmountField();
    if (amount === null) {
      valid = false;
    }
    if (!/^\d{6}$/.test(smsCode)) {
      UI.setFieldError(smsCodeInput, 'Ingresa el código de validación SMS de 6 dígitos.');
      valid = false;
    }

    if (!valid) return;

    if (modalRecipient) {
      modalRecipient.textContent = selectedRecipient
        ? `@${selectedRecipient.username} (${selectedRecipient.account_number})`
        : target;
    }
    if (modalAmount) modalAmount.textContent = UI.formatMoney(amount);
    if (modalSmsCode) modalSmsCode.textContent = smsCode;

    UI.openModal('confirmTransferModal');
  });

  // Ejecutar transferencia vía AJAX
  btnConfirmModal.addEventListener('click', async () => {
    const target = getTargetValue();
    const amount = parseFloat(amountInput.value);
    const smsCode = smsCodeInput.value.trim();

    UI.setButtonLoading(btnConfirmModal, true, 'Transfiriendo...');
    UI.setButtonLoading(btnSubmit, true, 'Procesando...');

    const res = await Api.transfer(target, amount, smsCode);

    UI.setButtonLoading(btnConfirmModal, false);
    UI.setButtonLoading(btnSubmit, false);
    UI.closeModal('confirmTransferModal');

    if (!res.status) {
      UI.showAlert(alertBox, res.message || 'No se pudo completar la transferencia.', 'danger');
      UI.showToast(res.message || 'Error en la transferencia.', 'danger');
      return;
    }

    if (typeof res.balance !== 'undefined') {
      currentBalance = Number(res.balance);
    } else {
      currentBalance -= amount;
    }

    form.reset();
    UI.clearFormValidation(form);
    clearRecipient();
    if (smsBanner) UI.clearAlert(smsBanner);
    syncBalanceDisplay();
    syncSummary();

    UI.showAlert(alertBox, res.message, 'success');
    UI.showToast(res.message, 'success', 'Transferencia realizada');
  });
});
