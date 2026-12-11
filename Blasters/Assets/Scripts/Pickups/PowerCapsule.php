<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Pickups;

use Blasters\Game\Scripts\Arcade\PowerUpCollected;
use Blasters\Game\Scripts\Weapons\Gun;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Collision2D;
use Lenga\Engine\Core\Rigidbody2D;
use Lenga\Engine\Core\Vector3;

/**
 * A capsule that drifts left and raises the Blaster one power level when the
 * player's ship touches it.
 *
 * Needs a kinematic Rigidbody2D and a trigger collider.
 */
final class PowerCapsule extends Behaviour
{
    #[Tooltip("World units per second towards the left of the screen.")]
    public float $driftSpeed = 1.5;
    #[Tooltip("It leaves the game once it passes this world X.")]
    public float $despawnX = -11.0;
    public string $playerTag = 'Player';

    public function start(): void
    {
        $body = $this->gameObject->getComponent(Rigidbody2D::class);
        if ($body !== null) {
            $body->velocity = new Vector3(-$this->driftSpeed, 0.0, 0.0);
        }
    }

    public function update(): void
    {
        if ($this->transform->position->x < $this->despawnX) {
            $this->gameObject->destroy();
        }
    }

    public function onTriggerEnter2D(Collision2D $collision): void
    {
        $ship = $collision->otherGameObject;
        if ($ship === null || !$ship->compareTag($this->playerTag)) {
            return;
        }

        $ship->getComponent(Gun::class)?->raiseLevel();
        $this->emitEvent(PowerUpCollected::EVENT, new PowerUpCollected());
        $this->gameObject->destroy();
    }
}
