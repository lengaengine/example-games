<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Transform;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;

/**
 * A gun pod that turns its barrel towards the player's ship and fires
 * bullets at a steady interval while it is on screen.
 *
 * Set Facing Degrees to the direction the barrel's art points; Traverse
 * Degrees limits how far it turns from there. Both follow the rotation of
 * whatever the barrel is mounted on, so a gun turned upside down to hang
 * from a ceiling aims downwards.
 *
 * It stops firing for good as soon as the enemy it belongs to is destroyed,
 * such as a boss gun during the boss's break-up.
 */
final class Turret extends Behaviour
{
    #[Header("Gun")]
    #[Tooltip("The bullet prefab. Its Projectile should target the Player tag.")]
    public ?GameObject $bullet = null;
    #[Tooltip("Turns to face the ship. Defaults to this object.")]
    public ?Transform $barrel = null;
    #[Tooltip("Where bullets leave the gun. Defaults to the barrel.")]
    public ?Transform $muzzle = null;
    #[Tooltip("The direction the barrel's art points, in degrees, before the mount turns it. 0 is right, 180 is left.")]
    public float $facingDegrees = 0.0;
    #[Tooltip("How far the barrel turns either side of its facing to follow the ship. 180 turns all the way round.")]
    #[Range(0, 180)]
    public float $traverseDegrees = 180.0;
    #[Tooltip("Degrees between the outermost bullets when the difficulty adds bullets to each shot.")]
    #[Range(0, 90)]
    public float $spreadDegrees = 16.0;

    #[Header("Timing")]
    #[Tooltip("Seconds after it comes on screen before its first shot.")]
    #[Range(0, 5)]
    public float $firstShotDelay = 0.8;
    #[Tooltip("Seconds between shots.")]
    #[Range(0.2, 6)]
    public float $fireInterval = 1.8;
    #[Tooltip("It fires only while left of this world X, so shots never come from off screen.")]
    public float $fireFromX = 8.5;

    public string $playerTag = 'Player';

    private ?GameObject $player = null;
    private float $cooldown = 0.0;
    private bool $armed = false;
    private bool $stopped = false;

    public function start(): void
    {
        $this->player = GameObject::findWithTag($this->playerTag);
        $this->gameObject->getComponentInParent(Enemy::class)?->onDefeated->add(function (): void {
            $this->stopped = true;
        });
    }

    public function update(): void
    {
        if ($this->stopped) {
            return;
        }

        $target = $this->player !== null && $this->player->activeInHierarchy ? $this->player : null;
        $barrel = $this->barrel ?? $this->transform;
        if ($target === null) {
            return;
        }

        $mountDegrees = $barrel->parent?->eulerAngles->z ?? 0.0;
        $facing = $this->facingDegrees + $mountDegrees;
        $toTarget = $this->directionTo($target, $barrel);
        $turn = $this->wrapDegrees(rad2deg(atan2($toTarget->y, $toTarget->x)) - $facing);
        $turn = max(-$this->traverseDegrees, min($this->traverseDegrees, $turn));
        $barrel->eulerAngles = new Vector3(0.0, 0.0, $mountDegrees + $turn);
        $heading = deg2rad($facing + $turn);
        $aim = new Vector2(cos($heading), sin($heading));

        if ($barrel->position->x > $this->fireFromX) {
            return;
        }

        if (!$this->armed) {
            $this->armed = true;
            $this->cooldown = $this->firstShotDelay * EnemyFire::tier()->fireIntervalScale;
        }

        $this->cooldown -= Time::deltaTime();
        if ($this->cooldown <= 0.0) {
            $this->cooldown = $this->fireInterval * EnemyFire::tier()->fireIntervalScale;
            $this->fire($aim);
        }
    }

    private function fire(Vector2 $aim): void
    {
        if ($this->bullet === null) {
            return;
        }

        $origin = ($this->muzzle ?? $this->barrel ?? $this->transform)->position;
        EnemyFire::fan($this->bullet, $origin, EnemyFire::burstSize(1), atan2($aim->y, $aim->x), deg2rad($this->spreadDegrees));
    }

    private function directionTo(GameObject $target, Transform $from): Vector2
    {
        $to = $target->transform->position;
        $at = $from->position;

        return new Vector2($to->x - $at->x, $to->y - $at->y)->normalized;
    }

    private function wrapDegrees(float $degrees): float
    {
        return fmod(fmod($degrees + 180.0, 360.0) + 360.0, 360.0) - 180.0;
    }
}
