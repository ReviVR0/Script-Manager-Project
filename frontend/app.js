import { api } from './api.js';
import { renderAuth } from './authView.js';
import { loadScripts } from './scriptsView.js';
import { loadGameStates } from './gameStatesView.js';
import { loadStats } from './statsView.js';

const app = document.querySelector('#app');
const state = {
    currentUser: null
};

const callbacks = {
    onLogin(userId) {
        state.currentUser = userId;
        showScripts();
    },
    onLogout() {
        state.currentUser = null;
        renderAuth(app, callbacks);
    },
    onShowScripts: showScripts,
    onShowGameStates() {
        loadGameStates(app, callbacks);
    },
    onShowStats() {
        loadStats(app, callbacks);
    }
};

async function showScripts() {
    await loadScripts(app, state, callbacks);
}

async function start() {
    try {
        const data = await api('auth/me');
        if (data.loggedIn) {
            state.currentUser = data.userId;
            await showScripts();
        } else {
            renderAuth(app, callbacks);
        }
    } catch {
        renderAuth(app, callbacks);
    }
}

start();
