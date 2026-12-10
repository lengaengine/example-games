<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Lenga\Engine\Core\Vector3;

/**
 * Sent with {@see EnemyDestroyed::EVENT} when the player destroys an enemy.
 */
final readonly class EnemyDestroyed
{
    public const string EVENT = 'blasters.enemy.destroyed';

    /**
     * @param int $scoreValue Points before the chain multiplier.
     * @param Vector3 $position Where the enemy was destroyed.
     */
    public function __construct(
        public int $scoreValue,
        public Vector3 $position,
    ) {
    }
}
