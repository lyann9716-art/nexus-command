CREATE DATABASE IF NOT EXISTS nexus_command
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE nexus_command;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(32) NOT NULL,
    email VARCHAR(254) NULL,
    password_hash VARCHAR(255) NULL,
    is_guest TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_seen_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS worlds (
    id TINYINT UNSIGNED NOT NULL,
    name VARCHAR(64) NOT NULL,
    subtitle VARCHAR(120) NOT NULL,
    theme_key VARCHAR(32) NOT NULL,
    unlock_energy BIGINT UNSIGNED NOT NULL DEFAULT 0,
    required_rebirths SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    harvest_multiplier DECIMAL(8,3) NOT NULL DEFAULT 1.000,
    shard_multiplier DECIMAL(8,3) NOT NULL DEFAULT 1.000,
    PRIMARY KEY (id),
    UNIQUE KEY uq_worlds_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS player_stats (
    user_id BIGINT UNSIGNED NOT NULL,
    energy BIGINT UNSIGNED NOT NULL DEFAULT 0,
    cosmic_shards BIGINT UNSIGNED NOT NULL DEFAULT 0,
    gems BIGINT UNSIGNED NOT NULL DEFAULT 0,
    energy_fraction DECIMAL(12,6) NOT NULL DEFAULT 0.000000,
    shard_fraction DECIMAL(12,6) NOT NULL DEFAULT 0.000000,
    lifetime_energy BIGINT UNSIGNED NOT NULL DEFAULT 0,
    rebirth_count SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    prestige_multiplier DECIMAL(12,4) NOT NULL DEFAULT 1.0000,
    current_world_id TINYINT UNSIGNED NOT NULL DEFAULT 1,
    highest_world_id TINYINT UNSIGNED NOT NULL DEFAULT 1,
    offline_vault_level TINYINT UNSIGNED NOT NULL DEFAULT 0,
    squad_capacity TINYINT UNSIGNED NOT NULL DEFAULT 3,
    last_sync_at DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    click_window_started_at DATETIME(6) NULL,
    click_window_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id),
    KEY idx_player_stats_current_world (current_world_id),
    CONSTRAINT fk_player_stats_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_player_stats_current_world
        FOREIGN KEY (current_world_id) REFERENCES worlds (id),
    CONSTRAINT fk_player_stats_highest_world
        FOREIGN KEY (highest_world_id) REFERENCES worlds (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS heroes (
    id SMALLINT UNSIGNED NOT NULL,
    name VARCHAR(64) NOT NULL,
    epithet VARCHAR(100) NOT NULL,
    role ENUM('Harvester', 'Converter', 'Buffer', 'Striker') NOT NULL,
    rarity ENUM('Common', 'Rare', 'Epic', 'Legendary') NOT NULL,
    summon_weight SMALLINT UNSIGNED NOT NULL,
    base_harvest_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    energy_multiplier DECIMAL(8,3) NOT NULL DEFAULT 1.000,
    shard_multiplier DECIMAL(8,3) NOT NULL DEFAULT 1.000,
    overdrive_multiplier DECIMAL(8,3) NOT NULL DEFAULT 1.000,
    PRIMARY KEY (id),
    UNIQUE KEY uq_heroes_name (name),
    KEY idx_heroes_gacha_weight (rarity, summon_weight)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS player_heroes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    hero_id SMALLINT UNSIGNED NOT NULL,
    level SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    is_equipped TINYINT(1) NOT NULL DEFAULT 0,
    acquired_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_player_heroes_squad (user_id, is_equipped),
    KEY idx_player_heroes_catalog (hero_id),
    CONSTRAINT fk_player_heroes_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_player_heroes_hero
        FOREIGN KEY (hero_id) REFERENCES heroes (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS upgrades (
    id SMALLINT UNSIGNED NOT NULL,
    name VARCHAR(64) NOT NULL,
    description VARCHAR(180) NOT NULL,
    upgrade_key VARCHAR(40) NOT NULL,
    currency ENUM('energy', 'cosmic_shards', 'gems') NOT NULL DEFAULT 'energy',
    base_cost BIGINT UNSIGNED NOT NULL,
    cost_growth DECIMAL(6,3) NOT NULL DEFAULT 1.500,
    max_level SMALLINT UNSIGNED NOT NULL DEFAULT 50,
    effect_per_level DECIMAL(10,4) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_upgrades_key (upgrade_key),
    UNIQUE KEY uq_upgrades_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS player_upgrades (
    user_id BIGINT UNSIGNED NOT NULL,
    upgrade_id SMALLINT UNSIGNED NOT NULL,
    level SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (user_id, upgrade_id),
    CONSTRAINT fk_player_upgrades_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_player_upgrades_upgrade
        FOREIGN KEY (upgrade_id) REFERENCES upgrades (id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS missions (
    id SMALLINT UNSIGNED NOT NULL,
    name VARCHAR(80) NOT NULL,
    description VARCHAR(180) NOT NULL,
    mission_key VARCHAR(40) NOT NULL,
    target_amount BIGINT UNSIGNED NOT NULL,
    reward_energy BIGINT UNSIGNED NOT NULL DEFAULT 0,
    reward_shards BIGINT UNSIGNED NOT NULL DEFAULT 0,
    reward_gems BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_missions_key (mission_key)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS player_missions (
    user_id BIGINT UNSIGNED NOT NULL,
    mission_id SMALLINT UNSIGNED NOT NULL,
    progress BIGINT UNSIGNED NOT NULL DEFAULT 0,
    is_claimed TINYINT(1) NOT NULL DEFAULT 0,
    completed_at DATETIME NULL,
    PRIMARY KEY (user_id, mission_id),
    CONSTRAINT fk_player_missions_user
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_player_missions_mission
        FOREIGN KEY (mission_id) REFERENCES missions (id)
) ENGINE=InnoDB;

INSERT IGNORE INTO worlds
    (id, name, subtitle, theme_key, unlock_energy, required_rebirths, harvest_multiplier, shard_multiplier)
VALUES
    (1, 'Verdant Reach', 'A living frontier at the edge of mapped space', 'verdant', 0, 0, 1.000, 1.000),
    (2, 'Emberfall', 'Volcanic moons rich in volatile energy', 'ember', 25000, 0, 1.350, 1.100),
    (3, 'Aether Crown', 'An ancient orbital realm threaded with raw power', 'aether', 250000, 0, 1.850, 1.350),
    (4, 'The Shattered Veil', 'Broken dimensions hide a wealth of shards', 'shattered', 2500000, 1, 2.600, 2.000),
    (5, 'Eventide Singularity', 'A collapsing star beyond the known multiverse', 'eventide', 25000000, 3, 3.800, 3.000);

INSERT IGNORE INTO heroes
    (id, name, epithet, role, rarity, summon_weight, base_harvest_rate, energy_multiplier, shard_multiplier, overdrive_multiplier)
VALUES
    (1, 'Solara Venn', 'The Dawn Cartographer', 'Harvester', 'Common', 420, 4.00, 1.000, 1.000, 1.000),
    (2, 'Morrow Quill', 'Keeper of the Quiet Forge', 'Converter', 'Common', 320, 2.00, 1.180, 1.000, 1.000),
    (3, 'Aegis Rowan', 'The Horizon Shield', 'Buffer', 'Rare', 150, 2.00, 1.120, 1.000, 1.000),
    (4, 'Kestrel Nyx', 'Cometline Striker', 'Striker', 'Rare', 90, 3.00, 1.000, 1.000, 1.450),
    (5, 'Iri of the Deep', 'Tideglass Harvester', 'Harvester', 'Rare', 12, 12.00, 1.000, 1.100, 1.000),
    (6, 'Vox Meridian', 'The Shard Alchemist', 'Converter', 'Epic', 6, 8.00, 1.250, 1.350, 1.000),
    (7, 'Caelum Rook', 'Architect of Orbits', 'Buffer', 'Epic', 2, 9.00, 1.350, 1.150, 1.100),
    (8, 'The Lumen Warden', 'Last Light of the First Star', 'Striker', 'Legendary', 1, 20.00, 1.500, 1.500, 2.000);

INSERT IGNORE INTO upgrades
    (id, name, description, upgrade_key, currency, base_cost, cost_growth, max_level, effect_per_level)
VALUES
    (1, 'Offline Vault', 'Store more harvest while you are away.', 'offline_vault', 'energy', 500, 1.850, 10, 7200.0000),
    (2, 'Squad Expansion', 'Increase the number of heroes you can field.', 'squad_capacity', 'energy', 2500, 2.200, 5, 1.0000),
    (3, 'Node Resonance', 'Increase energy harvested from every node.', 'node_resonance', 'energy', 1000, 1.550, 50, 0.0800),
    (4, 'Matter Conversion', 'Improve energy conversion efficiency.', 'matter_conversion', 'energy', 3000, 1.700, 40, 0.0500),
    (5, 'Shard Attunement', 'Increase Cosmic Shards found during Bifrost Rain.', 'shard_attunement', 'cosmic_shards', 10, 1.650, 30, 0.1000),
    (6, 'Overdrive Capacitors', 'Boost active Energy Node click rewards.', 'overdrive_capacitors', 'energy', 1500, 1.600, 40, 0.1200);

INSERT IGNORE INTO missions
    (id, name, description, mission_key, target_amount, reward_energy, reward_shards, reward_gems)
VALUES
    (1, 'First Contact', 'Harvest energy from your first node.', 'harvest_energy_1', 1, 100, 0, 0),
    (2, 'Powering Up', 'Accumulate 1,000 lifetime Energy.', 'lifetime_energy_1000', 1000, 500, 0, 0),
    (3, 'Hands-On Commander', 'Perform 25 Overdrive taps.', 'overdrive_clicks_25', 25, 750, 0, 0),
    (4, 'A Growing Constellation', 'Recruit 3 heroes to your command.', 'summons_3', 3, 1200, 2, 0),
    (5, 'Bright Ideas', 'Purchase 5 levels of HQ technology.', 'upgrade_levels_5', 5, 2000, 3, 0),
    (6, 'Beyond the Frontier', 'Unlock your second farming world.', 'worlds_2', 2, 3000, 5, 0),
    (7, 'A Million Sparks', 'Harvest 1,000,000 lifetime Energy.', 'lifetime_energy_1000000', 1000000, 10000, 15, 1),
    (8, 'Across the Multiverse', 'Complete your first Multiverse Rebirth.', 'rebirths_1', 1, 25000, 50, 3);
