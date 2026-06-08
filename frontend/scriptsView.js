import { api } from './api.js';
import { escapeHtml, readFile, showMessage } from './utils.js';

let scripts = [];

export async function loadScripts(app, state, callbacks) {
    document.body.className = '';
    const filterForm = document.querySelector('#filterForm');
    const query = filterForm ? new URLSearchParams(new FormData(filterForm)) : new URLSearchParams();
    const data = await api('scripts&' + query.toString());
    scripts = data.scripts || [];
    renderScripts(app, state, callbacks, data.shownCount || scripts.length);
}

function renderScripts(app, state, callbacks, shownCount = 0) {
    document.body.className = '';
    app.innerHTML = `
        <div class="page-wrapper">
            <aside class="left-panel">
                <h2>Panel uzytkownika</h2>
                <p class="welcome-text">Zalogowany jako <strong>Uzytkownik #${escapeHtml(state.currentUser)}</strong></p>
                <button id="logoutBtn" class="script-btn">Wyloguj</button>

                <section class="panel-box">
                    <h3>Dodaj skrypt</h3>
                    <p id="message" class="message"></p>
                    <form id="addScriptForm">
                        <input name="name" placeholder="Nazwa skryptu">
                        <textarea name="script_json" rows="4" placeholder="JSON skryptu"></textarea>
                        <input type="file" name="script_file" accept=".json">
                        <select name="game_type">
                            <option value="Full">Full</option>
                            <option value="Teensyville">Teensyville - od 5 do 6 graczy</option>
                        </select>
                        <button type="submit" class="script-btn">Dodaj</button>
                    </form>
                </section>

                <section class="panel-box">
                    <h3>Importuj stan gry</h3>
                    <form id="gameStateForm">
                        <input type="file" name="game_state_file" accept=".json">
                        <textarea name="state_json" rows="4" placeholder="JSON stanu gry"></textarea>
                        <label for="winning_team">Zwycieski zespol</label>
                        <select id="winning_team" name="winning_team">
                            <option value="">-- Wybierz --</option>
                            <option value="Good">Good</option>
                            <option value="Evil">Evil</option>
                        </select>
                        <button type="submit" class="script-btn">Importuj</button>
                    </form>
                </section>
            </aside>

            <main class="right-panel">
                <div class="right-header">
                    <h2>Twoje skrypty</h2>
                    <div>
                        <button id="showStatesBtn" class="script-btn">Pokaz importy</button>
                        <button id="showStatsBtn" class="script-btn">Statystyki</button>
                    </div>
                </div>

                <section class="panel-box">
                    <h3>Filtruj & sortuj</h3>
                    <form id="filterForm">
                        <div class="form-row">
                            <input type="number" name="minChars" min="0" placeholder="Min postaci">
                            <input type="number" name="maxChars" min="0" placeholder="Max postaci">
                        </div>
                        <input type="text" name="filterChar" placeholder="Postacie (id,id)">
                        <select name="filterGameType">
                            <option value="">Wszystkie gry</option>
                            <option value="Full">Full</option>
                            <option value="Teensyville">Teensyville</option>
                        </select>
                        <select name="sort">
                            <option value="last_used">Ostatnio uzywane</option>
                            <option value="name_asc">Nazwa A-Z</option>
                            <option value="name_desc">Nazwa Z-A</option>
                            <option value="chars_asc">Postacie rosnaco</option>
                            <option value="chars_desc">Postacie malejaco</option>
                        </select>
                        <div class="form-row">
                            <button type="submit" class="script-btn">Zastosuj</button>
                            <button type="button" id="resetFilters" class="script-btn">Reset</button>
                        </div>
                    </form>
                </section>

                <div id="scriptsView">${renderScriptsTable()}</div>
                <p><strong>Wyswietlono:</strong> ${shownCount}</p>
            </main>
        </div>
    `;

    bindScriptEvents(app, state, callbacks);
}

function renderScriptsTable() {
    if (scripts.length === 0) {
        return '<p>Brak skryptow spelniajacych kryteria.</p>';
    }

    return `
        <table class="scripts-table">
            <tr>
                <th>Nazwa</th>
                <th>Typ gry</th>
                <th>JSON</th>
                <th>Akcje</th>
            </tr>
            ${scripts.map((script) => `
                <tr>
                    <td>${escapeHtml(script.name)}</td>
                    <td>${escapeHtml(script.game_type)}</td>
                    <td><textarea readonly rows="3">${escapeHtml(JSON.stringify(script.json))}</textarea></td>
                    <td class="action-buttons">
                        <button class="script-btn" data-action="copy" data-id="${script.id}">Kopiuj</button>
                        <button class="script-btn" data-action="download" data-id="${script.id}">Pobierz</button>
                        <button class="script-btn" data-action="view" data-id="${script.id}">Pokaz</button>
                        <button class="script-btn" data-action="edit" data-id="${script.id}">Edytuj</button>
                        <button class="script-btn" data-action="delete" data-id="${script.id}">Usun</button>
                    </td>
                </tr>
            `).join('')}
        </table>
    `;
}

