<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Sent with {@see PowerUpCollected::EVENT} when the ship picks up a power
 * capsule.
 */
final readonly class PowerUpCollected
{
    public const string EVENT = 'blasters.power-up.collected';
}
