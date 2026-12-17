<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Lenga\Engine\Core\Vector3;

/**
 * How an enemy crosses the screen from right to left.
 */
enum FlightPattern: string
{
    /** A level line at constant speed. */
    case Straight = 'straight';
    /** A wave above and below the line it entered on. */
    case Sine = 'sine';
    /** It does not fly by itself; another component, such as Station, moves it. */
    case None = 'none';

    /**
     * The velocity at `$age` seconds into the flight, or null when the
     * pattern leaves the movement to another component.
     *
     * @param float $speed World units per second towards the left.
     * @param float $amplitude World units above and below the entry line (Sine).
     * @param float $frequency Full waves per second (Sine).
     */
    public function velocityAt(float $age, float $speed, float $amplitude, float $frequency): ?Vector3
    {
        return match ($this) {
            self::Straight => new Vector3(-$speed, 0.0, 0.0),
            self::Sine => new Vector3(
                -$speed,
                $amplitude * 2.0 * M_PI * $frequency * cos(2.0 * M_PI * $frequency * $age),
                0.0
            ),
            self::None => null,
        };
    }
}
