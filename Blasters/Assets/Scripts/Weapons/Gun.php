<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Weapons;

use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Transform;
use Lenga\Engine\Core\Vector3;

/**
 * Fires a projectile prefab from parallel barrels at a set rate.
 *
 * The ship's controller decides when to pull the trigger; the gun keeps the
 * rate of fire and places the shots.
 */
final class Gun extends Behaviour
{
    #[Header("Projectile")]
    #[Tooltip("The projectile prefab each barrel fires.")]
    public ?GameObject $projectile = null;
    #[Tooltip("Where the shots leave the ship. Defaults to the ship itself.")]
    public ?Transform $muzzle = null;

    #[Header("Pattern")]
    #[Range(1, 30)]
    public float $shotsPerSecond = 12.0;
    #[Range(1, 5)]
    public int $barrels = 2;
    #[Tooltip("World units between neighbouring barrels.")]
    public float $barrelGap = 0.22;

    private float $cooldown = 0.0;

    public function update(): void
    {
        $this->cooldown = max(0.0, $this->cooldown - Time::deltaTime());
    }

    /** Fires one volley when the gun has cooled down. Returns whether it fired. */
    public function fire(): bool
    {
        if ($this->cooldown > 0.0 || $this->projectile === null) {
            return false;
        }

        $origin = ($this->muzzle ?? $this->transform)->position;
        $firstOffset = -($this->barrels - 1) * $this->barrelGap / 2.0;
        for ($barrel = 0; $barrel < $this->barrels; $barrel++) {
            $offset = $firstOffset + ($barrel * $this->barrelGap);
            GameObject::instantiate($this->projectile, new Vector3($origin->x, $origin->y + $offset, $origin->z));
        }

        $this->cooldown = 1.0 / $this->shotsPerSecond;

        return true;
    }
}
