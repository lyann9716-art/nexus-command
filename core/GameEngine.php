<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/game_constants.php';

final class GameEngine
{
    public static function synchronize(PDO $pdo, int $userId): array
    {
        $pdo->beginTransaction();
        try {
            $statement = $pdo->prepare(
                'SELECT energy, cosmic_shards, energy_fraction, shard_fraction, offline_vault_level,
                        UNIX_TIMESTAMP(last_sync_at) AS last_sync_epoch,
                        UNIX_TIMESTAMP(UTC_TIMESTAMP()) AS now_epoch
                 FROM player_stats WHERE user_id = :user_id FOR UPDATE'
            );
            $statement->execute(['user_id' => $userId]);
            $player = $statement->fetch();
            if (!$player) {
                throw new DomainException('Player profile was not found.');
            }

            $rawElapsed = max(0, (int) $player['now_epoch'] - (int) $player['last_sync_epoch']);
            $elapsed = min($rawElapsed, GameConstants::offlineCapSeconds((int) $player['offline_vault_level']));
            $rates = self::productionRates($pdo, $userId);
            [$energy, $shards, $energyFraction, $shardFraction] = self::calculateRewards(
                $rates['energy_per_second'],
                $rates['shards_per_second'],
                (int) $player['last_sync_epoch'],
                $elapsed,
                (float) $player['energy_fraction'],
                (float) $player['shard_fraction']
            );

            $update = $pdo->prepare(
                'UPDATE player_stats
                 SET energy = energy + :energy,
                     cosmic_shards = cosmic_shards + :shards,
                     energy_fraction = :energy_fraction,
                     shard_fraction = :shard_fraction,
                     lifetime_energy = lifetime_energy + :lifetime_energy,
                     last_sync_at = UTC_TIMESTAMP(6)
                 WHERE user_id = :user_id'
            );
            $update->execute([
                'energy' => $energy,
                'shards' => $shards,
                'energy_fraction' => $energyFraction,
                'shard_fraction' => $shardFraction,
                'lifetime_energy' => $energy,
                'user_id' => $userId,
            ]);

            if ($energy > 0) {
                self::progressMissions($pdo, $userId, [
                    'harvest_energy_1' => $energy,
                    'lifetime_energy_1000' => $energy,
                    'lifetime_energy_1000000' => $energy,
                ]);
            }

            $pdo->commit();
            return [
                'energy' => $energy,
                'shards' => $shards,
                'elapsed_seconds' => $elapsed,
                'capped' => $rawElapsed > $elapsed,
            ];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }

    public static function productionRates(PDO $pdo, int $userId): array
    {
        $statement = $pdo->prepare(
            'SELECT h.role, h.base_harvest_rate, h.energy_multiplier, h.shard_multiplier,
                    h.overdrive_multiplier, ph.level
             FROM player_heroes ph
             INNER JOIN heroes h ON h.id = ph.hero_id
             WHERE ph.user_id = :user_id AND ph.is_equipped = 1'
        );
        $statement->execute(['user_id' => $userId]);
        $heroes = $statement->fetchAll();

        $profileStatement = $pdo->prepare(
            'SELECT ps.prestige_multiplier, w.harvest_multiplier, w.shard_multiplier
             FROM player_stats ps
             INNER JOIN worlds w ON w.id = ps.current_world_id
             WHERE ps.user_id = :user_id'
        );
        $profileStatement->execute(['user_id' => $userId]);
        $profile = $profileStatement->fetch();
        if (!$profile) {
            throw new DomainException('Player profile was not found.');
        }

        $upgradeStatement = $pdo->prepare(
            'SELECT u.upgrade_key, u.effect_per_level, pu.level
             FROM upgrades u
             LEFT JOIN player_upgrades pu ON pu.upgrade_id = u.id AND pu.user_id = :user_id'
        );
        $upgradeStatement->execute(['user_id' => $userId]);
        $upgradeLevels = [];
        foreach ($upgradeStatement->fetchAll() as $upgrade) {
            $upgradeLevels[$upgrade['upgrade_key']] = [
                'level' => (int) ($upgrade['level'] ?? 0),
                'effect' => (float) $upgrade['effect_per_level'],
            ];
        }

        $harvest = 0.0;
        $shardBase = 0.0;
        $roles = [];
        foreach ($heroes as $hero) {
            $levelScale = 1.0 + (max(0, (int) $hero['level'] - 1) * 0.12);
            $baseRate = (float) $hero['base_harvest_rate'] * $levelScale;
            $harvest += $baseRate * (float) $hero['energy_multiplier'];
            $shardBase += $baseRate * (float) $hero['shard_multiplier'];
            $roles[(string) $hero['role']] = true;
        }

        $synergy = GameConstants::squadSynergyMultiplier(count($roles));
        $resonance = $upgradeLevels['node_resonance']['level'] * $upgradeLevels['node_resonance']['effect'];
        $conversion = $upgradeLevels['matter_conversion']['level'] * $upgradeLevels['matter_conversion']['effect'];
        $multiplier = (float) $profile['prestige_multiplier']
            * (float) $profile['harvest_multiplier']
            * $synergy
            * (1.0 + $resonance)
            * (1.0 + $conversion);

        return [
            'energy_per_second' => $harvest * $multiplier,
            'shards_per_second' => $shardBase * 0.005
                * (float) $profile['shard_multiplier']
                * (float) $profile['prestige_multiplier'],
            'overdrive_multiplier' => self::overdriveMultiplier($heroes, $upgradeLevels),
        ];
    }

    public static function progressMissions(PDO $pdo, int $userId, array $increments): void
    {
        $statement = $pdo->prepare(
            'UPDATE player_missions pm
             INNER JOIN missions m ON m.id = pm.mission_id
             SET pm.completed_at = CASE
                     WHEN pm.progress + :completed_amount >= m.target_amount
                     THEN COALESCE(pm.completed_at, UTC_TIMESTAMP())
                     ELSE pm.completed_at
                 END,
                 pm.progress = LEAST(m.target_amount, pm.progress + :amount)
             WHERE pm.user_id = :user_id AND m.mission_key = :mission_key AND pm.is_claimed = 0'
        );

        foreach ($increments as $missionKey => $amount) {
            $increment = max(0, (int) $amount);
            if ($increment === 0) {
                continue;
            }
            $statement->execute([
                'amount' => $increment,
                'completed_amount' => $increment,
                'user_id' => $userId,
                'mission_key' => $missionKey,
            ]);
        }
    }

    private static function calculateRewards(
        float $energyRate,
        float $shardRate,
        int $start,
        int $elapsed,
        float $energyCarry,
        float $shardCarry
    ): array
    {
        $energyTotal = max(0.0, $energyCarry);
        $shardTotal = max(0.0, $shardCarry);
        $cursor = $start;
        $remaining = $elapsed;

        while ($remaining > 0) {
            $toBoundary = GameConstants::WEATHER_PHASE_SECONDS - ($cursor % GameConstants::WEATHER_PHASE_SECONDS);
            $segment = min($remaining, $toBoundary);
            $weather = GameConstants::weatherAt($cursor);
            $energyTotal += $energyRate * $weather['energy_multiplier'] * $segment;
            $shardTotal += $shardRate * $weather['shard_multiplier'] * $segment;
            $cursor += $segment;
            $remaining -= $segment;
        }

        $energyAward = (int) floor($energyTotal);
        $shardAward = (int) floor($shardTotal);
        return [
            $energyAward,
            $shardAward,
            round($energyTotal - $energyAward, 6),
            round($shardTotal - $shardAward, 6),
        ];
    }

    private static function overdriveMultiplier(array $heroes, array $upgradeLevels): float
    {
        $heroMultiplier = 1.0;
        foreach ($heroes as $hero) {
            $heroMultiplier = max($heroMultiplier, (float) $hero['overdrive_multiplier']);
        }
        $capacitors = $upgradeLevels['overdrive_capacitors']['level']
            * $upgradeLevels['overdrive_capacitors']['effect'];
        return $heroMultiplier * (1.0 + $capacitors);
    }
}
