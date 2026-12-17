<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Player;

use Blasters\Game\Scripts\Arcade\GameEventType;
use Blasters\Game\Scripts\Arcade\PlayerContinued;
use Blasters\Game\Scripts\Arcade\PlayerLifeLost;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\RequireComponent;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Vector3;
use LogicException;

/**
 * Flies the ship in from the left to its place in the scene, then hands the
 * controls to the player: at the start of a stage, after each life lost and
 * after a continue. A hit therefore never leaves the ship where it was hit.
 *
 * Put it on the ship, next to its {@see PlayerController}, which flies the
 * ship, and its {@see PlayerLives}. The ship's place is where it sits in the
 * scene.
 */
#[RequireComponent(PlayerController::class)]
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

    public function awake(): void
    {
        $this->place = $this->transform->position;
    }

    public function onEnable(): void
    {
        $this->onEvent(GameEventType::PlayerLifeLost->value, $this->onLifeLost(...));
        $this->onEvent(GameEventType::PlayerContinued->value, fn () => $this->flyIn());
    }

    /** Puts the ship left of its place and flies it there; the player has no control until it arrives. */
    public function flyIn(): void
    {
        $place = $this->place ?? $this->transform->position;
        $controller = $this->gameObject->getComponent(PlayerController::class)
            ?? throw new LogicException('The ship needs a PlayerController to fly in.');

        $controller->flyIn(
            new Vector3($place->x - $this->entryDistance, $place->y, $place->z),
            $place,
            $this->flightSeconds,
        );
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
}
