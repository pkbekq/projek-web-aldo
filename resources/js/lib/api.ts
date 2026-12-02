export class ApiError extends Error {
    status: number;

    constructor(message: string, status: number) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
    }
}

function readCookie(name: string): string {
    const match = document.cookie.match(new RegExp(`(?:^|; )${name}=([^;]*)`));

    return match ? decodeURIComponent(match[1]) : '';
}

async function request<T>(url: string, init: RequestInit): Promise<T> {
    const response = await fetch(url, {
        credentials: 'same-origin',
        ...init,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': readCookie('XSRF-TOKEN'),
            ...Object.fromEntries(new Headers(init.headers)),
        },
    });

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const message =
            response.status === 429
                ? 'Terlalu banyak permintaan. Coba lagi sebentar lagi.'
                : ((data as { message?: string }).message ??
                  'Terjadi kesalahan. Coba lagi.');

        throw new ApiError(message, response.status);
    }

    return data as T;
}

export function getJson<T>(url: string): Promise<T> {
    return request<T>(url, { method: 'GET' });
}

export function postJson<T>(
    url: string,
    body: Record<string, unknown>,
): Promise<T> {
    return request<T>(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(body),
    });
}
