<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Level;

use Blasters\Game\Scripts\Arcade\GameEventType;

/**
 * Payload of {@see GameEventType::StageScrollRequested}, sent to change how fast the stage
 * scrolls, as when a boss carried in by the scenery reaches its position and
 * the stage stops for the fight. The {@see LevelController} eases to it.
 */
final readonly class StageScrollRequested
{
    /**
     * @param float $multiplier The stage's scroll speed from now on, as a multiple of the normal speed. 0 stops it.
     */
    public function __construct(public float $multiplier)
    {
    }
}
