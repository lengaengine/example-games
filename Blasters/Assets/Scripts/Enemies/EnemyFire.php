<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Blasters\Game\Scripts\Settings\DifficultyTier;
use Blasters\Game\Scripts\Settings\GameSettings;
use Blasters\Game\Scripts\Weapons\Projectile;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;

/**
 * Fires enemy bullets the way the chosen difficulty asks: how many in each
 * burst and how fast they fly.
 */
final class EnemyFire
{
    /** The current difficulty's row, read when a play starts. */
    public static function tier(): DifficultyTier
    {
        return GameSettings::getDifficulty()->tier();
    }

    /** Bullets in a burst designed with the given number, after the difficulty adds or removes some. */
    public static function burstSize(int $designed): int
    {
        return max(1, $designed + self::tier()->extraBulletsPerVolley);
    }

    /**
     * Fires a fan of bullets at the difficulty's bullet speed.
     *
     * @param int $count Bullets in the fan.
     * @param float $centreRadians Direction of the fan's centre; 0 is right, pi/2 is down.
     * @param float $spreadRadians Angle between the outermost bullets.
     */
    public static function fan(GameObject $bullet, Vector3 $origin, int $count, float $centreRadians, float $spreadRadians): void
    {
        $speedScale = self::tier()->bulletSpeedScale;
        for ($index = 0; $index < $count; $index++) {
            $angle = $count === 1 ? $centreRadians : $centreRadians + $spreadRadians * ($index / ($count - 1) - 0.5);
            $spawned = GameObject::instantiate($bullet, $origin);
            $projectile = $spawned instanceof GameObject ? $spawned->getComponent(Projectile::class) : null;
            if ($projectile !== null) {
                $projectile->speed *= $speedScale;
                $projectile->aim(new Vector2(cos($angle), sin($angle)));
            }
        }
    }
}
