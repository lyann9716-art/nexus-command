<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

api_run(function (): void {
    api_require_post();
    api_require_csrf();
    $userId = api_require_user();
    $pdo = api_database();
    $pdo->beginTransaction();

    try {
        $statement = $pdo->prepare(
            'SELECT click_window_started_at, click_window_count
             FROM player_stats WHERE user_id = :user_id FOR UPDATE'
        );
        $statement->execute(['user_id' => $userId]);
        $profile = $statement->fetch();
        if (!$profile) {
            throw new DomainException('Player profile was not found.');
        }

        $windowStatement = $pdo->prepare(
            'SELECT CASE
                WHEN :started_at_empty IS NULL THEN 1
                WHEN TIMESTAMPDIFF(MICROSECOND, :started_at, UTC_TIMESTAMP(6)) >= 1000000 THEN 1
                ELSE 0
             END'
        );
        $windowStatement->execute([
            'started_at_empty' => $profile['click_window_started_at'],
            'started_at' => $profile['click_window_started_at'],
        ]);
        $resetWindow = (bool) $windowStatement->fetchColumn();
        $clickCount = $resetWindow ? 0 : (int) $profile['click_window_count'];
        if ($clickCount >= GameConstants::CLICK_RATE_LIMIT) {
            $pdo->rollBack();
            Response::error('Overdrive is recharging. Try again in a moment.', 429);
        }

        $rates = GameEngine::productionRates($pdo, $userId);
        $weather = GameConstants::weatherAt(time());
        $energy = max(1, (int) floor(
            max((float) GameConstants::ENERGY_PER_CLICK, $rates['energy_per_second'] * 0.5)
            * $rates['overdrive_multiplier']
            * $weather['energy_multiplier']
        ));

        $update = $pdo->prepare(
            'UPDATE player_stats
             SET energy = energy + :energy,
                 lifetime_energy = lifetime_energy + :lifetime_energy,
                 click_window_started_at = CASE WHEN :reset_window = 1 THEN UTC_TIMESTAMP(6) ELSE click_window_started_at END,
                 click_window_count = :click_count
             WHERE user_id = :user_id'
        );
        $update->execute([
            'energy' => $energy,
            'lifetime_energy' => $energy,
            'reset_window' => $resetWindow ? 1 : 0,
            'click_count' => $clickCount + 1,
            'user_id' => $userId,
        ]);
        GameEngine::progressMissions($pdo, $userId, [
            'harvest_energy_1' => $energy,
            'lifetime_energy_1000' => $energy,
            'lifetime_energy_1000000' => $energy,
            'overdrive_clicks_25' => 1,
        ]);

        $pdo->commit();
        Response::success([
            'energy_awarded' => $energy,
            'clicks_remaining' => GameConstants::CLICK_RATE_LIMIT - $clickCount - 1,
        ]);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
});
