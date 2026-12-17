<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Settings\Difficulty;

/**
 * The result of the last play, carried from the stage to the high score screen.
 */
final class FinishedRun
{
    private static ?self $latest = null;

    public function __construct(
        public readonly int $score,
        public readonly int $credits,
        public readonly Difficulty $difficulty,
        public readonly StageReached $stageReached,
    ) {
    }

    /** Keeps a play's result until the high score screen takes it. */
    public static function record(self $run): void
    {
        self::$latest = $run;
    }

    /** Returns the last play's result once, or null when there is none. */
    public static function take(): ?self
    {
        $run = self::$latest;
        self::$latest = null;

        return $run;
    }
}
