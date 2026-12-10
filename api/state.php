<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

api_run(function (): void {
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
        header('Allow: GET');
        Response::error('This endpoint requires GET.', 405);
    }

    $userId = api_require_user();
    $pdo = api_database();
    $offline = GameEngine::synchronize($pdo, $userId);

    $profileStatement = $pdo->prepare(
        'SELECT ps.energy, ps.cosmic_shards, ps.gems, ps.lifetime_energy,
                ps.rebirth_count, ps.prestige_multiplier, ps.current_world_id,
                ps.highest_world_id, ps.offline_vault_level, ps.squad_capacity,
                ps.last_sync_at, u.username, u.is_guest,
                w.name AS current_world_name
         FROM player_stats ps
         INNER JOIN users u ON u.id = ps.user_id
         INNER JOIN worlds w ON w.id = ps.current_world_id
         WHERE ps.user_id = :user_id'
    );
    $profileStatement->execute(['user_id' => $userId]);
    $profile = $profileStatement->fetch();
    if (!$profile) {
        throw new DomainException('Player profile was not found.');
    }

    $heroes = $pdo->query(
        'SELECT id, name, epithet, role, rarity, summon_weight,
                base_harvest_rate, energy_multiplier, shard_multiplier, overdrive_multiplier
         FROM heroes ORDER BY id'
    )->fetchAll();
    $ownedHeroesStatement = $pdo->prepare(
        'SELECT ph.id AS player_hero_id, ph.hero_id, ph.level, ph.is_equipped,
                h.name, h.epithet, h.role, h.rarity, h.base_harvest_rate,
                h.energy_multiplier, h.shard_multiplier, h.overdrive_multiplier
         FROM player_heroes ph
         INNER JOIN heroes h ON h.id = ph.hero_id
         WHERE ph.user_id = :user_id ORDER BY ph.is_equipped DESC, h.rarity DESC, h.name'
    );
    $ownedHeroesStatement->execute(['user_id' => $userId]);

    $upgradeStatement = $pdo->prepare(
        'SELECT u.id, u.name, u.description, u.upgrade_key, u.currency, u.base_cost,
                u.cost_growth, u.max_level, u.effect_per_level, pu.level
         FROM upgrades u
         LEFT JOIN player_upgrades pu ON pu.upgrade_id = u.id AND pu.user_id = :user_id
         ORDER BY u.id'
    );
    $upgradeStatement->execute(['user_id' => $userId]);
    $upgrades = $upgradeStatement->fetchAll();
    foreach ($upgrades as &$upgrade) {
        $upgrade['level'] = (int) ($upgrade['level'] ?? 0);
        $upgrade['next_cost'] = $upgrade['level'] < (int) $upgrade['max_level']
            ? GameConstants::upgradeCost((int) $upgrade['base_cost'], (float) $upgrade['cost_growth'], $upgrade['level'])
            : null;
    }
    unset($upgrade);

    $worldStatement = $pdo->prepare(
        'SELECT id, name, subtitle, theme_key, unlock_energy, required_rebirths,
                harvest_multiplier, shard_multiplier
         FROM worlds ORDER BY id'
    );
    $worldStatement->execute();
    $worlds = $worldStatement->fetchAll();
    foreach ($worlds as &$world) {
        $world['is_unlocked'] = (int) $world['id'] <= (int) $profile['highest_world_id'];
        $world['is_current'] = (int) $world['id'] === (int) $profile['current_world_id'];
    }
    unset($world);

    $missionsStatement = $pdo->prepare(
        'SELECT m.id, m.name, m.description, m.mission_key, m.target_amount,
                m.reward_energy, m.reward_shards, m.reward_gems,
                pm.progress, pm.is_claimed, pm.completed_at
         FROM missions m
         INNER JOIN player_missions pm ON pm.mission_id = m.id AND pm.user_id = :user_id
         ORDER BY m.id'
    );
    $missionsStatement->execute(['user_id' => $userId]);
    $weather = GameConstants::weatherAt(time());
    $rates = GameEngine::productionRates($pdo, $userId);
    $heroCountStatement = $pdo->prepare('SELECT COUNT(*) FROM player_heroes WHERE user_id = :user_id');
    $heroCountStatement->execute(['user_id' => $userId]);
    $ownedHeroCount = (int) $heroCountStatement->fetchColumn();

    Response::success([
        'user' => [
            'id' => $userId,
            'username' => (string) $profile['username'],
            'is_guest' => (bool) $profile['is_guest'],
        ],
        'player' => [
            'energy' => (int) $profile['energy'],
            'cosmic_shards' => (int) $profile['cosmic_shards'],
            'gems' => (int) $profile['gems'],
            'lifetime_energy' => (int) $profile['lifetime_energy'],
            'rebirth_count' => (int) $profile['rebirth_count'],
            'prestige_multiplier' => (float) $profile['prestige_multiplier'],
            'current_world_id' => (int) $profile['current_world_id'],
            'current_world_name' => $profile['current_world_name'],
            'highest_world_id' => (int) $profile['highest_world_id'],
            'offline_vault_level' => (int) $profile['offline_vault_level'],
            'squad_capacity' => (int) $profile['squad_capacity'],
            'owned_hero_count' => $ownedHeroCount,
            'energy_per_second' => round($rates['energy_per_second'], 2),
            'shards_per_second' => round($rates['shards_per_second'], 3),
        ],
        'catalog' => ['heroes' => $heroes, 'upgrades' => $upgrades, 'worlds' => $worlds],
        'owned_heroes' => $ownedHeroesStatement->fetchAll(),
        'missions' => $missionsStatement->fetchAll(),
        'weather' => $weather,
        'offline_reward' => $offline,
        'summon_cost' => GameConstants::summonCost($ownedHeroCount),
    ]);
});
