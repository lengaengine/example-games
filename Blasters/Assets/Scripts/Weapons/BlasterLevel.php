<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Weapons;

use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;

/**
 * The shot pattern of one Blaster power level.
 */
final class BlasterLevel
{
    #[Tooltip("Shots fired forward in each volley.")]
    #[Range(1, 5)]
    public int $forwardShots = 2;
    #[Tooltip("World units between neighbouring forward shots where they leave the ship.")]
    public float $gap = 0.22;
    #[Tooltip("Degrees between neighbouring forward shots. 0 fires them in parallel.")]
    #[Range(0, 30)]
    public float $spreadDegrees = 0.0;
    #[Tooltip("Also fires one shot angled up and one angled down.")]
    public bool $sideShots = false;
    #[Tooltip("Degrees between straight ahead and each side shot.")]
    #[Range(10, 90)]
    public float $sideShotDegrees = 45.0;
}
