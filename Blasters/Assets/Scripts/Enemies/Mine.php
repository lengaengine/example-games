<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector3;

/**
 * A drifting mine, or a dropped container, that bursts into a ring of bullets.
 *
 * It bursts when the player destroys it, or by itself once it drifts left of
 * Fuse X or falls below Fuse Y, after a warning pulse. When the burst happens
 * close to the ship, the ring leaves a gap facing it, so a mine shot at
 * point-blank range is never a certain hit.
 *
 * Needs an {@see Enemy} on the same object.
 */
final class Mine extends Behaviour
{
    #[Header("Ring")]
    #[Tooltip("The bullet prefab the ring is made of.")]
    public ?GameObject $bullet = null;
    #[Tooltip("Bullets in the ring on Normal. The chosen difficulty adds or removes some.")]
    #[Range(3, 48)]
    public int $ringSize = 12;
    #[Tooltip("The ring leaves a gap facing the ship when the ship is closer than this, in world units.")]
    public float $gapDistance = 3.0;
    #[Tooltip("Width of that gap, in degrees.")]
    #[Range(0, 180)]
    public float $gapDegrees = 60.0;

    #[Header("Fuse")]
    #[Tooltip("Bursts by itself once it drifts left of this world X. Set it below the despawn X to turn the fuse off.")]
    public float $fuseX = -2.0;
    #[Tooltip("Bursts by itself once it falls below this world Y, where positive Y is down. Set it below the screen to turn this fuse off.")]
    public float $fuseY = 100.0;
    #[Tooltip("Seconds of warning pulse before it bursts by itself.")]
    public float $warningTime = 0.8;
    #[Tooltip("Pulses per second during the warning.")]
    public float $pulseRate = 6.0;
    #[Tooltip("How much larger it grows at the peak of each pulse, as a share of its size.")]
    public float $pulseGrowth = 0.25;

    public string $playerTag = 'Player';

    private ?Enemy $enemy = null;
    private ?GameObject $player = null;
    private ?Vector3 $restingScale = null;
    private float $warningLeft = -1.0;
    private bool $burst = false;

    public function start(): void
    {
        $this->enemy = $this->gameObject->getComponent(Enemy::class);
        $this->enemy?->onDefeated->add($this->burstAt(...));
        $this->player = GameObject::findWithTag($this->playerTag);
        $this->restingScale = $this->transform->localScale;
    }

    public function update(): void
    {
        if ($this->burst || ($this->enemy?->isDefeated ?? false)) {
            return;
        }

        if ($this->warningLeft < 0.0) {
            $position = $this->transform->position;
            if ($position->x < $this->fuseX || $position->y > $this->fuseY) {
                $this->warningLeft = $this->warningTime;
            }

            return;
        }

        $this->warningLeft -= Time::deltaTime();
        $this->pulse($this->warningTime - $this->warningLeft);
        if ($this->warningLeft <= 0.0) {
            $this->burstAt($this->transform->position);
            $this->gameObject->destroy();
        }
    }

    private function pulse(float $elapsed): void
    {
        if ($this->restingScale === null) {
            return;
        }

        $grow = 1.0 + $this->pulseGrowth * (0.5 - 0.5 * cos(2.0 * M_PI * $this->pulseRate * $elapsed));
        $this->transform->localScale = new Vector3(
            $this->restingScale->x * $grow,
            $this->restingScale->y * $grow,
            $this->restingScale->z
        );
    }

    private function burstAt(Vector3 $origin): void
    {
        if ($this->burst || $this->bullet === null) {
            return;
        }

        $this->burst = true;
        $count = EnemyFire::burstSize($this->ringSize);
        $step = 2.0 * M_PI / $count;
        $gapCentre = $this->gapCentreFrom($origin);
        $halfGap = deg2rad($this->gapDegrees) / 2.0;

        for ($index = 0; $index < $count; $index++) {
            $angle = $index * $step;
            if ($gapCentre !== null && abs($this->angleBetween($angle, $gapCentre)) < $halfGap) {
                continue;
            }

            EnemyFire::fan($this->bullet, $origin, 1, $angle, 0.0);
        }
    }

    /** The direction of the ship from the burst, when the ship is close enough to need a gap. */
    private function gapCentreFrom(Vector3 $origin): ?float
    {
        if ($this->player === null || !$this->player->activeInHierarchy) {
            return null;
        }

        $ship = $this->player->transform->position;
        $dx = $ship->x - $origin->x;
        $dy = $ship->y - $origin->y;
        if ($dx * $dx + $dy * $dy > $this->gapDistance * $this->gapDistance) {
            return null;
        }

        return atan2($dy, $dx);
    }

    private function angleBetween(float $a, float $b): float
    {
        return fmod(fmod($a - $b + M_PI, 2.0 * M_PI) + 2.0 * M_PI, 2.0 * M_PI) - M_PI;
    }
}
