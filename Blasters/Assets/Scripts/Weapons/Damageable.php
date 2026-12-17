<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Weapons;

/**
 * Something a projectile can hurt: enemies, destructible boss parts and the
 * player ship.
 */
interface Damageable
{
    public function takeDamage(int $amount, DamageKind $kind): void;
}
