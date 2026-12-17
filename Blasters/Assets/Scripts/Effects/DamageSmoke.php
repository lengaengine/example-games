<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Effects;

use Blasters\Game\Scripts\Enemies\Enemy;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\ParticleSystem;

/**
 * Starts a trail of smoke once an enemy is badly damaged.
 *
 * Put it on a child of the {@see Enemy}, next to a looping Particle System
 * with Play On Awake off.
 */
final class DamageSmoke extends Behaviour
{
    #[Tooltip("Share of its health left when the smoke starts.")]
    #[Range(0, 1)]
    public float $healthShare = 0.4;

    private ?Enemy $enemy = null;
    private ?ParticleSystem $smoke = null;
    private bool $smoking = false;

    public function start(): void
    {
        $this->enemy = $this->gameObject->getComponentInParent(Enemy::class);
        $this->smoke = $this->gameObject->getComponent(ParticleSystem::class);
    }

    public function update(): void
    {
        if ($this->smoking || $this->enemy === null) {
            return;
        }

        if ($this->enemy->health <= $this->enemy->startingHealth * $this->healthShare) {
            $this->smoking = true;
            $this->smoke?->play();
        }
    }
}
