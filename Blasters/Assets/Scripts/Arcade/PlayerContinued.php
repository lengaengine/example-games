<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Sent with {@see PlayerContinued::EVENT} when the player takes a continue
 * after losing the last life.
 */
final readonly class PlayerContinued
{
    public const string EVENT = 'blasters.player.continued';

    /**
     * @param int $lives Lives the player starts again with.
     */
    public function __construct(
        public int $lives,
    ) {
    }
}
