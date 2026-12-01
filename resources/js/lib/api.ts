type ApiError = Error & {
    status?: number;
    errors?: Record<string, string[]>;
};

/**
 * Wrapper fetch() untuk endpoint JSON Laravel.
 * - Menyisipkan header X-XSRF-TOKEN dari cookie agar lolos proteksi CSRF.
 * - Melempar error berisi status dan errors (validasi 422) agar mudah ditampilkan.
 */
export async function apiFetch<T = unknown>(url: string, options: RequestInit = {}): Promise<T> {
    const headers = new Headers(options.headers);
    headers.set('Accept', 'application/json');
    headers.set('X-Requested-With', 'XMLHttpRequest');

    const token = document.cookie
        .split('; ')
        .find((row) => row.startsWith('XSRF-TOKEN='))
        ?.split('=')[1];

    if (token) {
        headers.set('X-XSRF-TOKEN', decodeURIComponent(token));
    }

    const response = await fetch(url, {
        ...options,
        headers,
        credentials: 'same-origin',
    });

    const payload = await response.json().catch(() => null);

    if (!response.ok) {
        const error = new Error(payload?.message ?? 'Terjadi kesalahan saat memproses data.') as ApiError;
        error.status = response.status;
        error.errors = payload?.errors;
        throw error;
    }

    return payload as T;
}
