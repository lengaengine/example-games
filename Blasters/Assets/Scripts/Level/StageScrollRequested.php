<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Level;

/**
 * Sent with {@see StageScrollRequested::EVENT} to change how fast the stage
 * scrolls, as when a boss carried in by the scenery reaches its position and
 * the stage stops for the fight. The {@see LevelController} eases to it.
 */
final readonly class StageScrollRequested
{
    public const string EVENT = 'blasters.stage.scroll-requested';

    /**
     * @param float $multiplier The stage's scroll speed from now on, as a multiple of the normal speed. 0 stops it.
     */
    public function __construct(public float $multiplier)
    {
    }
}
