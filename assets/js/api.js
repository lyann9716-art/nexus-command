const config = window.NEXUS_CONFIG ?? {};
let csrfToken = config.csrfToken ?? '';

export class ApiError extends Error {
    constructor(message, status = 0) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
    }
}

async function request(path, options = {}) {
    const headers = new Headers(options.headers ?? {});
    headers.set('Accept', 'application/json');
    headers.set('X-CSRF-Token', csrfToken);

    const requestOptions = {
        method: options.method ?? 'GET',
        credentials: 'same-origin',
        headers
    };

    if (options.body !== undefined) {
        headers.set('Content-Type', 'application/json');
        requestOptions.body = JSON.stringify(options.body);
    }

    let response;
    try {
        response = await fetch(path, requestOptions);
    } catch (error) {
        throw new ApiError('Unable to reach the Nexus server. Check your connection and try again.');
    }

    let payload;
    try {
        payload = await response.json();
    } catch (error) {
        throw new ApiError('The Nexus server returned an invalid response.', response.status);
    }

    if (!response.ok || payload.success !== true) {
        throw new ApiError(payload.error ?? 'The request could not be completed.', response.status);
    }

    return payload.data ?? {};
}

export const Api = {
    get(path) {
        return request(path);
    },
    post(path, body = {}) {
        return request(path, { method: 'POST', body });
    },
    setCsrfToken(token) {
        if (typeof token === 'string' && token.length > 0) {
            csrfToken = token;
        }
    }
};
