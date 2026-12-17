<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Vector3;

/**
 * Leaves an effect, such as an explosion, where the player destroyed an
 * enemy.
 *
 * Needs an {@see Enemy} on the same object.
 */
final class DefeatEffect extends Behaviour
{
    #[Tooltip("The prefab placed where the enemy was destroyed. Give it a one-shot Particle System that destroys itself when it ends.")]
    public ?GameObject $effect = null;

    public function start(): void
    {
        $this->gameObject->getComponent(Enemy::class)?->onDefeated->add($this->leaveEffect(...));
    }

    private function leaveEffect(Vector3 $position): void
    {
        if ($this->effect !== null) {
            GameObject::instantiate($this->effect, $position);
        }
    }
}
