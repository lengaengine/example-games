<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Vector2;

/**
 * One group of enemies a carrier launches, such as fighters or cargo.
 */
final class Launch
{
    #[Tooltip("The boss phase that launches it, counting from 1. A carrier without a Boss Director uses every launch.")]
    public int $phase = 1;
    #[Tooltip("The enemy prefab each launched enemy is made from.")]
    public ?GameObject $fighter = null;
    #[Tooltip("Enemies in each launch.")]
    public int $count = 3;
    #[Tooltip("Seconds between enemies in one launch.")]
    public float $spacing = 0.4;
    #[Tooltip("Seconds of quiet after a launch, before the next one.")]
    public float $restAfter = 4.0;
    #[Tooltip("Where launched enemies leave the carrier, in world units from its centre.")]
    public ?Vector2 $offset = null;
    public FlightPattern $pattern = FlightPattern::Straight;
}
