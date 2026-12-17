<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Lenga\Engine\Attributes\Tooltip;

/**
 * A stage of a boss fight. The boss moves to the next phase when its health
 * falls to that phase's share.
 */
final class BossPhase
{
    #[Tooltip("The phase starts when the boss's health falls to this share of its starting health. The first phase uses 1.")]
    public float $healthShare = 1.0;
    #[Tooltip("Seconds without firing when the phase starts, after its fire is cleared.")]
    public float $lull = 1.5;
}
