<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

api_run(function (): void {
    api_require_post();
    api_require_csrf();
    $userId = api_require_user();
    $input = api_input();
    $upgradeId = filter_var($input['upgrade_id'] ?? null, FILTER_VALIDATE_INT);
    if ($upgradeId === false || $upgradeId === null || $upgradeId < 1) {
        throw new InvalidArgumentException('Choose a valid HQ upgrade.');
    }

    $pdo = api_database();
    GameEngine::synchronize($pdo, $userId);
    $pdo->beginTransaction();
    try {
        $profileStatement = $pdo->prepare(
            'SELECT energy, cosmic_shards, gems FROM player_stats WHERE user_id = :user_id FOR UPDATE'
        );
        $profileStatement->execute(['user_id' => $userId]);
        $profile = $profileStatement->fetch();
        if (!$profile) {
            throw new DomainException('Player profile was not found.');
        }

        $upgradeStatement = $pdo->prepare('SELECT * FROM upgrades WHERE id = :id');
        $upgradeStatement->execute(['id' => $upgradeId]);
        $upgrade = $upgradeStatement->fetch();
        if (!$upgrade) {
            throw new InvalidArgumentException('That HQ upgrade does not exist.');
        }
        $levelStatement = $pdo->prepare(
            'SELECT level FROM player_upgrades WHERE user_id = :user_id AND upgrade_id = :upgrade_id FOR UPDATE'
        );
        $levelStatement->execute(['user_id' => $userId, 'upgrade_id' => $upgradeId]);
        $storedLevel = $levelStatement->fetchColumn();
        if ($storedLevel === false) {
            throw new DomainException('Your HQ technology records are unavailable. Reload your command profile.');
        }
        $level = (int) $storedLevel;
        if ($level >= (int) $upgrade['max_level']) {
            throw new DomainException('This HQ technology is already at maximum level.');
        }

        $cost = GameConstants::upgradeCost(
            (int) $upgrade['base_cost'],
            (float) $upgrade['cost_growth'],
            $level
        );
        $currency = (string) $upgrade['currency'];
        if (!in_array($currency, ['energy', 'cosmic_shards', 'gems'], true)) {
            throw new RuntimeException('Upgrade catalog has an unsupported currency.');
        }
        if ((int) $profile[$currency] < $cost) {
            throw new DomainException('You do not have enough ' . ($currency === 'cosmic_shards' ? 'Cosmic Shards' : ucfirst($currency)) . '.');
        }

        $pdo->prepare("UPDATE player_stats SET {$currency} = {$currency} - :cost WHERE user_id = :user_id")
            ->execute(['cost' => $cost, 'user_id' => $userId]);
        $pdo->prepare(
            'UPDATE player_upgrades SET level = level + 1
             WHERE user_id = :user_id AND upgrade_id = :upgrade_id'
        )->execute(['user_id' => $userId, 'upgrade_id' => $upgradeId]);

        $newLevel = $level + 1;
        if ($upgrade['upgrade_key'] === 'offline_vault') {
            $pdo->prepare('UPDATE player_stats SET offline_vault_level = :level WHERE user_id = :user_id')
                ->execute(['level' => $newLevel, 'user_id' => $userId]);
        } elseif ($upgrade['upgrade_key'] === 'squad_capacity') {
            $pdo->prepare('UPDATE player_stats SET squad_capacity = 3 + :level WHERE user_id = :user_id')
                ->execute(['level' => $newLevel, 'user_id' => $userId]);
        }

        GameEngine::progressMissions($pdo, $userId, ['upgrade_levels_5' => 1]);
        $pdo->commit();
        Response::success([
            'upgrade_id' => (int) $upgradeId,
            'level' => $newLevel,
            'energy_spent' => $currency === 'energy' ? $cost : 0,
            'currency_spent' => $currency === 'energy' ? null : $currency,
            'cost' => $cost,
        ]);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
});
