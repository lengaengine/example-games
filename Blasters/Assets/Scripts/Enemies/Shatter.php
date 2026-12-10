<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Random;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;

/**
 * Breaks a destroyed enemy into smaller pieces, such as a large asteroid
 * into medium ones. The pieces fan out above and below the line it was on.
 *
 * Needs an {@see Enemy} on the same object.
 */
final class Shatter extends Behaviour
{
    #[Tooltip("The enemy prefab each piece is made from.")]
    public ?GameObject $piece = null;
    #[Range(1, 6)]
    public int $count = 2;
    #[Tooltip("World units per second the pieces move apart.")]
    public float $spreadSpeed = 1.5;

    public function start(): void
    {
        $this->gameObject->getComponent(Enemy::class)?->onDefeated->add($this->breakApart(...));
    }

    private function breakApart(Vector3 $position): void
    {
        if ($this->piece === null) {
            return;
        }

        for ($index = 0; $index < $this->count; $index++) {
            // Spread the pieces evenly from above to below, with a little jitter.
            $share = $this->count === 1 ? 0.0 : $index / ($this->count - 1) * 2.0 - 1.0;
            $drift = new Vector2(
                Random::rangeFloat(-0.3, 0.3) * $this->spreadSpeed,
                ($share + Random::rangeFloat(-0.2, 0.2)) * $this->spreadSpeed
            );

            $spawned = GameObject::instantiate($this->piece, new Vector3($position->x, $position->y + $share * 0.3, 0.0));
            $enemy = $spawned instanceof GameObject ? $spawned->getComponent(Enemy::class) : null;
            if ($enemy !== null) {
                $enemy->drift = $drift;
            }
        }
    }
}
