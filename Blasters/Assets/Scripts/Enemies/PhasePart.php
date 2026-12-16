<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\GameObject;

/**
 * A part of a boss that is only present for some of its phases, such as arms
 * that fold out once the shell is gone.
 */
final class PhasePart
{
    #[Tooltip("A child of the boss, such as a gun, an arm or a beam emitter.")]
    public ?GameObject $part = null;
    #[Tooltip("The first phase it is present in, counting from 1.")]
    public int $fromPhase = 1;
    #[Tooltip("The first phase it is gone from. 0 keeps it until the boss is destroyed.")]
    public int $untilPhase = 0;

    /** Whether it is present in a phase, counting from 1. */
    public function presentIn(int $phase): bool
    {
        return $phase >= $this->fromPhase && ($this->untilPhase <= 0 || $phase < $this->untilPhase);
    }
}
