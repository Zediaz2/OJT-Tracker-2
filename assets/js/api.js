const getMeta = (name) => document.querySelector(`meta[name="${name}"]`)?.content || '';

export function getBaseUrl() {
    return getMeta('base-url').replace(/\/+$/, '');
}

export function getCsrfToken() {
    return getMeta('csrf-token');
}

export async function apiRequest(endpoint, options = {}) {
    const base = getBaseUrl();
    const url = `${base}/${endpoint.replace(/^\/+/, '')}`;
    const headers = new Headers(options.headers || {});

    if (options.method && options.method.toUpperCase() !== 'GET') {
        headers.set('X-CSRF-Token', getCsrfToken());
    }

    const res = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers,
    });

    const payload = await res.json().catch(() => null);
    if (!payload || typeof payload !== 'object') {
        throw new Error(`Unexpected server response (${res.status}).`);
    }
    if (!res.ok || !payload.ok) {
        throw new Error(payload.error || `Request failed (${res.status}).`);
    }
    return payload.data || {};
}

export function apiGet(endpoint) {
    return apiRequest(endpoint, { method: 'GET' });
}

export function apiPost(endpoint, data = {}) {
    return apiRequest(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
    });
}

export function apiPostForm(endpoint, formData) {
    return apiRequest(endpoint, {
        method: 'POST',
        body: formData,
    });
}

export function showAlert(el, message, type = 'error') {
    if (!el) return;
    el.textContent = message;
    el.className = `alert show ${type}`;
}

export function hideAlert(el) {
    if (!el) return;
    el.textContent = '';
    el.className = 'alert';
}
