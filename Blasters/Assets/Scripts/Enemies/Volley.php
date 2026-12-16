<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Vector2;

/**
 * One firing pattern of a boss: a fan of bullets, fired in one or more bursts.
 */
final class Volley
{
    #[Tooltip("The boss phase that uses it, counting from 1.")]
    public int $phase = 1;
    #[Tooltip("The bullet prefab. Empty uses the boss's default bullet.")]
    public ?GameObject $bullet = null;
    #[Tooltip("Bullets in each burst.")]
    public int $count = 5;
    #[Tooltip("Degrees between the outermost bullets of a burst. 0 fires them all along one line.")]
    public float $spreadDegrees = 40.0;
    #[Tooltip("Centres the fan on the player's ship; otherwise it fires along Direction Degrees.")]
    public bool $aimed = true;
    #[Tooltip("When not aimed: the centre of the fan in degrees. 180 is straight left, 90 is down.")]
    public float $directionDegrees = 180.0;
    #[Tooltip("Bursts fired one after another.")]
    public int $bursts = 1;
    #[Tooltip("Seconds between bursts.")]
    public float $burstInterval = 0.2;
    #[Tooltip("Degrees each burst turns from the one before, so the bursts sweep or, with many bursts, spiral. Positive turns clockwise on screen. A turning volley aims only its first burst; at 0 every burst aims afresh.")]
    public float $turnDegrees = 0.0;
    #[Tooltip("Seconds of quiet after the last burst, before the next volley.")]
    public float $restAfter = 1.0;
    #[Tooltip("Where bullets leave the boss, in world units from its centre.")]
    public ?Vector2 $offset = null;
}
