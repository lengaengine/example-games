<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Payload of {@see GameEventType::PlayerContinued}, sent when the player takes a continue
 * after losing the last life.
 */
final readonly class PlayerContinued
{
    /**
     * @param int $lives Lives the player starts again with.
     */
    public function __construct(
        public int $lives,
    ) {
    }
}
