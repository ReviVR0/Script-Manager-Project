export function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

export async function readFile(input) {
    if (!input.files || input.files.length === 0) {
        return '';
    }
    return await input.files[0].text();
}

export function showMessage(text, isSuccess = false) {
    const message = document.querySelector('#message');
    if (!message) return;
    message.textContent = text;
    message.className = isSuccess ? 'message success' : 'message';
}
