<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Payload of {@see GameEventType::ScoreItemCollected}, sent when the ship picks up a score
 * item.
 */
final readonly class ScoreItemCollected
{
    /**
     * @param int $points Points the item is worth before the difficulty multiplier.
     */
    public function __construct(
        public int $points,
    ) {
    }
}
