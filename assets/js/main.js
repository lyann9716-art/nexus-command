import { Api } from './api.js';
import { CanvasEngine } from './canvasEngine.js';
import { UI } from './ui.js';

const config = window.NEXUS_CONFIG ?? {};
const authModal = document.getElementById('auth-modal');
const authForm = document.getElementById('auth-form');
const authError = document.getElementById('auth-error');
let currentAuthMode = 'login';
let gameState = null;
let canvasEngine = null;
let actionPending = false;

function showAuthModal() {
    authModal.hidden = false;
    document.getElementById('auth-username').focus();
}

function hideAuthModal() {
    authModal.hidden = true;
    authError.hidden = true;
}

function setAuthMode(mode) {
    currentAuthMode = mode === 'register' ? 'register' : 'login';
    document.querySelectorAll('.auth-tab').forEach(tab => {
        tab.classList.toggle('active', tab.dataset.authMode === currentAuthMode);
    });
    document.getElementById('auth-title').textContent = currentAuthMode === 'register'
        ? 'Claim your command.'
        : 'Your command begins here.';
    document.getElementById('auth-submit').firstChild.textContent = currentAuthMode === 'register'
        ? 'CREATE COMMANDER ACCOUNT '
        : 'SIGN IN TO COMMAND ';
    document.getElementById('email-field').hidden = currentAuthMode !== 'register';
    document.getElementById('auth-password').autocomplete = currentAuthMode === 'register' ? 'new-password' : 'current-password';
    authError.hidden = true;
}

async function loadState(showOffline = false) {
    try {
        const state = await Api.get('api/state.php');
        gameState = state;
        UI.render(state);
        canvasEngine?.setWorld(state.catalog.worlds.find(world => Number(world.id) === state.player.current_world_id)?.theme_key);
        canvasEngine?.setSquad(state.owned_heroes.filter(hero => Number(hero.is_equipped) === 1));
        hideAuthModal();
        if (showOffline && Number(state.offline_reward?.elapsed_seconds) > 0) {
            UI.showOfflineReward(state.offline_reward);
        }
        return state;
    } catch (error) {
        if (error.status === 401) {
            gameState = null;
            showAuthModal();
            return null;
        }
        UI.showToast(error.message, 'error');
        return null;
    }
}

async function submitAuth(action, body) {
    authError.hidden = true;
    const submitButton = document.getElementById('auth-submit');
    const guestButton = document.getElementById('guest-button');
    submitButton.disabled = true;
    guestButton.disabled = true;
    try {
        const result = await Api.post('api/auth.php', { action, ...body });
        Api.setCsrfToken(result.csrf_token);
        document.getElementById('commander-name').textContent = result.user.username.toUpperCase();
        await loadState(true);
    } catch (error) {
        authError.textContent = error.message;
        authError.hidden = false;
    } finally {
        submitButton.disabled = false;
        guestButton.disabled = false;
    }
}

async function harvestClick() {
    try {
        const result = await Api.post('api/farm_click.php');
        if (gameState && Number(result.energy_awarded) > 0) {
            gameState.player.energy += Number(result.energy_awarded);
            gameState.player.lifetime_energy += Number(result.energy_awarded);
            UI.updateCounters(gameState);
        }
        return result;
    } catch (error) {
        UI.showToast(error.message, 'error');
        if (error.status === 401) showAuthModal();
        return null;
    }
}

async function runAction(action, id, button) {
    if (actionPending) return;
    actionPending = true;
    if (button) button.disabled = true;
    try {
        let result;
        if (action === 'summon') {
            result = await Api.post('api/heroes.php', { action: 'summon' });
        } else if (['equip', 'unequip', 'level_up'].includes(action)) {
            result = await Api.post('api/heroes.php', { action, player_hero_id: Number(id) });
        } else if (action === 'upgrade') {
            result = await Api.post('api/upgrades.php', { upgrade_id: Number(id) });
        } else if (action === 'travel' || action === 'unlock') {
            result = await Api.post('api/worlds.php', { action, world_id: Number(id) });
        } else if (action === 'claim_mission') {
            result = await Api.post('api/missions.php', { mission_id: Number(id) });
        } else if (action === 'rebirth') {
            const accepted = window.confirm('This resets Energy, unlocked realms, heroes, and HQ technology. Lifetime Energy, claimed directives, and Cosmic Shards endure. Begin Rebirth?');
            if (!accepted) return;
            result = await Api.post('api/rebirth.php');
        } else {
            return;
        }
        await loadState();
        const messages = {
            summon: result.action === 'summon' ? 'A new hero has joined your command.' : 'Action complete.',
            equip: 'Hero deployed to the squad.',
            unequip: 'Hero recalled from the squad.',
            level_up: `Hero reached Level ${result.level}.`,
            upgrade: 'HQ technology installed.',
            travel: 'Realm transit complete.',
            unlock: 'New farming realm unlocked.',
            claim_mission: 'Directive reward claimed.',
            rebirth: 'Timeline collapsed. Your permanent prestige has increased.'
        };
        UI.showToast(messages[action] ?? 'Command complete.');
    } catch (error) {
        UI.showToast(error.message, 'error');
        if (error.status === 401) showAuthModal();
    } finally {
        actionPending = false;
        if (button) button.disabled = false;
    }
}

function bindEvents() {
    document.addEventListener('click', event => {
        const panelButton = event.target.closest('[data-panel]');
        if (panelButton) {
            UI.setPanel(panelButton.dataset.panel);
            return;
        }

        const actionButton = event.target.closest('[data-action]');
        if (actionButton) {
            runAction(actionButton.dataset.action, actionButton.dataset.id, actionButton);
        }
    });

    document.querySelectorAll('[data-auth-mode]').forEach(button => {
        button.addEventListener('click', () => setAuthMode(button.dataset.authMode));
    });

    authForm.addEventListener('submit', event => {
        event.preventDefault();
        const formData = new FormData(authForm);
        submitAuth(currentAuthMode, {
            username: String(formData.get('username') ?? ''),
            email: currentAuthMode === 'register' ? String(formData.get('email') ?? '') : '',
            password: String(formData.get('password') ?? '')
        });
    });

    document.getElementById('guest-button').addEventListener('click', () => submitAuth('guest', {}));
    document.getElementById('logout-button').addEventListener('click', async () => {
        try {
            await Api.post('api/auth.php', { action: 'logout' });
            window.location.reload();
        } catch (error) {
            UI.showToast(error.message, 'error');
        }
    });

    document.getElementById('offline-dismiss').addEventListener('click', () => {
        document.getElementById('offline-modal').hidden = true;
    });
    document.getElementById('overdrive-button').addEventListener('click', () => canvasEngine?.activateNearestNode());
}

async function syncProgress() {
    if (!gameState) return;
    try {
        await Api.post('api/sync_afk.php');
        await loadState();
    } catch (error) {
        if (error.status === 401) showAuthModal();
        else UI.showToast(error.message, 'error');
    }
}

function start() {
    bindEvents();
    canvasEngine = new CanvasEngine(
        document.getElementById('cosmos-canvas'),
        harvestClick,
        error => UI.showToast(error.message ?? 'Overdrive could not connect.', 'error')
    );

    window.setInterval(syncProgress, 10000);
    window.setInterval(() => UI.updateWeather(), 1000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && gameState) syncProgress();
    });

    if (config.authenticated) {
        loadState(true);
    } else {
        showAuthModal();
    }
}

start();
