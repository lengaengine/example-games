<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * One line of the high score table.
 */
final readonly class HighScore
{
    public function __construct(
        /** Three letters the player entered. */
        public string $initials,
        public int $score,
        /** Credits used to reach the score: 1, plus one for each continue. */
        public int $credits,
        /** How far the play got. */
        public StageReached $stageReached,
    ) {
    }
}
