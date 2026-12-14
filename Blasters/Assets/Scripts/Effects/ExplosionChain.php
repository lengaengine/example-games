<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Effects;

use Generator;
use Lenga\Engine\Attributes\Min;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Random;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Core\WaitForSeconds;

/**
 * Sets off a run of explosions across an area, one after another, then
 * removes itself.
 *
 * Put it on its own prefab and give that prefab to a large enemy's
 * DefeatEffect, so a hull or mid-boss goes up in several blasts rather
 * than one.
 */
final class ExplosionChain extends Behaviour
{
    #[Tooltip("The explosion prefab placed at each step of the chain.")]
    public ?GameObject $explosion = null;
    #[Tooltip("Explosions in the chain. The first goes off at once, at the centre.")]
    #[Min(1)]
    public int $count = 5;
    #[Tooltip("Seconds from the first explosion to the last.")]
    #[Min(0)]
    public float $duration = 0.6;
    #[Tooltip("World units from the centre that later explosions may appear, across and up.")]
    public ?Vector2 $area = null;

    public function start(): void
    {
        $this->startCoroutine($this->detonate());
    }

    private function detonate(): Generator
    {
        $count = max(1, $this->count);
        $interval = $count > 1 ? max(0.0, $this->duration) / ($count - 1) : 0.0;
        $area = $this->area ?? new Vector2(1.0, 0.6);
        $centre = $this->transform->position;

        for ($blast = 0; $blast < $count; $blast++) {
            if ($this->explosion !== null) {
                $spread = $blast === 0 ? 0.0 : 1.0;
                GameObject::instantiate($this->explosion, new Vector3(
                    $centre->x + Random::rangeFloat(-$area->x, $area->x) * $spread,
                    $centre->y + Random::rangeFloat(-$area->y, $area->y) * $spread,
                    0.0
                ));
            }

            if ($blast < $count - 1) {
                yield new WaitForSeconds($interval);
            }
        }

        $this->gameObject->destroy();
    }
}
