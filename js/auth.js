/**
 * Lógica de autenticación y registro (index.html y registro.html) vía AJAX.
 */
document.addEventListener('DOMContentLoaded', async () => {
  const loginForm = document.getElementById('loginForm');
  const registerForm = document.getElementById('registerForm');

  // Toggle reutilizable para mostrar/ocultar contraseña
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const inputId = btn.getAttribute('data-toggle-password');
      const input = document.getElementById(inputId);
      if (!input) return;
      const isPassword = input.type === 'password';
      input.type = isPassword ? 'text' : 'password';
      btn.setAttribute('aria-pressed', String(isPassword));
      btn.textContent = isPassword ? 'Ocultar' : 'Mostrar';
    });
  });

  if (loginForm) {
    initLoginForm(loginForm);
  }

  if (registerForm) {
    initRegisterForm(registerForm);
  }

  // Redirigir si ya existe sesión activa (sin bloquear los listeners del formulario)
  const sessionCheck = await Api.getSession();
  if (sessionCheck.status && sessionCheck.user) {
    window.location.replace(sessionCheck.user.role === 'admin' ? 'clientes.html' : 'inicio.html');
  }
});

function initLoginForm(form) {
  const alertBox = document.getElementById('loginAlert');
  const usernameInput = document.getElementById('loginUsername');
  const passwordInput = document.getElementById('loginPassword');
  const submitBtn = document.getElementById('btnLoginSubmit');

  // Mensajes informativos según parámetros de navegación
  const params = new URLSearchParams(window.location.search);
  const reason = params.get('reason');
  if (reason === 'session_expired') {
    UI.showAlert(alertBox, 'Tu sesión expiró o no has iniciado sesión. Ingresa tus credenciales.', 'warning');
  } else if (reason === 'logged_out') {
    UI.showAlert(alertBox, 'Has cerrado sesión correctamente.', 'info');
  } else if (params.get('registered') === '1') {
    const acc = params.get('account');
    const msg = acc
      ? `Cuenta creada correctamente. Tu número de cuenta asignado es ${acc}. Ya puedes iniciar sesión.`
      : 'Cuenta creada correctamente. Ya puedes iniciar sesión.';
    UI.showAlert(alertBox, msg, 'success');
  }

  const prefillUser = params.get('user');
  if (prefillUser) {
    usernameInput.value = prefillUser;
    passwordInput.focus();
  }

  [usernameInput, passwordInput].forEach((el) => {
    el.addEventListener('input', () => UI.setFieldError(el, ''));
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    UI.clearAlert(alertBox);
    UI.clearFormValidation(form);

    const username = usernameInput.value.trim();
    const password = passwordInput.value;
    let valid = true;

    if (!username) {
      UI.setFieldError(usernameInput, 'Ingresa tu nombre de usuario.');
      valid = false;
    }
    if (!password) {
      UI.setFieldError(passwordInput, 'Ingresa tu contraseña.');
      valid = false;
    }
    if (!valid) return;

    UI.setButtonLoading(submitBtn, true, 'Validando...');
    const res = await Api.login(username, password);
    UI.setButtonLoading(submitBtn, false);

    if (!res.status || !res.user) {
      UI.showAlert(alertBox, res.message || 'No se pudo iniciar sesión.', 'danger');
      return;
    }

    const destination = res.user.role === 'admin' ? 'clientes.html' : 'inicio.html';
    window.location.replace(destination);
  });
}

function initRegisterForm(form) {
  const alertBox = document.getElementById('registerAlert');
  const usernameInput = document.getElementById('regUsername');
  const phoneInput = document.getElementById('regPhone');
  const passwordInput = document.getElementById('regPassword');
  const chkAdmin = document.getElementById('chkAdmin');
  const adminCodeWrapper = document.getElementById('adminCodeWrapper');
  const adminCodeInput = document.getElementById('regAdminCode');
  const submitBtn = document.getElementById('btnRegisterSubmit');

  // Control condicional dinámico del rol (cliente vs administrador)
  const syncAdminField = () => {
    const isAdmin = chkAdmin.checked;
    if (isAdmin) {
      adminCodeWrapper.classList.remove('d-none');
      adminCodeInput.setAttribute('required', 'required');
      adminCodeInput.focus();
    } else {
      adminCodeWrapper.classList.add('d-none');
      adminCodeInput.removeAttribute('required');
      adminCodeInput.value = '';
      UI.setFieldError(adminCodeInput, '');
    }
  };

  chkAdmin.addEventListener('change', syncAdminField);
  syncAdminField();

  [usernameInput, phoneInput, passwordInput, adminCodeInput].forEach((el) => {
    el.addEventListener('input', () => UI.setFieldError(el, ''));
  });

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    UI.clearAlert(alertBox);
    UI.clearFormValidation(form);

    const username = usernameInput.value.trim();
    const rawPhone = phoneInput.value.trim();
    const digitsPhone = rawPhone.replace(/\D+/g, '');
    const password = passwordInput.value;
    const isAdmin = chkAdmin.checked;
    const adminCode = adminCodeInput.value.trim();

    let valid = true;

    if (!/^[a-zA-Z0-9_.-]{3,30}$/.test(username)) {
      UI.setFieldError(
        usernameInput,
        'El usuario debe tener entre 3 y 30 caracteres (letras, números, _, ., -).'
      );
      valid = false;
    }

    if (digitsPhone.length < 10 || digitsPhone.length > 15) {
      UI.setFieldError(phoneInput, 'Ingresa un número telefónico válido de 10 a 15 dígitos.');
      valid = false;
    }

    if (password.length < 4) {
      UI.setFieldError(passwordInput, 'La contraseña debe tener al menos 4 caracteres.');
      valid = false;
    }

    if (isAdmin && !adminCode) {
      UI.setFieldError(adminCodeInput, 'Ingresa el código de verificación de administrador.');
      valid = false;
    }

    if (!valid) return;

    UI.setButtonLoading(submitBtn, true, 'Creando cuenta...');
    const res = await Api.register({
      username,
      password,
      phone: digitsPhone,
      is_admin: isAdmin,
      admin_code: adminCode,
    });
    UI.setButtonLoading(submitBtn, false);

    if (!res.status) {
      UI.showAlert(alertBox, res.message || 'No fue posible completar el registro.', 'danger');
      return;
    }

    UI.showToast(res.message, 'success', 'Registro completado');
    const accDisplay = res.account_formatted || res.account_number;
    const accParam = accDisplay ? `&account=${encodeURIComponent(accDisplay)}` : '';
    window.location.href = `index.html?registered=1${accParam}&user=${encodeURIComponent(username)}`;
  });
}
