<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Hazards;

use Blasters\Game\Scripts\Enemies\Enemy;
use Blasters\Game\Scripts\Enemies\EnemyFire;
use Blasters\Game\Scripts\Motion\Arc;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Color;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Renderer2D;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;

/**
 * A vent that glows as a warning, then throws a burst of objects along arcs,
 * over and over while it is on screen, such as a lava vent throwing rocks or
 * a furnace on a mining barge.
 *
 * Each thrown object needs an {@see Arc}. The burst fans out evenly around
 * the throw direction at one speed, so every burst flies the same way each
 * run. The vent adds its own movement to each throw, so rocks from a vent in
 * scrolling scenery leave with the scenery. The vent's 2D renderer blinks in
 * the Warning Color before each burst.
 *
 * Placed on an enemy, it moves with the enemy and stops for good as soon as
 * that enemy is defeated.
 */
final class Vent extends Behaviour
{
    #[Header("Throw")]
    #[Tooltip("The object it throws. It needs an Arc.")]
    public ?GameObject $thrown = null;
    #[Tooltip("Objects in each burst on Normal. The chosen difficulty adds or removes some.")]
    #[Range(1, 12)]
    public int $burstSize = 3;
    #[Tooltip("Direction of the throw in degrees: 0 is right, -90 is straight up.")]
    public float $throwDegrees = -90.0;
    #[Tooltip("Angle in degrees between the outermost throws of a burst.")]
    #[Range(0, 180)]
    public float $spreadDegrees = 40.0;
    #[Tooltip("World units per second each object leaves at.")]
    public float $throwSpeed = 7.0;

    #[Header("Timing")]
    #[Tooltip("Seconds after it comes on screen before its first warning.")]
    #[Range(0, 10)]
    public float $firstDelay = 0.5;
    #[Tooltip("Seconds the vent glows before each burst.")]
    #[Range(0.25, 3)]
    public float $warningSeconds = 0.8;
    #[Tooltip("Seconds between a burst and the next warning.")]
    #[Range(0.5, 10)]
    public float $quietSeconds = 3.0;
    #[Tooltip("Its cycle starts only once it is left of this world X, so it never throws from off screen.")]
    public float $activeFromX = 8.5;
    #[Tooltip("Removed once it is left of this world X, after it scrolls off screen.")]
    public float $despawnX = -14.0;

    #[Header("Look")]
    #[Tooltip("Tint the vent blinks in while it warns.")]
    public Color $warningColor;
    #[Tooltip("Seconds between the warning tint showing and hiding.")]
    #[Range(0.05, 1)]
    public float $blinkInterval = 0.125;

    private bool $active = false;
    private bool $stopped = false;
    private bool $warning = false;
    private float $timeLeft = 0.0;
    private float $blinkTimeLeft = 0.0;
    private bool $warningShown = false;
    private ?Renderer2D $renderer = null;
    private ?Color $restingColor = null;
    private ?Vector3 $lastPosition = null;
    private ?Vector2 $ownVelocity = null;

    public function start(): void
    {
        foreach ($this->gameObject->getComponents() as $component) {
            if ($component instanceof Renderer2D) {
                $this->renderer = $component;
                $this->restingColor = $component->color;
                break;
            }
        }

        $this->gameObject->getComponentInParent(Enemy::class)?->onDefeated->add($this->stop(...));
    }

    public function update(): void
    {
        $position = $this->transform->position;
        $step = Time::deltaTime();
        if ($this->lastPosition !== null && $step > 0.0) {
            $this->ownVelocity = new Vector2(
                ($position->x - $this->lastPosition->x) / $step,
                ($position->y - $this->lastPosition->y) / $step
            );
        }
        $this->lastPosition = $position;

        if ($position->x < $this->despawnX) {
            $this->gameObject->destroy();

            return;
        }

        if ($this->stopped) {
            return;
        }

        if (!$this->active) {
            if ($position->x > $this->activeFromX) {
                return;
            }

            $this->active = true;
            $this->timeLeft = $this->firstDelay;
        }

        $this->timeLeft -= $step;
        if ($this->warning) {
            $this->blink($step);
        }

        if ($this->timeLeft > 0.0) {
            return;
        }

        if ($this->warning) {
            $this->throwBurst($position);
            $this->warning = false;
            $this->showWarning(false);
            $this->timeLeft = $this->quietSeconds;

            return;
        }

        $this->warning = true;
        $this->blinkTimeLeft = 0.0;
        $this->timeLeft = $this->warningSeconds;
    }

    private function blink(float $step): void
    {
        $this->blinkTimeLeft -= $step;
        if ($this->blinkTimeLeft > 0.0) {
            return;
        }

        $this->blinkTimeLeft = $this->blinkInterval;
        $this->showWarning(!$this->warningShown);
    }

    private function showWarning(bool $shown): void
    {
        $this->warningShown = $shown;
        if ($this->renderer !== null && $this->restingColor !== null) {
            $this->renderer->color = $shown ? $this->warningColor : $this->restingColor;
        }
    }

    private function throwBurst(Vector3 $origin): void
    {
        if ($this->thrown === null) {
            return;
        }

        $count = EnemyFire::burstSize($this->burstSize);
        $centre = deg2rad($this->throwDegrees);
        $spread = deg2rad($this->spreadDegrees);
        $carried = $this->ownVelocity ?? Vector2::zero();

        for ($index = 0; $index < $count; $index++) {
            $angle = $count === 1 ? $centre : $centre + $spread * ($index / ($count - 1) - 0.5);
            $spawned = GameObject::instantiate($this->thrown, $origin);
            $arc = $spawned instanceof GameObject ? $spawned->getComponent(Arc::class) : null;
            if ($arc !== null) {
                $arc->launchVelocity = new Vector2(
                    $carried->x + $this->throwSpeed * cos($angle),
                    $carried->y + $this->throwSpeed * sin($angle)
                );
            }
        }
    }

    private function stop(): void
    {
        $this->stopped = true;
        $this->showWarning(false);
    }
}
