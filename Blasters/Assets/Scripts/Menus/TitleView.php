<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Menus;

/**
 * The screens of the title menu. Each one is a panel on the menu canvas, and
 * only one shows at a time.
 */
enum TitleView
{
    /** The wordmark and Press Start. */
    case Start;
    /** The high score table, shown when the title is left alone. */
    case Attract;
    /** Play, Options and Quit. */
    case Main;
    /** Arcade, the locked modes and Back. */
    case Mode;
    /** The volume sliders, Difficulty, Credits and Back. */
    case Options;
    /** The credit pages and licence notices, played from Options. */
    case Credits;

    /** Whether the screen is one of the menus, with the Focus Cursor and the smaller Wordmark. */
    public function hasMenuControls(): bool
    {
        return match ($this) {
            self::Main, self::Mode, self::Options, self::Credits => true,
            self::Start, self::Attract => false,
        };
    }
}
