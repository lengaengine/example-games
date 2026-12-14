<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Sent with {@see StageEnded::EVENT} when a stage is over: it is cleared and
 * its tally has shown, or GAME OVER has shown.
 */
final readonly class StageEnded
{
    public const string EVENT = 'blasters.stage.ended';

    public function __construct(
        /** True when the stage was cleared, false on GAME OVER. */
        public bool $cleared,
    ) {
    }
}
