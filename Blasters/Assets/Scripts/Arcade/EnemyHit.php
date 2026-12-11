<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Sent with {@see EnemyHit::EVENT} when the player's fire damages an enemy
 * without destroying it.
 */
final readonly class EnemyHit
{
    public const string EVENT = 'blasters.enemy.hit';
}
