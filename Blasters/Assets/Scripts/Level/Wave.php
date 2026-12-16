<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Level;

use Blasters\Game\Scripts\Enemies\FlightPattern;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\GameObject;

/**
 * One wave of a stage: which enemy, how many, how they are arranged and when they come.
 */
final class Wave
{
    #[Tooltip("Seconds on the stage clock when the wave starts. The clock stops while a Wait Until Clear wave waits.")]
    public float $startTime = 0.0;
    #[Tooltip("Wait until no enemies are left before starting, even after the start time. Enemies placed in the scene do not count. The stage clock stops while it waits, so the waves after it keep their spacing however long the player takes.")]
    public bool $waitUntilClear = false;

    #[Tooltip("The enemy prefab each member is made from.")]
    public ?GameObject $enemy = null;
    public int $count = 5;
    public Formation $formation = Formation::Line;
    #[Tooltip("Line and Scatter: seconds between members. V and Column: ignored.")]
    public float $spacing = 0.35;
    #[Tooltip("V and Column: world units between neighbouring members. Scatter: the most a member enters above or below the entry height.")]
    public float $gap = 0.8;
    #[Tooltip("Height where the wave enters, in world units.")]
    public float $entryY = 0.0;

    public FlightPattern $pattern = FlightPattern::Straight;

    #[Tooltip("A pickup the last member to enter leaves when the player destroys it.")]
    public ?GameObject $drop = null;

    #[Tooltip("Change how fast the starfield scrolls when this wave starts.")]
    public bool $changesScroll = false;
    #[Tooltip("With Changes Scroll: the starfield speed from this wave on, as a multiple of the normal speed.")]
    public float $scrollMultiplier = 1.0;
}
