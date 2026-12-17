<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Effects;

use Blasters\Game\Scripts\Arcade\GameEventType;
use Blasters\Game\Scripts\Arcade\ShotLanded;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\ParticleSystem;

/**
 * Throws a few sparks where the player's shots hit.
 *
 * Put it on its own object with a Particle System that simulates in world
 * space and has an emission rate of 0. One object serves every hit.
 */
final class HitSparks extends Behaviour
{
    #[Tooltip("Sparks for each hit.")]
    #[Range(1, 30)]
    public int $sparksPerHit = 5;
    #[Tooltip("Only hits on objects with this tag throw sparks.")]
    public string $targetTag = 'Enemy';

    private ?ParticleSystem $sparks = null;

    public function awake(): void
    {
        $this->sparks = $this->gameObject->getComponent(ParticleSystem::class);
    }

    public function onEnable(): void
    {
        $this->onEvent(GameEventType::ShotLanded->value, $this->throwSparks(...));
    }

    private function throwSparks(ShotLanded $shot): void
    {
        if ($shot->targetTag !== $this->targetTag) {
            return;
        }

        $this->transform->position = $shot->position;
        $this->sparks?->emit($this->sparksPerHit);
    }
}
