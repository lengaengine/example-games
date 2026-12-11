<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Weapons\DamageKind;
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
     * @param DamageKind $kind What dealt the final hit.
     * @param bool $firesRevenge Whether it fires a last shot on the harder difficulties.
     */
    public function __construct(
        public int $scoreValue,
        public Vector3 $position,
        public DamageKind $kind,
        public bool $firesRevenge = false,
    ) {
    }
}
