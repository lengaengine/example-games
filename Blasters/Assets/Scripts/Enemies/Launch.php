<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Vector2;

/**
 * One group of fighters a carrier launches during a boss phase.
 */
final class Launch
{
    #[Tooltip("The boss phase that launches it, counting from 1.")]
    public int $phase = 1;
    #[Tooltip("The enemy prefab each fighter is made from.")]
    public ?GameObject $fighter = null;
    #[Tooltip("Fighters in each launch.")]
    public int $count = 3;
    #[Tooltip("Seconds between fighters in one launch.")]
    public float $spacing = 0.4;
    #[Tooltip("Seconds of quiet after a launch, before the next one in the same phase.")]
    public float $restAfter = 4.0;
    #[Tooltip("Where fighters leave the carrier, in world units from its centre.")]
    public ?Vector2 $offset = null;
    public FlightPattern $pattern = FlightPattern::Straight;
}
