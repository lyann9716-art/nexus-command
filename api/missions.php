<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

api_run(function (): void {
    api_require_post();
    api_require_csrf();
    $userId = api_require_user();
    $input = api_input();
    $missionId = filter_var($input['mission_id'] ?? null, FILTER_VALIDATE_INT);
    if ($missionId === false || $missionId === null || $missionId < 1) {
        throw new InvalidArgumentException('Choose a valid mission.');
    }

    $pdo = api_database();
    $pdo->beginTransaction();
    try {
        $lockPlayer = $pdo->prepare('SELECT user_id FROM player_stats WHERE user_id = :user_id FOR UPDATE');
        $lockPlayer->execute(['user_id' => $userId]);
        if (!$lockPlayer->fetchColumn()) {
            throw new DomainException('Player profile was not found.');
        }

        $missionStatement = $pdo->prepare(
            'SELECT m.target_amount, m.reward_energy, m.reward_shards, m.reward_gems,
                    pm.progress, pm.is_claimed
             FROM missions m
             INNER JOIN player_missions pm ON pm.mission_id = m.id AND pm.user_id = :user_id
             WHERE m.id = :mission_id FOR UPDATE'
        );
        $missionStatement->execute(['user_id' => $userId, 'mission_id' => $missionId]);
        $mission = $missionStatement->fetch();
        if (!$mission) {
            throw new InvalidArgumentException('That mission does not exist.');
        }
        if ((bool) $mission['is_claimed']) {
            throw new DomainException('This mission reward has already been claimed.');
        }
        if ((int) $mission['progress'] < (int) $mission['target_amount']) {
            throw new DomainException('Complete the mission objective before claiming its reward.');
        }

        $pdo->prepare(
            'UPDATE player_stats
             SET energy = energy + :energy,
                 cosmic_shards = cosmic_shards + :shards,
                 gems = gems + :gems
             WHERE user_id = :user_id'
        )->execute([
            'energy' => (int) $mission['reward_energy'],
            'shards' => (int) $mission['reward_shards'],
            'gems' => (int) $mission['reward_gems'],
            'user_id' => $userId,
        ]);
        $pdo->prepare(
            'UPDATE player_missions SET is_claimed = 1
             WHERE user_id = :user_id AND mission_id = :mission_id'
        )->execute(['user_id' => $userId, 'mission_id' => $missionId]);

        $pdo->commit();
        Response::success([
            'mission_id' => (int) $missionId,
            'reward' => [
                'energy' => (int) $mission['reward_energy'],
                'cosmic_shards' => (int) $mission['reward_shards'],
                'gems' => (int) $mission['reward_gems'],
            ],
        ]);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
});
