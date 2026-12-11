<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Sent with {@see ScoreItemCollected::EVENT} when the ship picks up a score
 * item.
 */
final readonly class ScoreItemCollected
{
    public const string EVENT = 'blasters.score-item.collected';

    /**
     * @param int $points Points the item is worth before the difficulty multiplier.
     */
    public function __construct(
        public int $points,
    ) {
    }
}
