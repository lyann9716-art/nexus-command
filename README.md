# Nexus Command

Nexus Command is a browser-based cosmic AFK farming prototype built with PHP, MySQL, JavaScript, and the HTML5 Canvas API. Hero harvesting and resource changes are calculated by the server; the client only requests actions and displays the returned state.

## Laragon setup

1. Copy the project folder into Laragon's `www` directory, for example `C:\laragon\www\nexus-command`.
2. Start **Apache** and **MySQL** from Laragon.
3. Import `database.sql` using HeidiSQL or phpMyAdmin. It creates the `nexus_command` database and its schema/catalog seeds.
4. Open `http://localhost/nexus-command/` or the Laragon virtual host for the folder.
5. Create an account or start a guest pilot. Guest progress is saved in MySQL but is tied to that browser session.

The default connection uses `127.0.0.1:3306`, database `nexus_command`, username `root`, and an empty password, matching a typical Laragon installation. Override these values with the `NEXUS_DB_HOST`, `NEXUS_DB_PORT`, `NEXUS_DB_NAME`, `NEXUS_DB_USER`, and `NEXUS_DB_PASSWORD` environment variables when needed. PHP must have PDO MySQL enabled.

## Play

- Click a glowing Energy Node on the Command Deck or use **Overdrive** for an active harvest.
- Heroes autonomously harvest while equipped. Combining distinct roles increases squad synergy.
- Recruit heroes, level them, expand the squad, and buy HQ technologies with server-calculated costs.
- Unlock the five realms in order and travel between realms already reached.
- Complete Field Directives for additional Energy, Cosmic Shards, and Gems.
- Cosmic Weather rotates deterministically every three minutes: Clear Sky, Gamma Storm, Bifrost Rain, and Quantum Flare.
- Offline harvest is calculated on the server and capped by Offline Vault level, up to 24 hours.
- Multiverse Rebirth is available after reaching World 3 and holding 1,000,000 Energy. It resets current progression for permanent Prestige and Cosmic Shards.

The application has no build step or external image dependencies. Open browser developer tools and the PHP/Apache logs if the database connection or API reports an error.
