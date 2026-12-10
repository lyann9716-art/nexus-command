<?php
declare(strict_types=1);

require_once __DIR__ . '/core/Session.php';

Session::start();
$currentUser = Session::user();
$pageConfig = [
    'csrfToken' => Session::csrfToken(),
    'authenticated' => $currentUser !== null,
    'user' => $currentUser,
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#080c18">
    <title>Nexus Command — Cosmic Operations</title>
    <link rel="stylesheet" href="assets/css/game.css">
</head>
<body>
    <div class="starfield" aria-hidden="true"></div>
    <div class="app-shell">
        <header class="topbar">
            <a class="brand" href="./" aria-label="Nexus Command home">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 40 40"><path d="M20 3 35 11.5v17L20 37 5 28.5v-17L20 3Z"/><path d="m12 13 16 14M28 13 12 27M20 8v24"/></svg>
                </span>
                <span class="brand-copy"><strong>NEXUS</strong><small>COMMAND</small></span>
            </a>
            <div class="topbar-center"><span class="status-dot"></span> MULTIVERSE NETWORK <span class="topbar-divider">/</span> <span id="current-world-label">CONNECTING</span></div>
            <div class="topbar-user">
                <span class="commander-label">COMMANDER</span>
                <strong id="commander-name">GUEST</strong>
                <button class="icon-button" id="logout-button" type="button" aria-label="Sign out" title="Sign out" hidden>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3m9-8h7a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-7"/></svg>
                </button>
            </div>
        </header>

        <section class="resource-bar" aria-label="Resources">
            <article class="resource-card energy-resource">
                <span class="resource-icon energy-icon">✦</span>
                <span class="resource-copy"><small>ENERGY</small><strong id="energy-value">—</strong></span>
                <span class="resource-rate" id="energy-rate">SYNCING</span>
            </article>
            <article class="resource-card shard-resource">
                <span class="resource-icon shard-icon">◇</span>
                <span class="resource-copy"><small>COSMIC SHARDS</small><strong id="shards-value">—</strong></span>
                <span class="resource-rate" id="shard-rate">— / SEC</span>
            </article>
            <article class="resource-card gem-resource">
                <span class="resource-icon gem-icon">⬡</span>
                <span class="resource-copy"><small>GEMS</small><strong id="gems-value">—</strong></span>
                <span class="resource-rate">PREMIUM</span>
            </article>
            <article class="resource-card prestige-resource">
                <span class="resource-icon prestige-icon">✧</span>
                <span class="resource-copy"><small>PRESTIGE</small><strong id="prestige-value">×1.00</strong></span>
                <span class="resource-rate" id="rebirth-count">0 REBIRTHS</span>
            </article>
        </section>

        <div class="layout">
            <nav class="side-nav" aria-label="Command navigation">
                <span class="nav-caption">OPERATIONS</span>
                <button class="nav-item active" type="button" data-panel="home"><span class="nav-glyph">⌘</span> Command Deck</button>
                <button class="nav-item" type="button" data-panel="heroes"><span class="nav-glyph">✧</span> Hero Squad <span class="nav-count" id="squad-count">0</span></button>
                <button class="nav-item" type="button" data-panel="upgrades"><span class="nav-glyph">⌬</span> HQ Technology</button>
                <button class="nav-item" type="button" data-panel="worlds"><span class="nav-glyph">◎</span> Realms</button>
                <button class="nav-item" type="button" data-panel="missions"><span class="nav-glyph">▤</span> Directives</button>
                <span class="nav-caption nav-caption-late">ENDGAME</span>
                <button class="nav-item rebirth-nav" type="button" data-panel="rebirth"><span class="nav-glyph">⟲</span> Rebirth</button>
                <div class="nav-footer">
                    <span class="signal-line"></span>
                    <small>NEXUS LINK <b>STABLE</b></small>
                    <small class="version-label">FIELD BUILD 01.08</small>
                </div>
            </nav>

            <main class="main-content">
                <section class="game-panel active" id="panel-home" aria-labelledby="deck-title">
                    <div class="section-heading deck-heading">
                        <div><p class="eyebrow">COMMAND CENTER <span id="world-coordinate">SECTOR 01</span></p><h1 id="deck-title">The frontier is yours.</h1><p class="section-subtitle">Your squad is harvesting the cosmic current. Direct an Overdrive strike to accelerate the flow.</p></div>
                        <div class="weather-badge" id="weather-badge"><span class="weather-symbol">✧</span><span><small>COSMIC WEATHER</small><strong id="weather-name">CLEAR SKY</strong></span><b id="weather-multiplier">×1.0</b></div>
                    </div>

                    <div class="dashboard-grid">
                        <section class="canvas-card">
                            <div class="canvas-topline"><span><i class="live-dot"></i> LIVE NODE NETWORK</span><span class="canvas-coordinate" id="realm-theme">VERDANT REACH</span></div>
                            <div class="canvas-frame">
                                <canvas id="cosmos-canvas" aria-label="Interactive cosmic energy nodes. Click a node to harvest energy."></canvas>
                                <div class="canvas-overlay">
                                    <span class="scan-label"><i></i> SCANNING <span id="node-count">07</span> NODES</span>
                                    <span class="canvas-hint">CLICK A NODE TO HARVEST</span>
                                </div>
                            </div>
                            <div class="canvas-footer">
                                <div class="realm-data"><span>HARVEST RATE</span><strong id="canvas-rate">— <small>ENERGY / SEC</small></strong></div>
                                <div class="realm-data"><span>SQUAD STATUS</span><strong><i class="live-dot"></i> AUTONOMOUS</strong></div>
                                <button class="overdrive-button" id="overdrive-button" type="button"><span>ϟ</span> OVERDRIVE <small>CLICK NODE</small></button>
                            </div>
                        </section>

                        <aside class="squad-card">
                            <div class="card-heading"><div><p class="eyebrow">ACTIVE UNIT</p><h2>Squad telemetry</h2></div><span class="live-tag">LIVE</span></div>
                            <div class="squad-list" id="squad-preview"><div class="empty-state">Establishing secure link…</div></div>
                            <button class="text-action" type="button" data-panel="heroes">MANAGE SQUAD <span>↗</span></button>
                            <div class="vault-status"><span class="vault-icon">◷</span><div><small>OFFLINE VAULT</small><strong id="vault-capacity">4H STORAGE CAPACITY</strong></div><span class="vault-level" id="vault-level">LV 0</span></div>
                        </aside>
                    </div>

                    <div class="lower-grid">
                        <section class="briefing-card">
                            <div class="briefing-mark">✦</div><div><p class="eyebrow">FIELD BRIEFING</p><strong id="briefing-title">The Nexus is awakening</strong><p id="briefing-copy">Recruit a squad, strengthen your command center, and chart a path through five distinct realms.</p></div>
                            <button class="briefing-action" type="button" data-panel="missions">VIEW DIRECTIVES <span>→</span></button>
                        </section>
                        <section class="quick-stat-card"><span class="stat-orbit">◉</span><div><small>LIFETIME ENERGY</small><strong id="lifetime-value">0</strong><span>POWER GENERATED</span></div></section>
                    </div>
                </section>

                <section class="game-panel" id="panel-heroes" aria-labelledby="heroes-title">
                    <div class="section-heading"><div><p class="eyebrow">ROSTER & RECRUITMENT</p><h1 id="heroes-title">Hero squad</h1><p class="section-subtitle">Build a balanced team. Distinct combat roles create a squad synergy bonus.</p></div><div class="heading-stat"><small>SQUAD CAPACITY</small><strong id="squad-capacity">0 / 3</strong></div></div>
                    <div class="summon-banner"><div class="summon-emblem">✧</div><div><small>RANDOM RECRUITMENT</small><h2>Call a new hero into the Nexus</h2><p>Recruitment cost scales with each hero in your collection.</p></div><button class="primary-button" type="button" data-action="summon"><span>✦</span> SUMMON <b id="summon-cost">— ENERGY</b></button></div>
                    <div class="subsection-title"><h2>YOUR COLLECTION</h2><span id="collection-count">0 UNITS</span></div>
                    <div class="hero-grid" id="hero-grid"></div>
                    <div class="subsection-title catalog-title"><h2>KNOWN OPERATIVES</h2><span>8 PROFILES</span></div>
                    <div class="known-heroes" id="known-heroes"></div>
                </section>

                <section class="game-panel" id="panel-upgrades" aria-labelledby="upgrades-title">
                    <div class="section-heading"><div><p class="eyebrow">COMMAND INFRASTRUCTURE</p><h1 id="upgrades-title">HQ technology</h1><p class="section-subtitle">Permanent systems improve the efficiency of every expedition.</p></div><div class="heading-stat"><small>TECH LEVELS</small><strong id="tech-levels">0</strong></div></div>
                    <div class="upgrade-grid" id="upgrade-grid"></div>
                </section>

                <section class="game-panel" id="panel-worlds" aria-labelledby="worlds-title">
                    <div class="section-heading"><div><p class="eyebrow">REALM NAVIGATION</p><h1 id="worlds-title">Chart the multiverse</h1><p class="section-subtitle">Unlock each frontier in sequence, then travel freely between open realms.</p></div><div class="heading-stat"><small>FRONTIER REACHED</small><strong id="world-progress">1 / 5</strong></div></div>
                    <div class="world-grid" id="world-grid"></div>
                </section>

                <section class="game-panel" id="panel-missions" aria-labelledby="missions-title">
                    <div class="section-heading"><div><p class="eyebrow">COMMAND DIRECTIVES</p><h1 id="missions-title">Field objectives</h1><p class="section-subtitle">Complete operational milestones to earn resources for the next expedition.</p></div><div class="heading-stat"><small>COMPLETED</small><strong id="mission-progress">0 / 8</strong></div></div>
                    <div class="mission-list" id="mission-list"></div>
                </section>

                <section class="game-panel" id="panel-rebirth" aria-labelledby="rebirth-title">
                    <div class="section-heading"><div><p class="eyebrow">PRESTIGE PROTOCOL</p><h1 id="rebirth-title">Multiverse rebirth</h1><p class="section-subtitle">Collapse this timeline and emerge with permanent command over the cosmic current.</p></div><div class="heading-stat"><small>PRESTIGE MULTIPLIER</small><strong id="rebirth-prestige">×1.00</strong></div></div>
                    <div class="rebirth-card"><div class="rebirth-art"><div class="rebirth-ring ring-one"></div><div class="rebirth-ring ring-two"></div><div class="rebirth-core">✦</div></div><div class="rebirth-info"><span class="live-tag">MULTIVERSE PROTOCOL</span><h2>Begin again. Rise beyond.</h2><p>A rebirth resets your Energy, realm access, heroes, and HQ technology. Your lifetime Energy, claimed directives, and Cosmic Shards endure.</p><div class="rebirth-rewards"><div><small>PERMANENT GAIN</small><strong>+0.25× <span>PRESTIGE</span></strong></div><div><small>SHARD REWARD</small><strong id="rebirth-shards">25+ <span>COSMIC SHARDS</span></strong></div></div><div class="rebirth-requirements"><span id="rebirth-world-check">○ Unlock World 3 — Aether Crown</span><span id="rebirth-energy-check">○ Reach 1,000,000 Energy</span></div><button class="danger-button" id="rebirth-button" type="button" data-action="rebirth" disabled>INITIATE MULTIVERSE REBIRTH</button></div></div>
                </section>
            </main>
        </div>
    </div>

    <div class="modal-backdrop" id="auth-modal" role="dialog" aria-modal="true" aria-labelledby="auth-title" hidden>
        <div class="auth-modal">
            <div class="modal-brand"><span class="brand-mark"><svg viewBox="0 0 40 40"><path d="M20 3 35 11.5v17L20 37 5 28.5v-17L20 3Z"/><path d="m12 13 16 14M28 13 12 27M20 8v24"/></svg></span><span class="brand-copy"><strong>NEXUS</strong><small>COMMAND</small></span></div>
            <p class="eyebrow">MULTIVERSE UPLINK ESTABLISHED</p>
            <h1 id="auth-title">Your command begins here.</h1>
            <p class="auth-intro">The frontier needs a commander. Establish an account or launch a quick-start pilot profile.</p>
            <div class="auth-tabs"><button type="button" class="auth-tab active" data-auth-mode="login">SIGN IN</button><button type="button" class="auth-tab" data-auth-mode="register">CREATE ACCOUNT</button></div>
            <form id="auth-form">
                <label for="auth-username">COMMANDER NAME</label>
                <input id="auth-username" name="username" type="text" minlength="3" maxlength="24" autocomplete="username" required>
                <div id="email-field" hidden><label for="auth-email">EMAIL <span>(OPTIONAL)</span></label><input id="auth-email" name="email" type="email" maxlength="254" autocomplete="email"></div>
                <label for="auth-password">PASSWORD</label>
                <input id="auth-password" name="password" type="password" minlength="8" maxlength="200" autocomplete="current-password" required>
                <button class="primary-button auth-submit" id="auth-submit" type="submit">SIGN IN TO COMMAND <span>→</span></button>
            </form>
            <div class="auth-separator"><span>OR</span></div>
            <button class="guest-button" id="guest-button" type="button"><span>◈</span> QUICK-START AS A GUEST PILOT</button>
            <p class="auth-note">Guest progress is stored on this server. Create an account to make your identity recoverable.</p>
            <div class="auth-error" id="auth-error" role="alert" hidden></div>
        </div>
    </div>

    <div class="toast-region" id="toast-region" aria-live="polite" aria-atomic="true"></div>
    <div class="offline-modal-backdrop" id="offline-modal" hidden>
        <div class="offline-modal" role="dialog" aria-modal="true" aria-labelledby="offline-title">
            <div class="offline-spark">✦</div><p class="eyebrow">NEXUS LINK RESTORED</p><h2 id="offline-title">Your squad kept working.</h2><p id="offline-copy">While you were away, your heroes harvested the cosmic current.</p><div class="offline-rewards"><div><small>ENERGY HARVESTED</small><strong id="offline-energy">+0</strong></div><div><small>COSMIC SHARDS</small><strong id="offline-shards">+0</strong></div></div><button class="primary-button" id="offline-dismiss" type="button">RETURN TO COMMAND <span>→</span></button>
        </div>
    </div>

    <script>
        window.NEXUS_CONFIG = <?= json_encode($pageConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>;
    </script>
    <script type="module" src="assets/js/main.js"></script>
</body>
</html>
