<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

api_run(function (): void {
    api_require_post();
    api_require_csrf();
    $userId = api_require_user();
    $pdo = api_database();

    GameEngine::synchronize($pdo, $userId);
    $pdo->beginTransaction();
    try {
        $profileStatement = $pdo->prepare(
            'SELECT energy, lifetime_energy, cosmic_shards, rebirth_count,
                    prestige_multiplier, highest_world_id
             FROM player_stats WHERE user_id = :user_id FOR UPDATE'
        );
        $profileStatement->execute(['user_id' => $userId]);
        $profile = $profileStatement->fetch();
        if (!$profile) {
            throw new DomainException('Player profile was not found.');
        }
        if ((int) $profile['highest_world_id'] < 3) {
            throw new DomainException('Unlock Aether Crown (World 3) before rebirth.');
        }
        if ((int) $profile['energy'] < 1000000) {
            throw new DomainException('You need 1,000,000 Energy to begin a Multiverse Rebirth.');
        }

        $shardsEarned = max(25, (int) floor(sqrt((int) $profile['lifetime_energy'] / 1000)));
        $newRebirthCount = (int) $profile['rebirth_count'] + 1;
        $newPrestige = (float) $profile['prestige_multiplier'] + 0.25;
        $pdo->prepare(
            'UPDATE player_stats
             SET energy = 0,
                 cosmic_shards = cosmic_shards + :shards,
             energy_fraction = 0,
             shard_fraction = 0,
                 rebirth_count = :rebirth_count,
                 prestige_multiplier = :prestige_multiplier,
                 current_world_id = 1,
                 highest_world_id = 1,
                 offline_vault_level = 0,
                 squad_capacity = 3,
                 last_sync_at = UTC_TIMESTAMP(6),
                 click_window_started_at = NULL,
                 click_window_count = 0
             WHERE user_id = :user_id'
        )->execute([
            'shards' => $shardsEarned,
            'rebirth_count' => $newRebirthCount,
            'prestige_multiplier' => $newPrestige,
            'user_id' => $userId,
        ]);
        $pdo->prepare('UPDATE player_upgrades SET level = 0 WHERE user_id = :user_id')
            ->execute(['user_id' => $userId]);
        $pdo->prepare('DELETE FROM player_heroes WHERE user_id = :user_id')
            ->execute(['user_id' => $userId]);
        $pdo->prepare(
            'INSERT INTO player_heroes (user_id, hero_id, level, is_equipped)
             VALUES (:user_id, 1, 1, 1)'
        )->execute(['user_id' => $userId]);
        $pdo->prepare(
            'UPDATE player_missions
             SET progress = 0, completed_at = NULL
             WHERE user_id = :user_id AND is_claimed = 0'
        )->execute(['user_id' => $userId]);
        GameEngine::progressMissions($pdo, $userId, ['rebirths_1' => 1]);

        $pdo->commit();
        Response::success([
            'rebirth_count' => $newRebirthCount,
            'cosmic_shards_earned' => $shardsEarned,
            'prestige_multiplier' => $newPrestige,
        ]);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
});
