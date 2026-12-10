<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Sent with {@see EnemyFireCleared::EVENT} when every enemy bullet on screen
 * should vanish: when the player loses a life, and later at boss phase
 * changes. Projectiles marked clearable remove themselves.
 */
final class EnemyFireCleared
{
    public const string EVENT = 'blasters.enemy-fire.cleared';
}
