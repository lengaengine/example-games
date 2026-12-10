<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Sent with {@see BossDefeated::EVENT} when a boss's destruction has finished
 * playing and the stage can end.
 */
final readonly class BossDefeated
{
    public const string EVENT = 'blasters.boss.defeated';
}
