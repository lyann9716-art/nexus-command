const numberFormat = new Intl.NumberFormat(undefined, { maximumFractionDigits: 0 });
const compactFormat = new Intl.NumberFormat(undefined, { notation: 'compact', maximumFractionDigits: 1 });
const rarityColors = {
    Common: '#70dbe7',
    Rare: '#83a2ff',
    Epic: '#bc91ff',
    Legendary: '#f0c77b'
};
const roleIcons = { Harvester: '✦', Converter: '◈', Buffer: '⬡', Striker: 'ϟ' };
const worldColors = {
    verdant: '#70e3ce',
    ember: '#ff9d73',
    aether: '#b892ff',
    shattered: '#ff91b0',
    eventide: '#ffca85'
};
const upgradeIcons = {
    offline_vault: '◷',
    squad_capacity: '✧',
    node_resonance: '◎',
    matter_conversion: '⌬',
    shard_attunement: '◇',
    overdrive_capacitors: 'ϟ'
};

function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, character => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    })[character]);
}

function count(value) {
    return numberFormat.format(Number(value) || 0);
}

function compact(value) {
    return compactFormat.format(Number(value) || 0);
}

function formatRate(value, digits = 1) {
    const number = Number(value) || 0;
    return number.toFixed(digits).replace(/\.0+$/, '');
}

function roleSynergy(heroes) {
    const roles = new Set(heroes.filter(hero => Number(hero.is_equipped) === 1).map(hero => hero.role));
    return Math.max(0, roles.size - 1) * 5;
}

