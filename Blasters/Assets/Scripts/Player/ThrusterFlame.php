<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Player;

use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\SpriteAnimation;

/**
 * Lets the ship's thruster flame flare while the player boosts.
 *
 * Put it on the flame, a child of the ship, next to a SpriteAnimation whose
 * controller has a bool parameter for boosting.
 */
final class ThrusterFlame extends Behaviour
{
    #[Tooltip("Bool parameter in the flame's animation controller that is on while the ship boosts.")]
    public string $boostParameter = 'IsBoosting';

    private ?PlayerController $ship = null;
    private ?SpriteAnimation $animation = null;
    private ?bool $shownBoost = null;

    public function start(): void
    {
        $this->ship = $this->gameObject->getComponentInParent(PlayerController::class);
        $this->animation = $this->gameObject->getComponent(SpriteAnimation::class);
    }

    public function update(): void
    {
        $boosting = $this->ship?->boosting ?? false;
        if ($boosting === $this->shownBoost || $this->animation === null) {
            return;
        }

        $this->animation->setBool($this->boostParameter, $boosting);
        $this->shownBoost = $boosting;
    }
}
