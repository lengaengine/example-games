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
    case Impossible = 'impossible';

    /** The name shown in menus. */
    public function label(): string
    {
        return match ($this) {
            self::Easy => 'EASY',
            self::Normal => 'NORMAL',
            self::Hard => 'HARD',
            self::Impossible => 'IMPOSSIBLE',
        };
    }

    /** The setting after this one, wrapping from Impossible back to Easy. */
    public function next(): self
    {
        return match ($this) {
            self::Easy => self::Normal,
            self::Normal => self::Hard,
            self::Hard => self::Impossible,
            self::Impossible => self::Easy,
        };
    }

    /** What this difficulty changes, one row per difficulty. */
    public function tier(): DifficultyTier
    {
        return match ($this) {
            //                                fire  speed extra aimed revenge lives score
            self::Easy => new DifficultyTier(1.4, 0.85, -1, 0.0, 0, 1, 0.75),
            self::Normal => new DifficultyTier(1.0, 1.0, 0, 0.0, 0, 0, 1.0),
            self::Hard => new DifficultyTier(0.75, 1.15, 1, 0.25, 1, 0, 1.5),
            self::Impossible => new DifficultyTier(0.55, 1.3, 3, 0.5, 3, 0, 2.0),
        };
    }
}
