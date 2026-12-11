<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Sent with {@see ExtraLifeEarned::EVENT} when the score passes an extra
 * life threshold.
 */
final readonly class ExtraLifeEarned
{
    public const string EVENT = 'blasters.extraLife.earned';
}
