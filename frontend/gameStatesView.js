import { api } from './api.js';
import { escapeHtml } from './utils.js';

export async function loadGameStates(app, callbacks) {
    const data = await api('game-states');
    renderGameStates(app, callbacks, data.gameStates || []);
}

function renderGameStates(app, callbacks, gameStates) {
    app.innerHTML = `
        <div class="page-wrapper">
            <main class="right-panel">
                <div class="right-header">
                    <h2>Zaimportowane stany gry</h2>
                    <button id="backToMain" class="script-btn">Strona glowna</button>
                </div>
                ${gameStates.length === 0 ? '<p>Brak zapisanych stanow gry.</p>' : `
                    <table class="scripts-table">
                        <tr>
                            <th>ID</th>
                            <th>Data</th>
                            <th>Zwycieski zespol</th>
                            <th>JSON</th>
                            <th>Akcje</th>
                        </tr>
                        ${gameStates.map((state) => `
                            <tr>
                                <td>${state.id}</td>
                                <td>${escapeHtml(state.created_at)}</td>
                                <td>${escapeHtml(state.winning_team)}</td>
                                <td><textarea readonly rows="6">${escapeHtml(state.state_json)}</textarea></td>
                                <td class="action-buttons">
                                    <button class="script-btn" data-action="toggle-state" data-id="${state.id}">Zmien</button>
                                    <button class="script-btn" data-action="delete-state" data-id="${state.id}">Usun</button>
                                </td>
                            </tr>
                        `).join('')}
                    </table>
                `}
            </main>
        </div>
    `;

    document.querySelector('#backToMain').addEventListener('click', callbacks.onShowScripts);

    const table = app.querySelector('.scripts-table');
    if (!table) return;

    table.addEventListener('click', async (event) => {
        const button = event.target.closest('button[data-action]');
        if (!button) return;

        if (button.dataset.action === 'toggle-state') {
            await api(`game-states/${button.dataset.id}`, { method: 'PUT', body: '{}' });
        }
        if (button.dataset.action === 'delete-state') {
            await api(`game-states/${button.dataset.id}`, { method: 'DELETE' });
        }

        await loadGameStates(app, callbacks);
    });
}
