const API_BASE = 'http://localhost:8081/index.php?route=';

export async function api(route, options = {}) {
    const response = await fetch(API_BASE + route, {
        credentials: 'include',
        headers: {
            'Content-Type': 'application/json',
            ...(options.headers || {})
        },
        ...options
    });

    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        throw new Error(data.error || 'Blad API');
    }
    return data;
}
