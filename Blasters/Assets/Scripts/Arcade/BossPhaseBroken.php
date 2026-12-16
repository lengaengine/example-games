<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Sent with {@see BossPhaseBroken::EVENT} when a boss that breaks between
 * phases starts a new phase, so the screen can flash and shake.
 */
final readonly class BossPhaseBroken
{
    public const string EVENT = 'blasters.boss.phase-broken';
}
