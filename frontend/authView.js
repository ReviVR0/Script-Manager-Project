import { api } from './api.js';
import { escapeHtml, showMessage } from './utils.js';

export function renderAuth(app, callbacks, mode = 'login', message = '') {
    document.body.className = 'auth-page';
    app.innerHTML = `
        <div class="panel">
            <h3>${mode === 'login' ? 'Logowanie' : 'Rejestracja'}</h3>
            <p id="message" class="message">${escapeHtml(message)}</p>
            <form id="authForm">
                <label>Nazwa uzytkownika:</label>
                <input type="text" name="userName" required minlength="5" pattern="[A-Za-z0-9]+">

                <label>Haslo:</label>
                <input type="password" name="passwd" required minlength="5">

                <button type="submit" class="script-btn">${mode === 'login' ? 'Zaloguj' : 'Utworz konto'}</button>
                <button type="button" id="switchAuth" class="script-btn sub-btn">
                    ${mode === 'login' ? 'Rejestracja' : 'Logowanie'}
                </button>
            </form>
        </div>
    `;

    document.querySelector('#switchAuth').addEventListener('click', () => {
        renderAuth(app, callbacks, mode === 'login' ? 'register' : 'login');
    });

    document.querySelector('#authForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = new FormData(event.target);

        try {
            const route = mode === 'login' ? 'auth/login' : 'auth/register';
            const data = await api(route, {
                method: 'POST',
                body: JSON.stringify({
                    userName: form.get('userName'),
                    passwd: form.get('passwd')
                })
            });

            if (mode === 'register') {
                renderAuth(app, callbacks, 'login', data.message);
                return;
            }

            callbacks.onLogin(data.userId);
        } catch (error) {
            showMessage(error.message);
        }
    });
}