export const UI = {
    state: null,

    render(state) {
        this.state = state;
        const { player, user, catalog } = state;
        document.getElementById('commander-name').textContent = user.username.toUpperCase();
        document.getElementById('logout-button').hidden = false;
        document.getElementById('current-world-label').textContent = player.current_world_name.toUpperCase();
        document.getElementById('energy-value').textContent = compact(player.energy);
        document.getElementById('shards-value').textContent = compact(player.cosmic_shards);
        document.getElementById('gems-value').textContent = compact(player.gems);
        document.getElementById('prestige-value').textContent = `×${Number(player.prestige_multiplier).toFixed(2)}`;
        document.getElementById('rebirth-count').textContent = `${player.rebirth_count} REBIRTH${player.rebirth_count === 1 ? '' : 'S'}`;
        document.getElementById('energy-rate').textContent = `+${formatRate(player.energy_per_second)} / SEC`;
        document.getElementById('shard-rate').textContent = `+${formatRate(player.shards_per_second, 2)} / SEC`;
        document.getElementById('canvas-rate').innerHTML = `${formatRate(player.energy_per_second)} <small>ENERGY / SEC</small>`;
        document.getElementById('lifetime-value').textContent = compact(player.lifetime_energy);
        document.getElementById('squad-count').textContent = `${player.owned_hero_count}`;
        document.getElementById('squad-capacity').textContent = `${state.owned_heroes.filter(hero => Number(hero.is_equipped) === 1).length} / ${player.squad_capacity}`;
        document.getElementById('collection-count').textContent = `${player.owned_hero_count} UNIT${player.owned_hero_count === 1 ? '' : 'S'}`;
        document.getElementById('summon-cost').textContent = `${count(state.summon_cost)} ENERGY`;
        document.getElementById('summon-cost').closest('button').disabled = Number(player.energy) < Number(state.summon_cost);
        document.getElementById('vault-level').textContent = `LV ${player.offline_vault_level}`;
        document.getElementById('vault-capacity').textContent = `${Math.min(24, 4 + player.offline_vault_level * 2)}H STORAGE CAPACITY`;
        document.getElementById('world-coordinate').textContent = `SECTOR ${String(player.current_world_id).padStart(2, '0')}`;
        const currentWorld = catalog.worlds.find(world => Number(world.id) === player.current_world_id);
        document.getElementById('realm-theme').textContent = currentWorld?.name.toUpperCase() ?? 'UNKNOWN REALM';
        document.getElementById('tech-levels').textContent = count(catalog.upgrades.reduce((sum, upgrade) => sum + Number(upgrade.level), 0));
        document.getElementById('world-progress').textContent = `${player.highest_world_id} / ${catalog.worlds.length}`;
        const claimed = state.missions.filter(mission => Number(mission.is_claimed) === 1).length;
        document.getElementById('mission-progress').textContent = `${claimed} / ${state.missions.length}`;
        document.getElementById('rebirth-prestige').textContent = `×${Number(player.prestige_multiplier).toFixed(2)}`;
        document.getElementById('briefing-copy').textContent = `Your squad generates ${formatRate(player.energy_per_second)} Energy per second. Reach Aether Crown and build a million-Energy reserve to unlock Rebirth.`;

        this.updateWeather();
        this.renderSquadPreview(state.owned_heroes);
        this.renderHeroes(state.owned_heroes, catalog.heroes, player);
        this.renderUpgrades(catalog.upgrades);
        this.renderWorlds(catalog.worlds, player);
        this.renderMissions(state.missions);
        this.renderRebirth(player);
    },

    updateCounters(state = this.state) {
        if (!state) return;
        document.getElementById('energy-value').textContent = compact(state.player.energy);
        document.getElementById('lifetime-value').textContent = compact(state.player.lifetime_energy);
    },

    updateWeather() {
        const weatherSet = [
            { name: 'Clear Sky', energy: 1, shards: 1 },
            { name: 'Gamma Storm', energy: 2.5, shards: 1 },
            { name: 'Bifrost Rain', energy: 1, shards: 3 },
            { name: 'Quantum Flare', energy: 5, shards: 5 }
        ];
        const phase = ((Math.floor(Date.now() / 1000) % 180) + 180) % 180;
        const weather = weatherSet[Math.floor(phase / 45)];
        const multiplier = weather.energy === 5 && weather.shards === 5
            ? '5× ALL'
            : weather.energy > 1
                ? `${weather.energy}× ENERGY`
                : weather.shards > 1
                    ? `${weather.shards}× SHARDS`
                    : '×1.0';
        document.getElementById('weather-name').textContent = weather.name.toUpperCase();
        document.getElementById('weather-multiplier').textContent = multiplier;
        const badge = document.getElementById('weather-badge');
        badge.dataset.weather = weather.name.toLowerCase().replaceAll(' ', '-');
    },

    renderSquadPreview(heroes) {
        const equipped = heroes.filter(hero => Number(hero.is_equipped) === 1);
        const target = document.getElementById('squad-preview');
        if (!equipped.length) {
            target.innerHTML = '<div class="empty-state">No heroes deployed. Recruit an operative to resume harvesting.</div>';
            return;
        }
        target.innerHTML = equipped.slice(0, 5).map(hero => `
            <article class="squad-unit">
                <span class="unit-avatar ${String(hero.rarity).toLowerCase()}">${roleIcons[hero.role] ?? '✦'}</span>
                <span class="unit-copy"><strong>${escapeHtml(hero.name)}</strong><small>${escapeHtml(hero.role.toUpperCase())} · LV ${Number(hero.level)}</small></span>
                <span class="unit-rate">+${formatRate(Number(hero.base_harvest_rate) * (1 + (Number(hero.level) - 1) * .12))}/s</span>
            </article>
        `).join('');
    },

    renderHeroes(ownedHeroes, catalog, player) {
        const grid = document.getElementById('hero-grid');
        if (!ownedHeroes.length) {
            grid.innerHTML = '<div class="empty-state">Your roster is empty. Summon a hero to start your autonomous harvest.</div>';
        } else {
            grid.innerHTML = ownedHeroes.map(hero => {
                const color = rarityColors[hero.rarity] ?? rarityColors.Common;
                const equipped = Number(hero.is_equipped) === 1;
                const rate = Number(hero.base_harvest_rate) * (1 + (Number(hero.level) - 1) * .12);
                const levelCost = Math.ceil(100 * (1.35 ** Math.max(0, Number(hero.level) - 1)));
                return `
                    <article class="hero-card" style="--rarity-color:${color}">
                        <div class="hero-card-top">
                            <span class="hero-portrait">${roleIcons[hero.role] ?? '✦'}</span>
                            <div class="hero-title"><h3>${escapeHtml(hero.name)}</h3><p>${escapeHtml(hero.epithet)}</p></div>
                            <span class="rarity-label">${escapeHtml(hero.rarity.toUpperCase())}</span>
                        </div>
                        <div class="hero-stats"><span>${escapeHtml(hero.role.toUpperCase())}</span><b>LV ${Number(hero.level)}</b><b>+${formatRate(rate)} ENERGY/S</b></div>
                        <div class="hero-actions">
                            <button class="small-button ${equipped ? 'is-equipped' : ''}" type="button" data-action="${equipped ? 'unequip' : 'equip'}" data-id="${Number(hero.player_hero_id)}">${equipped ? 'DEPLOYED' : 'DEPLOY'}</button>
                            <button class="small-button" type="button" data-action="level_up" data-id="${Number(hero.player_hero_id)}" ${Number(player.energy) < levelCost ? 'disabled' : ''}>LEVEL · ${count(levelCost)} E</button>
                        </div>
                    </article>`;
            }).join('');
        }

        const ownedIds = new Set(ownedHeroes.map(hero => Number(hero.hero_id)));
        document.getElementById('known-heroes').innerHTML = catalog.map(hero => {
            const color = rarityColors[hero.rarity] ?? rarityColors.Common;
            return `<span class="known-hero-chip" style="--rarity-color:${color}"><span style="color:${color}">${roleIcons[hero.role] ?? '✦'}</span>${escapeHtml(hero.name)}${ownedIds.has(Number(hero.id)) ? '<b>RECRUITED</b>' : `<b>${escapeHtml(hero.rarity.toUpperCase())}</b>`}</span>`;
        }).join('');
        const synergy = roleSynergy(ownedHeroes);
        document.getElementById('briefing-title').textContent = synergy > 0
            ? `Squad synergy active · +${synergy}%`
            : 'The Nexus is awakening';
    },

    renderUpgrades(upgrades) {
        document.getElementById('upgrade-grid').innerHTML = upgrades.map(upgrade => {
            const level = Number(upgrade.level);
            const max = Number(upgrade.max_level);
            const maxed = level >= max;
            const currencyLabel = upgrade.currency === 'cosmic_shards' ? 'SHARDS' : upgrade.currency.toUpperCase();
            const cost = upgrade.next_cost === null ? null : Number(upgrade.next_cost);
            return `
                <article class="upgrade-card">
                    <span class="upgrade-icon">${upgradeIcons[upgrade.upgrade_key] ?? '⌬'}</span>
                    <small>${escapeHtml(upgrade.upgrade_key.replaceAll('_', ' ').toUpperCase())}</small>
                    <h2>${escapeHtml(upgrade.name)}</h2>
                    <p>${escapeHtml(upgrade.description)}</p>
                    <div class="upgrade-level"><div><span>LEVEL ${level}</span><span>${maxed ? 'MAX' : `NEXT ${level + 1}`}</span></div><div class="level-track"><i style="width:${Math.min(100, level / max * 100)}%"></i></div></div>
                    <div class="upgrade-footer"><small>${maxed ? 'MAX LEVEL' : `${count(cost)} ${currencyLabel}`}</small><button class="small-button" type="button" data-action="upgrade" data-id="${Number(upgrade.id)}" ${maxed ? 'disabled' : ''}>${maxed ? 'COMPLETE' : 'INSTALL'}</button></div>
                </article>`;
        }).join('');
    },

    renderWorlds(worlds, player) {
        const symbols = ['◉', '◌', '✧', '◇', '◎'];
        document.getElementById('world-grid').innerHTML = worlds.map((world, index) => {
            const id = Number(world.id);
            const unlocked = Boolean(world.is_unlocked);
            const current = Boolean(world.is_current);
            const canUnlockNext = !unlocked && id === Number(player.highest_world_id) + 1;
            const rebirthLocked = Number(player.rebirth_count) < Number(world.required_rebirths);
            let button = '';
            if (current) {
                button = '<button class="small-button" disabled>CURRENT REALM</button>';
            } else if (unlocked) {
                button = `<button class="small-button" type="button" data-action="travel" data-id="${id}">TRAVEL HERE</button>`;
            } else {
                const requirement = rebirthLocked
                    ? `${Number(world.required_rebirths)} REBIRTH${Number(world.required_rebirths) === 1 ? '' : 'S'} REQUIRED`
                    : `${count(world.unlock_energy)} ENERGY TO UNLOCK`;
                button = `<button class="small-button" type="button" data-action="unlock" data-id="${id}" ${!canUnlockNext || rebirthLocked ? 'disabled' : ''}>${requirement}</button>`;
            }
            return `
                <article class="world-card ${unlocked ? '' : 'locked'} ${current ? 'current' : ''}" style="--world-color:${worldColors[world.theme_key] ?? '#70dbe7'}">
                    <div class="world-card-head"><span class="world-number">REALM 0${id}</span><span class="world-status">${current ? '● ACTIVE' : unlocked ? 'UNLOCKED' : '◌ UNKNOWN'}</span></div>
                    <span class="world-orbit">${symbols[index] ?? '◎'}</span>
                    <h2>${escapeHtml(world.name)}</h2><p>${escapeHtml(world.subtitle)}</p>
                    <div class="world-meta"><span>ENERGY ×${Number(world.harvest_multiplier).toFixed(2)}</span><span>SHARDS ×${Number(world.shard_multiplier).toFixed(2)}</span></div>
                    ${button}
                </article>`;
        }).join('');
    },

    renderMissions(missions) {
        document.getElementById('mission-list').innerHTML = missions.map((mission, index) => {
            const progress = Number(mission.progress);
            const target = Number(mission.target_amount);
            const claimed = Number(mission.is_claimed) === 1;
            const completed = progress >= target;
            const reward = [
                Number(mission.reward_energy) > 0 ? `${compact(mission.reward_energy)} E` : '',
                Number(mission.reward_shards) > 0 ? `${compact(mission.reward_shards)} ✧` : '',
                Number(mission.reward_gems) > 0 ? `${compact(mission.reward_gems)} G` : ''
            ].filter(Boolean).join(' · ');
            return `
                <article class="mission-card ${completed ? 'done' : ''}">
                    <span class="mission-icon">${claimed ? '✓' : ['✦', 'ϟ', '◎', '✧', '⌬', '◌', '◇', '⟲'][index] ?? '✦'}</span>
                    <div class="mission-info"><h3>${escapeHtml(mission.name)}</h3><p>${escapeHtml(mission.description)}</p><div class="mission-progress-line"><div class="mission-track"><i style="width:${Math.min(100, progress / target * 100)}%"></i></div><span class="mission-meta">${count(Math.min(progress, target))} / ${count(target)}</span></div></div>
                    <div class="mission-reward"><span>${reward}</span><button class="small-button ${completed && !claimed ? 'is-equipped' : ''}" type="button" data-action="claim_mission" data-id="${Number(mission.id)}" ${!completed || claimed ? 'disabled' : ''}>${claimed ? 'CLAIMED' : completed ? 'CLAIM' : 'IN PROGRESS'}</button></div>
                </article>`;
        }).join('');
    },

    renderRebirth(player) {
        const worldReady = Number(player.highest_world_id) >= 3;
        const energyReady = Number(player.energy) >= 1000000;
        const worldCheck = document.getElementById('rebirth-world-check');
        const energyCheck = document.getElementById('rebirth-energy-check');
        worldCheck.textContent = `${worldReady ? '✓' : '○'} Unlock World 3 — Aether Crown`;
        energyCheck.textContent = `${energyReady ? '✓' : '○'} Reach 1,000,000 Energy`;
        worldCheck.classList.toggle('passed', worldReady);
        energyCheck.classList.toggle('passed', energyReady);
        document.getElementById('rebirth-button').disabled = !(worldReady && energyReady);
        document.getElementById('rebirth-shards').innerHTML = `${count(Math.max(25, Math.floor(Math.sqrt(Number(player.lifetime_energy) / 1000))))}+ <span>COSMIC SHARDS</span>`;
    },

    showOfflineReward(reward) {
        if (!reward || (Number(reward.energy) < 1 && Number(reward.shards) < 1)) return;
        document.getElementById('offline-energy').textContent = `+${count(reward.energy)}`;
        document.getElementById('offline-shards').textContent = `+${count(reward.shards)}`;
        document.getElementById('offline-copy').textContent = reward.capped
            ? `Your squad harvested for ${Math.floor(Number(reward.elapsed_seconds) / 3600)}h ${Math.floor(Number(reward.elapsed_seconds) % 3600 / 60)}m, up to your Offline Vault limit.`
            : `While you were away, your heroes harvested the cosmic current for ${Math.max(1, Math.floor(Number(reward.elapsed_seconds) / 60))} minutes.`;
        document.getElementById('offline-modal').hidden = false;
    },

    setPanel(panelName) {
        document.querySelectorAll('.game-panel').forEach(panel => {
            panel.classList.toggle('active', panel.id === `panel-${panelName}`);
        });
        document.querySelectorAll('.nav-item[data-panel]').forEach(button => {
            button.classList.toggle('active', button.dataset.panel === panelName);
        });
        window.scrollTo({ top: 0, behavior: 'smooth' });
    },

    showToast(message, type = 'success') {
        const region = document.getElementById('toast-region');
        const toast = document.createElement('div');
        toast.className = `toast${type === 'error' ? ' error' : ''}`;
        toast.textContent = message;
        region.append(toast);
        window.setTimeout(() => toast.remove(), 3600);
    }
};
