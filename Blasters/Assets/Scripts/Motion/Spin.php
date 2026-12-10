<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Motion;

use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Random;
use Lenga\Engine\Core\Time;

/**
 * Turns the object at a steady rate picked between a slowest and fastest
 * speed, in a random direction, for tumbling rocks and debris.
 */
final class Spin extends Behaviour
{
    #[Tooltip("Slowest turn, in degrees per second.")]
    public float $minDegreesPerSecond = 20.0;
    #[Tooltip("Fastest turn, in degrees per second.")]
    public float $maxDegreesPerSecond = 90.0;

    private float $degreesPerSecond = 0.0;

    public function start(): void
    {
        $speed = Random::rangeFloat($this->minDegreesPerSecond, $this->maxDegreesPerSecond);
        $this->degreesPerSecond = Random::rangeInt(0, 1) === 0 ? -$speed : $speed;
    }

    public function update(): void
    {
        $this->transform->rotate2D($this->degreesPerSecond * Time::deltaTime());
    }
}
