<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Motion;

use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Color;
use Lenga\Engine\Core\MathUtil;
use Lenga\Engine\Core\Renderer2D;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector3;

/**
 * Swings the object out from a rest angle and back, over and over, with a
 * warning before each swing, such as a crane arm sweeping its hook across
 * the screen.
 *
 * It turns about its own origin, so place the arm's art and collider in
 * children or offset from it. Its renderers, and those of its children, blink
 * in the Warning Color before each swing.
 *
 * The cycle starts when the {@see Station} on it or on a parent arrives, or at
 * once when there is none. On an enemy part it stops with the part.
 */
final class Swing extends Behaviour
{
    #[Header("Angles")]
    #[Tooltip("Local rotation in degrees while at rest.")]
    public float $restDegrees = 0.0;
    #[Tooltip("Local rotation in degrees at the end of the swing.")]
    public float $swingDegrees = 90.0;

    #[Header("Timing")]
    #[Tooltip("Seconds after the cycle starts before the first warning.")]
    #[Range(0, 10)]
    public float $firstDelay = 2.0;
    #[Tooltip("Seconds the warning blinks before the swing.")]
    #[Range(0.25, 3)]
    public float $warningSeconds = 1.0;
    #[Tooltip("Seconds to swing out.")]
    #[Range(0.1, 5)]
    public float $swingSeconds = 0.8;
    #[Tooltip("Seconds it stays at the swing angle.")]
    #[Range(0, 5)]
    public float $holdSeconds = 0.3;
    #[Tooltip("Seconds to swing back to rest.")]
    #[Range(0.1, 5)]
    public float $returnSeconds = 1.2;
    #[Tooltip("Seconds at rest between swings.")]
    #[Range(0.5, 10)]
    public float $quietSeconds = 3.0;

    #[Header("Look")]
    #[Tooltip("Tint its renderers blink in during the warning.")]
    public Color $warningColor;
    #[Tooltip("Seconds between the warning tint showing and hiding.")]
    #[Range(0.05, 1)]
    public float $blinkInterval = 0.125;

    private SwingPhase $phase = SwingPhase::Waiting;
    private float $phaseTimeLeft = 0.0;
    private float $blinkTimeLeft = 0.0;
    private bool $warningShown = false;
    /** @var list<array{Renderer2D, Color}> */
    private array $renderers = [];

    public function start(): void
    {
        foreach ($this->gameObject->getComponentsInChildren(Renderer2D::class) as $renderer) {
            $this->renderers[] = [$renderer, $renderer->color];
        }

        $this->turnTo($this->restDegrees);

        $station = $this->gameObject->getComponentInParent(Station::class);
        if ($station !== null) {
            $station->onArrived->add(fn () => $this->enter(SwingPhase::Quiet, $this->firstDelay));
        } else {
            $this->enter(SwingPhase::Quiet, $this->firstDelay);
        }
    }

    public function update(): void
    {
        if ($this->phase === SwingPhase::Waiting) {
            return;
        }

        $step = Time::deltaTime();
        $this->phaseTimeLeft -= $step;

        match ($this->phase) {
            SwingPhase::Warning => $this->blink($step),
            SwingPhase::Out => $this->turnBetween($this->restDegrees, $this->swingDegrees, $this->swingSeconds),
            SwingPhase::Back => $this->turnBetween($this->swingDegrees, $this->restDegrees, $this->returnSeconds),
            default => null,
        };

        if ($this->phaseTimeLeft <= 0.0) {
            $this->advance();
        }
    }

    private function advance(): void
    {
        match ($this->phase) {
            SwingPhase::Quiet => $this->enter(SwingPhase::Warning, $this->warningSeconds),
            SwingPhase::Warning => $this->enter(SwingPhase::Out, $this->swingSeconds),
            SwingPhase::Out => $this->enter(SwingPhase::Hold, $this->holdSeconds),
            SwingPhase::Hold => $this->enter(SwingPhase::Back, $this->returnSeconds),
            SwingPhase::Back => $this->enter(SwingPhase::Quiet, $this->quietSeconds),
            SwingPhase::Waiting => null,
        };
    }

    private function enter(SwingPhase $phase, float $seconds): void
    {
        $this->phase = $phase;
        $this->phaseTimeLeft = $seconds;
        $this->blinkTimeLeft = 0.0;
        $this->warningShown = false;
        $this->showWarning(false);

        if ($phase === SwingPhase::Hold) {
            $this->turnTo($this->swingDegrees);
        } elseif ($phase === SwingPhase::Quiet) {
            $this->turnTo($this->restDegrees);
        }
    }

    private function blink(float $step): void
    {
        $this->blinkTimeLeft -= $step;
        if ($this->blinkTimeLeft <= 0.0) {
            $this->blinkTimeLeft = $this->blinkInterval;
            $this->warningShown = !$this->warningShown;
            $this->showWarning($this->warningShown);
        }
    }

    private function showWarning(bool $shown): void
    {
        foreach ($this->renderers as [$renderer, $restColor]) {
            $renderer->color = $shown ? $this->warningColor : $restColor;
        }
    }

    /** Turns a share of the way through the current move, easing in and out. */
    private function turnBetween(float $from, float $to, float $seconds): void
    {
        $t = MathUtil::clamp01(1.0 - max(0.0, $this->phaseTimeLeft) / $seconds);
        $eased = $t * $t * (3.0 - (2.0 * $t));
        $this->turnTo($from + (($to - $from) * $eased));
    }

    private function turnTo(float $degrees): void
    {
        $angles = $this->transform->localEulerAngles;
        $this->transform->localEulerAngles = new Vector3($angles->x, $angles->y, $degrees);
    }
}
