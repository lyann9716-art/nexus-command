<?php
declare(strict_types=1);

final class GameConstants
{
    public const CLICK_RATE_LIMIT = 8;
    public const CLICK_RATE_WINDOW_SECONDS = 1;
    public const ENERGY_PER_CLICK = 1;

    public const OFFLINE_BASE_CAP_SECONDS = 14400;
    public const OFFLINE_CAP_PER_VAULT_LEVEL_SECONDS = 7200;
    public const OFFLINE_MAX_CAP_SECONDS = 86400;
    public const MAX_OFFLINE_VAULT_LEVEL = 10;

    public const HERO_LEVEL_COST_GROWTH = 1.35;
    public const UPGRADE_COST_GROWTH = 1.65;
    public const BASE_SUMMON_COST = 1000;
    public const SUMMON_COST_GROWTH = 1.25;
    public const ROLE_SYNERGY_PER_EXTRA_ROLE = 0.05;
    public const WEATHER_CYCLE_SECONDS = 180;
    public const WEATHER_PHASE_SECONDS = 45;

    public static function heroLevelCost(int $baseCost, int $currentLevel): int
    {
        return self::scaledCost($baseCost, self::HERO_LEVEL_COST_GROWTH, $currentLevel);
    }

    public static function upgradeCost(int $baseCost, float $growth, int $currentLevel): int
    {
        return self::scaledCost($baseCost, $growth, $currentLevel);
    }

    public static function summonCost(int $summonCount): int
    {
        return self::scaledCost(self::BASE_SUMMON_COST, self::SUMMON_COST_GROWTH, $summonCount);
    }

    public static function offlineCapSeconds(int $vaultLevel): int
    {
        $level = max(0, min(self::MAX_OFFLINE_VAULT_LEVEL, $vaultLevel));
        return min(
            self::OFFLINE_MAX_CAP_SECONDS,
            self::OFFLINE_BASE_CAP_SECONDS + ($level * self::OFFLINE_CAP_PER_VAULT_LEVEL_SECONDS)
        );
    }

    public static function squadSynergyMultiplier(int $distinctRoles): float
    {
        $extraRoles = max(0, min(3, $distinctRoles - 1));
        return 1.0 + ($extraRoles * self::ROLE_SYNERGY_PER_EXTRA_ROLE);
    }

    public static function weatherAt(int $unixTimestamp): array
    {
        $phase = (($unixTimestamp % self::WEATHER_CYCLE_SECONDS) + self::WEATHER_CYCLE_SECONDS)
            % self::WEATHER_CYCLE_SECONDS;
        $weatherIndex = intdiv($phase, self::WEATHER_PHASE_SECONDS);

        $weather = [
            ['key' => 'clear_sky', 'name' => 'Clear Sky', 'energy_multiplier' => 1.0, 'shard_multiplier' => 1.0],
            ['key' => 'gamma_storm', 'name' => 'Gamma Storm', 'energy_multiplier' => 2.5, 'shard_multiplier' => 1.0],
            ['key' => 'bifrost_rain', 'name' => 'Bifrost Rain', 'energy_multiplier' => 1.0, 'shard_multiplier' => 3.0],
            ['key' => 'quantum_flare', 'name' => 'Quantum Flare', 'energy_multiplier' => 5.0, 'shard_multiplier' => 5.0],
        ];

        return $weather[$weatherIndex];
    }

    private static function scaledCost(int $baseCost, float $growth, int $level): int
    {
        if ($baseCost < 0 || $growth < 1.0 || $level < 0) {
            throw new InvalidArgumentException('Cost inputs must be non-negative and growth must be at least 1.');
        }

        $cost = ceil($baseCost * ($growth ** $level));
        return (int) min((float) PHP_INT_MAX, max(0.0, $cost));
    }
}
