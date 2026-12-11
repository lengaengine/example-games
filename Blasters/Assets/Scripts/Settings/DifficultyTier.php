<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Settings;

/**
 * Everything one difficulty changes. Enemy health is the same on every
 * difficulty, so the player's damage always feels the same.
 */
final readonly class DifficultyTier
{
    public function __construct(
        /** Multiplies the time enemies wait between shots: above 1 they fire less often. */
        public float $fireIntervalScale,
        /** Multiplies the speed of enemy bullets. */
        public float $bulletSpeedScale,
        /** Bullets added to every enemy burst; negative removes some, down to one. */
        public int $extraBulletsPerVolley,
        /** Chance, from 0 to 1, that a boss volley fired in a set direction aims at the ship instead. */
        public float $aimedShare,
        /** Bullets an enemy fires at the ship as it is destroyed. */
        public int $revengeBullets,
        /** Lives added to the ship's starting lives. */
        public int $extraLives,
        /** Multiplies the points for each enemy destroyed. */
        public float $scoreMultiplier,
    ) {
    }
}
