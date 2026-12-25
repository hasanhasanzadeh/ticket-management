const TOKEN_KEY = 'ticket_token';

export function getToken() {
    return localStorage.getItem(TOKEN_KEY);
}

export function setToken(token) {
    if (token) {
        localStorage.setItem(TOKEN_KEY, token);
    } else {
        localStorage.removeItem(TOKEN_KEY);
    }
}

export async function api(path, options = {}) {
    const headers = {
        Accept: 'application/json',
        ...(options.body instanceof FormData ? {} : { 'Content-Type': 'application/json' }),
        ...(options.headers || {}),
    };

    const token = getToken();
    if (token) {
        headers.Authorization = `Bearer ${token}`;
    }

    const response = await fetch(`/api/v1${path}`, {
        ...options,
        headers,
        body: options.body instanceof FormData || typeof options.body === 'string'
            ? options.body
            : options.body
                ? JSON.stringify(options.body)
                : undefined,
    });

    if (options.raw) {
        return response;
    }

    const payload = await response.json().catch(() => ({
        success: false,
        message: 'Unexpected response from the server.',
        data: null,
        errors: null,
    }));

    if (!response.ok) {
        const error = new Error(payload.message || 'Request failed.');
        error.status = response.status;
        error.errors = payload.errors;
        throw error;
    }

    return payload;
}
