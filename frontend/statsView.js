import { api } from './api.js';
import { escapeHtml } from './utils.js';

export async function loadStats(app, callbacks) {
    const data = await api('stats');
    const stats = data.stats || { players: {}, editions: {} };

    app.innerHTML = `
        <div class="page-wrapper">
            <main class="right-panel">
                <div class="right-header">
                    <h2>Statystyki</h2>
                    <button id="backToMain" class="script-btn">Strona glowna</button>
                </div>
                <section class="panel-box">
                    <h3>Statystyki graczy</h3>
                    ${renderPlayerStats(stats.players)}
                </section>
                <section class="panel-box">
                    <h3>Statystyki edycji</h3>
                    ${renderEditionStats(stats.editions)}
                </section>
            </main>
        </div>
    `;

    document.querySelector('#backToMain').addEventListener('click', callbacks.onShowScripts);
}

function renderPlayerStats(players) {
    const names = Object.keys(players);
    if (names.length === 0) return '<p>Brak danych.</p>';

    return `
        <table class="scripts-table">
            <tr>
                <th>Gracz</th>
                <th>Gry</th>
                <th>Zwyciestwa</th>
                <th>Wygrana %</th>
                <th>Smierci</th>
                <th>Najczestsza rola</th>
                <th>Najczestsza druzyna</th>
            </tr>
            ${names.map((name) => `
                <tr>
                    <td>${escapeHtml(name)}</td>
                    <td>${players[name].games}</td>
                    <td>${players[name].wins}</td>
                    <td>${players[name].winRate}%</td>
                    <td>${players[name].deaths}</td>
                    <td>${escapeHtml(players[name].mostRole || '')}</td>
                    <td>${escapeHtml(players[name].mostType || '')}</td>
                </tr>
            `).join('')}
        </table>
    `;
}

function renderEditionStats(editions) {
    const ids = Object.keys(editions);
    if (ids.length === 0) return '<p>Brak danych.</p>';

    return `
        <table class="scripts-table">
            <tr>
                <th>Edycja</th>
                <th>Gry</th>
                <th>Good wygrane</th>
                <th>Evil wygrane</th>
            </tr>
            ${ids.map((id) => `
                <tr>
                    <td>${escapeHtml(id)}</td>
                    <td>${editions[id].games}</td>
                    <td>${editions[id].good_wins}</td>
                    <td>${editions[id].evil_wins}</td>
                </tr>
            `).join('')}
        </table>
    `;
}
