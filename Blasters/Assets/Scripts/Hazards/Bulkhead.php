<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Hazards;

use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Color;
use Lenga\Engine\Core\MathUtil;
use Lenga\Engine\Core\Renderer2D;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;

/**
 * A bulkhead that slides partway across a corridor after a warning, once the
 * scenery carries it on screen, and then stays shut.
 *
 * Put it on a terrain piece: a 2D renderer, a BoxCollider2D, a Kinematic
 * Rigidbody2D and the Terrain tag, placed where it stands open, under the
 * scenery that scrolls. Travel sets how far it slides to close. Leave the
 * ship a gap it fits through once the bulkhead is shut, because scenery
 * never crushes the ship.
 *
 * Its renderer blinks in the Warning Color before it moves.
 */
final class Bulkhead extends Behaviour
{
    #[Header("Look")]
    #[Tooltip("Tint it blinks in during the warning.")]
    public Color $warningColor;
    #[Tooltip("Seconds between the warning tint showing and hiding.")]
    #[Range(0.05, 1)]
    public float $blinkInterval = 0.125;

    #[Header("Closing")]
    #[Tooltip("How far it slides to close, in its parent's local units. Positive Y moves it down.")]
    public ?Vector2 $travel = null;
    #[Tooltip("Its countdown starts once it is left of this world X, so it never moves off screen.")]
    public float $activeFromX = 9.0;
    #[Tooltip("Seconds after its countdown starts before the warning.")]
    #[Range(0, 10)]
    public float $firstDelay = 0.0;
    #[Tooltip("Seconds the warning blinks before it moves.")]
    #[Range(0.25, 3)]
    public float $warningSeconds = 1.0;
    #[Tooltip("Seconds it takes to slide shut.")]
    #[Range(0.1, 5)]
    public float $closeSeconds = 0.6;

    private BulkheadPhase $phase = BulkheadPhase::Waiting;
    private float $phaseTimeLeft = 0.0;
    private float $blinkTimeLeft = 0.0;
    private bool $warningShown = false;
    private ?Renderer2D $renderer = null;
    private ?Color $restColor = null;
    private ?Vector3 $openPosition = null;

    public function start(): void
    {
        foreach ($this->gameObject->getComponents() as $component) {
            if ($component instanceof Renderer2D) {
                $this->renderer = $component;
                $this->restColor = $component->color;
                break;
            }
        }

        $this->openPosition = $this->transform->localPosition;
    }

    public function update(): void
    {
        if ($this->phase === BulkheadPhase::Closed) {
            return;
        }

        if ($this->phase === BulkheadPhase::Waiting) {
            if ($this->transform->position->x > $this->activeFromX) {
                return;
            }

            $this->enter(BulkheadPhase::Open, $this->firstDelay);
        }

        $step = Time::deltaTime();
        $this->phaseTimeLeft -= $step;

        if ($this->phase === BulkheadPhase::Warning) {
            $this->blinkTimeLeft -= $step;
            if ($this->blinkTimeLeft <= 0.0) {
                $this->blinkTimeLeft = $this->blinkInterval;
                $this->warningShown = !$this->warningShown;
                $this->tint($this->warningShown ? $this->warningColor : $this->restColor);
            }
        } elseif ($this->phase === BulkheadPhase::Closing) {
            $this->slideTo(1.0 - max(0.0, $this->phaseTimeLeft) / $this->closeSeconds);
        }

        if ($this->phaseTimeLeft <= 0.0) {
            $this->advance();
        }
    }

    private function advance(): void
    {
        match ($this->phase) {
            BulkheadPhase::Open => $this->enter(BulkheadPhase::Warning, $this->warningSeconds),
            BulkheadPhase::Warning => $this->enter(BulkheadPhase::Closing, $this->closeSeconds),
            BulkheadPhase::Closing => $this->enter(BulkheadPhase::Closed, 0.0),
            BulkheadPhase::Waiting, BulkheadPhase::Closed => null,
        };
    }

    private function enter(BulkheadPhase $phase, float $seconds): void
    {
        $this->phase = $phase;
        $this->phaseTimeLeft = $seconds;
        $this->blinkTimeLeft = 0.0;
        $this->warningShown = false;

        if ($phase !== BulkheadPhase::Warning) {
            $this->tint($this->restColor);
        }

        if ($phase === BulkheadPhase::Closed) {
            $this->slideTo(1.0);
        }
    }

    /** Places it a share of the way from open (0) to shut (1), easing in and out. */
    private function slideTo(float $progress): void
    {
        if ($this->openPosition === null || $this->travel === null) {
            return;
        }

        $t = MathUtil::clamp01($progress);
        $eased = $t * $t * (3.0 - (2.0 * $t));
        $this->transform->localPosition = new Vector3(
            $this->openPosition->x + ($this->travel->x * $eased),
            $this->openPosition->y + ($this->travel->y * $eased),
            $this->openPosition->z
        );
    }

    private function tint(?Color $color): void
    {
        if ($this->renderer !== null && $color !== null) {
            $this->renderer->color = $color;
        }
    }
}
