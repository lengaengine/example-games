<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Sent with {@see BossApproaching::EVENT} when an announced boss enters the
 * stage, before it reaches its station and starts to fight.
 */
final readonly class BossApproaching
{
    public const string EVENT = 'blasters.boss.approaching';
}
