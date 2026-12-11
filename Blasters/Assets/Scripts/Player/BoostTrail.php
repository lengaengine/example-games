<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Player;

use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\TrailRenderer;

/**
 * Draws a trail behind the ship while the player boosts.
 *
 * Put it on a child of the ship, such as a wing tip, next to a Trail Renderer.
 */
final class BoostTrail extends Behaviour
{
    private ?PlayerController $ship = null;
    private ?TrailRenderer $trail = null;

    public function start(): void
    {
        $this->ship = $this->gameObject->getComponentInParent(PlayerController::class);
        $this->trail = $this->gameObject->getComponent(TrailRenderer::class);
        if ($this->trail !== null) {
            $this->trail->emitting = false;
        }
    }

    public function update(): void
    {
        $boosting = $this->ship?->boosting ?? false;
        if ($this->trail !== null && $this->trail->emitting !== $boosting) {
            $this->trail->emitting = $boosting;
        }
    }
}
