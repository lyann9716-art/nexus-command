<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

api_run(function (): void {
    api_require_post();
    api_require_csrf();
    $userId = api_require_user();
    $input = api_input();
    $action = $input['action'] ?? '';
    $worldId = filter_var($input['world_id'] ?? null, FILTER_VALIDATE_INT);
    if ($worldId === false || $worldId === null || $worldId < 1) {
        throw new InvalidArgumentException('Choose a valid farming world.');
    }

    $pdo = api_database();
    GameEngine::synchronize($pdo, $userId);
    $pdo->beginTransaction();
    try {
        $profileStatement = $pdo->prepare(
            'SELECT energy, rebirth_count, current_world_id, highest_world_id
             FROM player_stats WHERE user_id = :user_id FOR UPDATE'
        );
        $profileStatement->execute(['user_id' => $userId]);
        $profile = $profileStatement->fetch();
        if (!$profile) {
            throw new DomainException('Player profile was not found.');
        }

        $worldStatement = $pdo->prepare('SELECT * FROM worlds WHERE id = :world_id');
        $worldStatement->execute(['world_id' => $worldId]);
        $world = $worldStatement->fetch();
        if (!$world) {
            throw new InvalidArgumentException('That farming world does not exist.');
        }

        if ($action === 'unlock') {
            $highestWorld = (int) $profile['highest_world_id'];
            if ($worldId !== $highestWorld + 1) {
                throw new DomainException('Unlock the next frontier in order.');
            }
            if ((int) $profile['rebirth_count'] < (int) $world['required_rebirths']) {
                throw new DomainException('This realm requires more Multiverse Rebirths.');
            }
            $cost = (int) $world['unlock_energy'];
            if ((int) $profile['energy'] < $cost) {
                throw new DomainException('You need more Energy to unlock this world.');
            }

            $pdo->prepare(
                'UPDATE player_stats
                 SET energy = energy - :cost, current_world_id = :world_id, highest_world_id = :highest_world
                 WHERE user_id = :user_id'
            )->execute([
                'cost' => $cost,
                'world_id' => $worldId,
                'highest_world' => $worldId,
                'user_id' => $userId,
            ]);
            GameEngine::progressMissions($pdo, $userId, ['worlds_2' => $worldId]);
            $result = ['action' => 'unlock', 'world_id' => $worldId, 'energy_spent' => $cost];
        } elseif ($action === 'travel') {
            if ($worldId > (int) $profile['highest_world_id']) {
                throw new DomainException('Unlock this world before traveling there.');
            }
            if ((int) $profile['rebirth_count'] < (int) $world['required_rebirths']) {
                throw new DomainException('This realm requires more Multiverse Rebirths.');
            }
            $pdo->prepare('UPDATE player_stats SET current_world_id = :world_id WHERE user_id = :user_id')
                ->execute(['world_id' => $worldId, 'user_id' => $userId]);
            $result = ['action' => 'travel', 'world_id' => $worldId];
        } else {
            throw new InvalidArgumentException('Choose a valid world action.');
        }

        $pdo->commit();
        Response::success($result);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
});
