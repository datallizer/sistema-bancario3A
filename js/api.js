/**
 * Capa centralizada de comunicación asíncrona (AJAX) con el backend PHP.
 */
const Api = (() => {
  const ENDPOINT = 'Backend/controllers/ApiController.php';

  async function request(action, payload = null, method = 'POST', options = {}) {
    const { redirectOnAuthError = true } = options;

    if (window.location.protocol === 'file:') {
      return {
        status: false,
        message: 'Abre el proyecto desde un servidor web con PHP (por ejemplo http://localhost/respaldo/index.html) en lugar de abrir el archivo local directamente.',
      };
    }

    const url = `${ENDPOINT}?action=${encodeURIComponent(action)}`;
    const fetchOptions = {
      method,
      credentials: 'same-origin',
      headers: {
        Accept: 'application/json',
      },
    };

    if (method !== 'GET' && payload !== null) {
      fetchOptions.headers['Content-Type'] = 'application/json; charset=utf-8';
      fetchOptions.body = JSON.stringify({ action, ...payload });
    }

    try {
      const response = await fetch(url, fetchOptions);
      const rawText = await response.text();
      let parsed;

      try {
        parsed = JSON.parse(rawText);
      } catch (_parseErr) {
        return {
          status: false,
          message: 'Error al procesar la respuesta del servidor. Verifique que PHP y MySQL estén activos.',
        };
      }

      if (response.status === 401 && parsed && parsed.auth === false && redirectOnAuthError) {
        window.location.replace('index.html?reason=session_expired');
        return parsed;
      }

      if (!response.ok && typeof parsed.status === 'undefined') {
        return {
          status: false,
          message: parsed.message || `Error HTTP ${response.status} al comunicarse con el servidor.`,
        };
      }

      return parsed;
    } catch (_networkErr) {
      return {
        status: false,
        message: 'No se pudo establecer conexión con el servidor. Verifique su red o servidor local.',
      };
    }
  }

  return {
    login: (username, password) => request('login', { username, password }, 'POST', { redirectOnAuthError: false }),
    register: (payload) => request('register', payload, 'POST', { redirectOnAuthError: false }),
    logout: () => request('logout', {}, 'POST', { redirectOnAuthError: false }),
    getSession: () => request('session_info', null, 'GET', { redirectOnAuthError: false }),
    searchClients: (query) => request('search_clients', { query }),
    sendSmsCode: (payload) => request('send_sms_code', payload),
    deposit: (amount, code) => request('deposit', { amount, code }),
    transfer: (target, amount, smsCode) => request('transfer', { target, amount, sms_code: smsCode }),
    getMovements: () => request('movements', null, 'GET'),
    getAdminClients: (query = '') => request('admin_clients', query ? { query } : null, query ? 'POST' : 'GET'),
    getAdminClientDetail: (userId) => request('admin_client_detail', { user_id: Number(userId) }),
    deleteClient: (userId) => request('admin_delete_client', { user_id: Number(userId) }),
  };
})();
