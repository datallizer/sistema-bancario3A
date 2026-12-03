'use strict';

/**
 * Capa de comunicación asíncrona AJAX (Fetch API) con el backend PHP.
 */
window.AppAPI = (() => {
    const API_URL = '../backend/controllers/ApiController.php';

    async function request(action, data = {}, options = {}) {
        const { redirectOnAuthError = true } = options;

        if (window.location.protocol === 'file:') {
            return {
                status: false,
                message: 'Abre el proyecto desde un servidor web con PHP (por ejemplo http://localhost/equipo4/frontend/index.html) en lugar de abrir el archivo local directamente.'
            };
        }

        try {
            const response = await fetch(`${API_URL}?action=${encodeURIComponent(action)}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify(data)
            });

            let payload;
            try {
                payload = await response.json();
            } catch {
                return {
                    status: false,
                    message: 'Respuesta inválida del servidor. Verifique que PHP esté ejecutándose correctamente.'
                };
            }

            if (response.status === 401 && payload && payload.auth === false && redirectOnAuthError) {
                window.location.replace('index.html?expired=1');
                return payload;
            }

            return payload;
        } catch (err) {
            return {
                status: false,
                message: 'No se pudo conectar con el servidor. Verifique que Apache/PHP y MySQL estén activos.'
            };
        }
    }

    return {
        register: (payload) => request('register', payload, { redirectOnAuthError: false }),
        login: (username, password) => request('login', { username, password }, { redirectOnAuthError: false }),
        logout: () => request('logout', {}, { redirectOnAuthError: false }),
        getSession: () => request('session_info', {}, { redirectOnAuthError: false }),
        searchClients: (query) => request('search_clients', { query }),
        transfer: (target, amount) => request('transfer', { target, amount }),
        deposit: (amount, code) => request('deposit', { amount, code }),
        getHistory: () => request('history'),
        getAdminClients: (query = '') => request('admin_clients', { query }),
        getClientDetails: (userId) => request('client_details', { user_id: userId }),
        deleteClient: (userId) => request('delete_client', { user_id: userId })
    };
})();
