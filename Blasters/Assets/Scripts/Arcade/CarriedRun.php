<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * The run as it leaves a cleared stage, carried into the next stage's scene:
 * the score, the credits used, the score that earns the next extra life, the
 * lives left and the Blaster's power level. The difficulty is a game setting
 * and carries by itself. The chain, the kills and the misses start again on
 * every stage, for its own Stage Clear tally.
 */
final class CarriedRun
{
    private static ?self $next = null;

    public function __construct(
        public readonly int $score,
        public readonly int $credits,
        public readonly int $nextExtraLifeAt,
        public readonly int $lives,
        public readonly int $blasterLevel,
    ) {
    }

    /** Keeps the run until the next stage takes it. */
    public static function carry(self $run): void
    {
        self::$next = $run;
    }

    /** Returns the carried run once, or null when the stage starts a new run. */
    public static function take(): ?self
    {
        $run = self::$next;
        self::$next = null;

        return $run;
    }
}
