<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Blasters\Game\Scripts\Arcade\EnemyDestroyed;
use Blasters\Game\Scripts\Arcade\GameEventType;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;

/**
 * On the harder difficulties, a destroyed enemy that has Fires Revenge on
 * shoots a last shot at the ship from where it was. The difficulty sets how
 * many bullets.
 *
 * Put it on the level's manager object.
 */
final class RevengeFire extends Behaviour
{
    #[Tooltip("The bullet prefab. Its Projectile should target the Player tag.")]
    public ?GameObject $bullet = null;
    #[Tooltip("Degrees between the outermost bullets when there is more than one.")]
    #[Range(0, 90)]
    public float $spreadDegrees = 24.0;
    public string $playerTag = 'Player';

    private ?GameObject $player = null;

    public function start(): void
    {
        $this->player = GameObject::findWithTag($this->playerTag);
    }

    public function onEnable(): void
    {
        $this->onEvent(GameEventType::EnemyDestroyed->value, function (EnemyDestroyed $kill): void {
            $count = EnemyFire::tier()->revengeBullets;
            if (!$kill->firesRevenge || $count <= 0 || $this->bullet === null || $this->player === null || !$this->player->activeInHierarchy) {
                return;
            }

            $target = $this->player->transform->position;
            $angle = atan2($target->y - $kill->position->y, $target->x - $kill->position->x);
            EnemyFire::fan($this->bullet, $kill->position, $count, $angle, deg2rad($this->spreadDegrees));
        });
    }
}
