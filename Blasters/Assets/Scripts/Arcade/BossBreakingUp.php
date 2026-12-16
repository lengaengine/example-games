<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Sent with {@see BossBreakingUp::EVENT} when a stage's boss runs out of
 * health and starts to break up. Every other enemy still in play is
 * destroyed with it, so nothing is left to hit the ship once the boss is
 * beaten. {@see BossDefeated} follows when the break-up has finished.
 */
final readonly class BossBreakingUp
{
    public const string EVENT = 'blasters.boss.breaking-up';
}
