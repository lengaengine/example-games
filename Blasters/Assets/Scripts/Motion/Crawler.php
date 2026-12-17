<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Motion;

use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector3;

/**
 * Patrols back and forth along its parent, such as a crawler on a hull.
 *
 * It moves along its local X between two ends, waits at each end, then
 * turns back. Its local Y and Z stay where they were placed, so it keeps to
 * the surface it was put on while the parent moves.
 */
final class Crawler extends Behaviour
{
    #[Tooltip("Local X of the left end of the patrol.")]
    public float $leftX = -2.0;
    #[Tooltip("Local X of the right end of the patrol.")]
    public float $rightX = 2.0;
    #[Tooltip("World units per second along the patrol.")]
    public float $speed = 1.5;
    #[Tooltip("Seconds it waits at each end before turning back.")]
    public float $pauseAtEnds = 0.6;
    #[Tooltip("Starts by moving left; otherwise it starts moving right.")]
    public bool $startsLeftward = true;

    private float $direction = -1.0;
    private float $waitLeft = 0.0;

    public function start(): void
    {
        $this->direction = $this->startsLeftward ? -1.0 : 1.0;
    }

    public function update(): void
    {
        if ($this->waitLeft > 0.0) {
            $this->waitLeft -= Time::deltaTime();

            return;
        }

        $local = $this->transform->localPosition;
        $x = $local->x + $this->direction * $this->speed * Time::deltaTime();
        $low = min($this->leftX, $this->rightX);
        $high = max($this->leftX, $this->rightX);
        if ($x <= $low || $x >= $high) {
            $x = max($low, min($high, $x));
            $this->direction = -$this->direction;
            $this->waitLeft = $this->pauseAtEnds;
        }

        $this->transform->localPosition = new Vector3($x, $local->y, $local->z);
    }
}