function bindScriptEvents(app, state, callbacks) {
    document.querySelector('#logoutBtn').addEventListener('click', async () => {
        await api('auth/logout', { method: 'POST', body: '{}' });
        callbacks.onLogout();
    });

    document.querySelector('#filterForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        await loadScripts(app, state, callbacks);
    });

    document.querySelector('#resetFilters').addEventListener('click', async () => {
        document.querySelector('#filterForm').reset();
        await loadScripts(app, state, callbacks);
    });

    document.querySelector('input[name="script_file"]').addEventListener('change', (event) => {
        const nameInput = document.querySelector('input[name="name"]');
        if (event.target.files.length > 0 && nameInput.value.trim() === '') {
            nameInput.value = event.target.files[0].name.replace(/\.json$/i, '');
        }
    });

    document.querySelector('#addScriptForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = new FormData(event.target);
        const fileText = await readFile(event.target.elements.script_file);

        try {
            await api('scripts', {
                method: 'POST',
                body: JSON.stringify({
                    name: form.get('name'),
                    script_json: fileText || form.get('script_json'),
                    game_type: form.get('game_type')
                })
            });
            event.target.reset();
            await loadScripts(app, state, callbacks);
        } catch (error) {
            showMessage(error.message);
        }
    });

    document.querySelector('#gameStateForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = new FormData(event.target);
        const fileText = await readFile(event.target.elements.game_state_file);

        try {
            await api('game-states', {
                method: 'POST',
                body: JSON.stringify({
                    state_json: fileText || form.get('state_json'),
                    winning_team: form.get('winning_team')
                })
            });
            event.target.reset();
            showMessage('Zaimportowano stan gry.', true);
        } catch (error) {
            showMessage(error.message);
        }
    });

    document.querySelector('#showStatesBtn').addEventListener('click', callbacks.onShowGameStates);
    document.querySelector('#showStatsBtn').addEventListener('click', callbacks.onShowStats);

    document.querySelector('#scriptsView').addEventListener('click', async (event) => {
        const button = event.target.closest('button[data-action]');
        if (!button) return;
        await handleScriptAction(app, state, callbacks, button.dataset.action, Number(button.dataset.id));
    });
}

async function handleScriptAction(app, state, callbacks, action, id) {
    const script = scripts.find((item) => item.id === id);
    if (!script) return;

    if (action === 'copy') {
        await navigator.clipboard.writeText(JSON.stringify(script.json));
        return;
    }

    if (action === 'download') {
        const data = await api(`scripts/${id}&markUsed=1`);
        const blob = new Blob([data.script.script_json], { type: 'application/json' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `${data.script.name.replace(/[^a-zA-Z0-9_-]/g, '_')}.json`;
        link.click();
        URL.revokeObjectURL(link.href);
        return;
    }

    if (action === 'delete') {
        await api(`scripts/${id}`, { method: 'DELETE' });
        await loadScripts(app, state, callbacks);
        return;
    }

    const data = await api(`scripts/${id}&markUsed=1`);
    if (action === 'view') {
        renderScriptPreview(app, callbacks, data.script);
    }
    if (action === 'edit') {
        renderEditScript(app, state, callbacks, data.script);
    }
}

function renderScriptPreview(app, callbacks, script) {
    const chars = JSON.parse(script.script_json);
    const author = chars.find((char) => char.id === '_meta')?.author || 'Nieznany';

    app.innerHTML = `
        <h2>Skrypt: ${escapeHtml(script.name)}</h2>
        <p><strong>Autor skryptu:</strong> ${escapeHtml(author)}</p>
        <div class="cards-container">
            ${chars.filter((char) => char.id && char.id !== '_meta').map((char) => `
                <div class="card">
                    <img src="Reminder/${escapeHtml(char.id)}.png" alt="${escapeHtml(char.id)}">
                    <div>${escapeHtml(char.id)}</div>
                </div>
            `).join('')}
        </div>
        <button id="backToMain" class="script-btn">Powrot</button>
    `;

    document.querySelector('#backToMain').addEventListener('click', callbacks.onShowScripts);
}

function renderEditScript(app, state, callbacks, script) {
    app.innerHTML = `
        <div class="page-wrapper">
            <main class="right-panel">
                <h2>Edytuj dane skryptu</h2>
                <p id="message" class="message"></p>
                <form id="editScriptForm" class="edit-form">
                    <input type="hidden" name="id" value="${script.id}">
                    <label>Nazwa skryptu</label>
                    <input type="text" name="name" value="${escapeHtml(script.name)}" required>
                    <label>Typ gry</label>
                    <select name="game_type">
                        <option value="Full" ${script.game_type === 'Full' ? 'selected' : ''}>Full</option>
                        <option value="Teensyville" ${script.game_type === 'Teensyville' ? 'selected' : ''}>Teensyville</option>
                    </select>
                    <label>JSON skryptu</label>
                    <textarea name="script_json" rows="18" class="json-editor">${escapeHtml(script.script_json)}</textarea>
                    <button type="submit" class="script-btn">Zapisz zmiany</button>
                    <button type="button" id="backToMain" class="script-btn">Powrot</button>
                </form>
            </main>
        </div>
    `;

    document.querySelector('#backToMain').addEventListener('click', callbacks.onShowScripts);
    document.querySelector('#editScriptForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = new FormData(event.target);

        try {
            await api(`scripts/${script.id}`, {
                method: 'PUT',
                body: JSON.stringify({
                    name: form.get('name'),
                    game_type: form.get('game_type'),
                    script_json: form.get('script_json')
                })
            });
            await loadScripts(app, state, callbacks);
        } catch (error) {
            showMessage(error.message);
        }
    });
}
