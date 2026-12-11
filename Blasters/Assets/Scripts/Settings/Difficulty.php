<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Settings;

/**
 * How hard the enemies push. Chosen in Options and kept between sessions.
 */
enum Difficulty: string
{
    case Easy = 'easy';
    case Normal = 'normal';
    case Hard = 'hard';

    /** The name shown in menus. */
    public function label(): string
    {
        return match ($this) {
            self::Easy => 'EASY',
            self::Normal => 'NORMAL',
            self::Hard => 'HARD',
        };
    }

    /** The setting after this one, wrapping from Hard back to Easy. */
    public function next(): self
    {
        return match ($this) {
            self::Easy => self::Normal,
            self::Normal => self::Hard,
            self::Hard => self::Easy,
        };
    }

    /** Multiplies the time enemies wait between shots: above 1 they fire less often. */
    public function fireIntervalScale(): float
    {
        return match ($this) {
            self::Easy => 1.4,
            self::Normal => 1.0,
            self::Hard => 0.75,
        };
    }
}
