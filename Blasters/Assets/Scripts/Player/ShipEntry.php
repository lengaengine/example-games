<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Player;

use Blasters\Game\Scripts\Arcade\PlayerContinued;
use Blasters\Game\Scripts\Arcade\PlayerLifeLost;
use Generator;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\RequireComponent;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Rigidbody2D;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Core\WaitForSeconds;

/**
 * Flies the ship in from the left to its place in the scene, then hands the
 * controls to the player: at the start of a stage, after each life lost and
 * after a continue. A hit therefore never leaves the ship where it was hit.
 *
 * Put it on the ship, next to its {@see PlayerController} and
 * {@see PlayerLives}. The ship's place is where it sits in the scene.
 */
#[RequireComponent(Rigidbody2D::class, PlayerController::class)]
final class ShipEntry extends Behaviour
{
    #[Header("Flight")]
    #[Tooltip("World units left of its place in the scene where the ship starts.")]
    public float $entryDistance = 5.0;
    #[Tooltip("Seconds the ship takes to fly in.")]
    #[Range(0.2, 4)]
    public float $flightSeconds = 1.2;

    #[Header("Loss")]
    #[Tooltip("Effect left where the ship is hit, such as an explosion. Leave empty for none.")]
    public ?GameObject $lossEffect = null;

    private ?Vector3 $place = null;
    private int $flight = 0;

    public function awake(): void
    {
        $this->place = $this->transform->position;
    }

    public function onEnable(): void
    {
        $this->onEvent(PlayerLifeLost::EVENT, $this->onLifeLost(...));
        $this->onEvent(PlayerContinued::EVENT, fn () => $this->flyIn());
    }

    /** Puts the ship left of its place and flies it there; the player has no control until it arrives. */
    public function flyIn(): void
    {
        $this->startCoroutine($this->fly(++$this->flight));
    }

    private function onLifeLost(PlayerLifeLost $loss): void
    {
        if ($this->lossEffect !== null) {
            GameObject::instantiate($this->lossEffect, $this->transform->position);
        }

        // With no lives left the ship leaves play; a continue brings it back.
        if ($loss->livesLeft > 0) {
            $this->flyIn();
        }
    }

    private function fly(int $flight): Generator
    {
        $place = $this->place ?? $this->transform->position;
        $body = $this->gameObject->getComponent(Rigidbody2D::class);
        $controller = $this->gameObject->getComponent(PlayerController::class);
        if ($controller !== null) {
            $controller->enabled = false;
        }

        $this->transform->position = new Vector3($place->x - $this->entryDistance, $place->y, $place->z);
        if ($body !== null) {
            $body->velocity = new Vector3($this->entryDistance / $this->flightSeconds, 0.0, 0.0);
        }
        yield new WaitForSeconds($this->flightSeconds);

        if ($flight !== $this->flight) {
            return;
        }

        if ($body !== null) {
            $body->velocity = Vector3::zero();
        }
        if ($controller !== null) {
            $controller->enabled = true;
        }
    }
}
