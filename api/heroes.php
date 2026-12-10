<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

api_run(function (): void {
    api_require_post();
    api_require_csrf();
    $userId = api_require_user();
    $input = api_input();
    $action = $input['action'] ?? '';
    $pdo = api_database();
    GameEngine::synchronize($pdo, $userId);
    $pdo->beginTransaction();

    try {
        $profileStatement = $pdo->prepare(
            'SELECT energy, squad_capacity FROM player_stats WHERE user_id = :user_id FOR UPDATE'
        );
        $profileStatement->execute(['user_id' => $userId]);
        $profile = $profileStatement->fetch();
        if (!$profile) {
            throw new DomainException('Player profile was not found.');
        }

        if ($action === 'summon') {
            $countStatement = $pdo->prepare('SELECT COUNT(*) FROM player_heroes WHERE user_id = :user_id');
            $countStatement->execute(['user_id' => $userId]);
            $summonCount = (int) $countStatement->fetchColumn();
            $cost = GameConstants::summonCost($summonCount);
            if ((int) $profile['energy'] < $cost) {
                throw new DomainException('You need more Energy to summon a hero.');
            }

            $catalog = $pdo->query(
                'SELECT id, summon_weight FROM heroes WHERE summon_weight > 0 ORDER BY id'
            )->fetchAll();
            $weightTotal = array_sum(array_map(static fn (array $hero): int => (int) $hero['summon_weight'], $catalog));
            if ($weightTotal < 1) {
                throw new RuntimeException('The hero summon pool is empty.');
            }
            $roll = random_int(1, $weightTotal);
            $selectedHeroId = 0;
            foreach ($catalog as $hero) {
                $roll -= (int) $hero['summon_weight'];
                if ($roll <= 0) {
                    $selectedHeroId = (int) $hero['id'];
                    break;
                }
            }
            if ($selectedHeroId < 1) {
                throw new RuntimeException('Unable to select a hero from the summon pool.');
            }

            $equippedStatement = $pdo->prepare(
                'SELECT COUNT(*) FROM player_heroes WHERE user_id = :user_id AND is_equipped = 1'
            );
            $equippedStatement->execute(['user_id' => $userId]);
            $equipOnRecruit = (int) $equippedStatement->fetchColumn() < (int) $profile['squad_capacity'];

            $pdo->prepare('UPDATE player_stats SET energy = energy - :cost WHERE user_id = :user_id')
                ->execute(['cost' => $cost, 'user_id' => $userId]);
            $insert = $pdo->prepare(
                'INSERT INTO player_heroes (user_id, hero_id, level, is_equipped)
                 VALUES (:user_id, :hero_id, 1, :is_equipped)'
            );
            $insert->execute([
                'user_id' => $userId,
                'hero_id' => $selectedHeroId,
                'is_equipped' => $equipOnRecruit ? 1 : 0,
            ]);
            GameEngine::progressMissions($pdo, $userId, ['summons_3' => 1]);
            $result = [
                'action' => 'summon',
                'player_hero_id' => (int) $pdo->lastInsertId(),
                'hero_id' => $selectedHeroId,
                'energy_spent' => $cost,
                'equipped' => $equipOnRecruit,
            ];
        } elseif ($action === 'equip' || $action === 'unequip') {
            $playerHeroId = filter_var($input['player_hero_id'] ?? null, FILTER_VALIDATE_INT);
            if ($playerHeroId === false || $playerHeroId === null || $playerHeroId < 1) {
                throw new InvalidArgumentException('Choose a valid squad hero.');
            }
            $heroStatement = $pdo->prepare(
                'SELECT id, is_equipped FROM player_heroes
                 WHERE id = :id AND user_id = :user_id FOR UPDATE'
            );
            $heroStatement->execute(['id' => $playerHeroId, 'user_id' => $userId]);
            $hero = $heroStatement->fetch();
            if (!$hero) {
                throw new DomainException('That hero is not in your collection.');
            }

            $equip = $action === 'equip';
            if ($equip) {
                $equippedStatement = $pdo->prepare(
                    'SELECT COUNT(*) FROM player_heroes WHERE user_id = :user_id AND is_equipped = 1'
                );
                $equippedStatement->execute(['user_id' => $userId]);
                if (!(bool) $hero['is_equipped']
                    && (int) $equippedStatement->fetchColumn() >= (int) $profile['squad_capacity']) {
                    throw new DomainException('Your squad is at capacity. Expand it with HQ technology.');
                }
            }

            $pdo->prepare(
                'UPDATE player_heroes SET is_equipped = :is_equipped
                 WHERE id = :id AND user_id = :user_id'
            )->execute([
                'is_equipped' => $equip ? 1 : 0,
                'id' => $playerHeroId,
                'user_id' => $userId,
            ]);
            $result = ['action' => $action, 'player_hero_id' => (int) $playerHeroId];
        } elseif ($action === 'level_up') {
            $playerHeroId = filter_var($input['player_hero_id'] ?? null, FILTER_VALIDATE_INT);
            if ($playerHeroId === false || $playerHeroId === null || $playerHeroId < 1) {
                throw new InvalidArgumentException('Choose a valid squad hero.');
            }
            $heroStatement = $pdo->prepare(
                'SELECT id, level FROM player_heroes
                 WHERE id = :id AND user_id = :user_id FOR UPDATE'
            );
            $heroStatement->execute(['id' => $playerHeroId, 'user_id' => $userId]);
            $hero = $heroStatement->fetch();
            if (!$hero) {
                throw new DomainException('That hero is not in your collection.');
            }
            $level = (int) $hero['level'];
            if ($level >= 100) {
                throw new DomainException('This hero has reached the maximum level.');
            }
            $cost = GameConstants::heroLevelCost(100, max(0, $level - 1));
            if ((int) $profile['energy'] < $cost) {
                throw new DomainException('You need more Energy to level up this hero.');
            }

            $pdo->prepare('UPDATE player_stats SET energy = energy - :cost WHERE user_id = :user_id')
                ->execute(['cost' => $cost, 'user_id' => $userId]);
            $pdo->prepare('UPDATE player_heroes SET level = level + 1 WHERE id = :id')
                ->execute(['id' => $playerHeroId]);
            $result = [
                'action' => 'level_up',
                'player_hero_id' => (int) $playerHeroId,
                'level' => $level + 1,
                'energy_spent' => $cost,
            ];
        } else {
            throw new InvalidArgumentException('Choose a valid hero action.');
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
