<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Motion;

use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Rigidbody2D;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;

/**
 * Throws the object along an arc: it leaves at its launch velocity, then its
 * fall rate pulls it down, so a rock thrown up rises, slows, and falls back.
 *
 * It moves a kinematic Rigidbody2D itself, so the arc is the same every run
 * and the object passes over scenery without bouncing. A thrower such as a
 * {@see \Blasters\Game\Scripts\Hazards\Vent} sets the launch velocity when it
 * throws; set it here for an object placed by hand. On an enemy, set the
 * Enemy flight pattern to None so the two do not both steer it.
 */
final class Arc extends Behaviour
{
    #[Header("Throw")]
    #[Tooltip("World units per second it leaves at. Positive Y is down, so a throw upward has a negative Y.")]
    public ?Vector2 $launchVelocity = null;
    #[Tooltip("World units per second added to its downward speed every second.")]
    public float $fallRate = 6.0;
    #[Tooltip("Removed once it falls below this world Y, off the bottom of the screen.")]
    public float $despawnY = 7.0;

    private ?Rigidbody2D $body = null;
    private float $age = 0.0;

    public function awake(): void
    {
        $this->body = $this->gameObject->getComponent(Rigidbody2D::class);
    }

    public function fixedUpdate(): void
    {
        if ($this->body === null) {
            return;
        }

        $this->age += Time::fixedDeltaTime();
        $launch = $this->launchVelocity ?? Vector2::zero();
        $this->body->velocity = new Vector3($launch->x, $launch->y + $this->fallRate * $this->age, 0.0);
    }

    public function update(): void
    {
        if ($this->transform->position->y > $this->despawnY) {
            $this->gameObject->destroy();
        }
    }
}
