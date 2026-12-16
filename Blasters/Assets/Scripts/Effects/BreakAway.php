<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Effects;

use Blasters\Game\Scripts\Enemies\BossDirector;
use Blasters\Game\Scripts\Enemies\Enemy;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;

/**
 * Makes a piece of hull, such as an armour plate, break off and tumble away
 * when the enemy it belongs to is destroyed, or, on a boss, as a chosen phase
 * begins.
 *
 * Put it on a child of the {@see Enemy} that holds only the piece's sprite.
 */
final class BreakAway extends Behaviour
{
    #[Tooltip("World units per second it drifts. Positive Y is down the screen.")]
    public ?Vector2 $drift = null;
    #[Tooltip("Degrees per second it turns.")]
    public float $spin = 90.0;
    #[Tooltip("Seconds after the enemy is destroyed before it breaks off.")]
    public float $delay = 0.5;
    #[Tooltip("Seconds it stays in play after it breaks off.")]
    public float $lifetime = 3.0;
    #[Tooltip("On a boss: the phase, counting from 1, whose start breaks it off, or the first later phase the boss reaches. 0 breaks it off when the enemy it belongs to is destroyed.")]
    public int $breaksAtPhase = 0;

    private bool $released = false;
    private float $age = 0.0;

    public function start(): void
    {
        if ($this->breaksAtPhase > 0) {
            $this->gameObject->getComponentInParent(BossDirector::class)?->onPhaseChanged->add(function (int $phase): void {
                if ($phase >= $this->breaksAtPhase) {
                    $this->release();
                }
            });

            return;
        }

        $this->gameObject->getComponentInParent(Enemy::class)?->onDefeated->add($this->release(...));
    }

    private function release(): void
    {
        if ($this->released) {
            return;
        }

        $this->released = true;
        $this->transform->setParent(null);
    }

    public function update(): void
    {
        if (!$this->released) {
            return;
        }

        $step = Time::deltaTime();
        $this->age += $step;
        if ($this->age < $this->delay) {
            return;
        }

        if ($this->age >= $this->delay + $this->lifetime) {
            $this->gameObject->destroy();

            return;
        }

        $position = $this->transform->position;
        $this->transform->position = new Vector3(
            $position->x + ($this->drift->x ?? -1.0) * $step,
            $position->y + ($this->drift->y ?? 0.0) * $step,
            $position->z
        );
        $this->transform->rotate2D($this->spin * $step);
    }
}
