<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Level;

use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\GameObject;

/**
 * One scrolling layer of the level's scenery.
 */
final class ParallaxLayer
{
    #[Tooltip("The scenery object that scrolls.")]
    public ?GameObject $layer = null;
    #[Tooltip("How fast it scrolls as a share of the starfield speed. Below 1 looks farther away, above 1 looks closer.")]
    public float $speed = 1.0;
}
