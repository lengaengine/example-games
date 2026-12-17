<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Payload of {@see GameEventType::StageEnded}, sent when a stage is over: it is cleared and
 * its tally has shown, or GAME OVER has shown.
 */
final readonly class StageEnded
{
    public function __construct(
        /** True when the stage was cleared, false on GAME OVER. */
        public bool $cleared,
    ) {
    }
}
