<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Payload of {@see GameEventType::PlayerLifeLost}, sent each time the player loses a life.
 */
final class PlayerLifeLost
{
    /**
     * @param int $livesLeft Lives remaining after this one; 0 means the game is over.
     */
    public function __construct(
        public readonly int $livesLeft,
    ) {
    }

    public bool $isGameOver {
        get => $this->livesLeft <= 0;
    }
}
