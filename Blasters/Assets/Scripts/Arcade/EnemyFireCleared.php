<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Sent with {@see EnemyFireCleared::EVENT} when every enemy bullet on screen
 * should vanish: when the player loses a life, at boss phase changes and when
 * a boss is destroyed. Projectiles marked clearable remove themselves.
 */
final readonly class EnemyFireCleared
{
    public const string EVENT = 'blasters.enemy-fire.cleared';

    /**
     * @param bool $leavesScore Cleared bullets leave score items behind, as
     *     when the player breaks a boss phase. Off when the player is hit.
     */
    public function __construct(
        public bool $leavesScore = false,
    ) {
    }
}
