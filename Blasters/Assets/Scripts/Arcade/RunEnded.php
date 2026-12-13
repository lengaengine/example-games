<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Sent with {@see RunEnded::EVENT} when a play is over: the stage is cleared
 * and its tally has shown, or GAME OVER has shown.
 */
final readonly class RunEnded
{
    public const string EVENT = 'blasters.run.ended';

    public function __construct(
        /** True when the play ended by clearing the stage, false on GAME OVER. */
        public bool $stageCleared,
    ) {
    }
}
