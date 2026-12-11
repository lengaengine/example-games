<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Where {@see ContinueCountdown} is between losing the last life and either
 * continuing or returning to the title screen.
 */
enum ContinuePhase
{
    /** The player has lives; nothing is shown. */
    case Playing;
    /** The last life has just gone; the countdown appears shortly. */
    case Waiting;
    /** Counting down; Fire continues. */
    case Counting;
    /** GAME OVER is showing before the title screen. */
    case GameOver;
}
