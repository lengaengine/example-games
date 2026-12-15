<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Motion;

/** Where a {@see Swing} is in its cycle. */
enum SwingPhase
{
    /** Waiting for its Station to arrive. */
    case Waiting;
    /** At rest, counting down to the next warning. */
    case Quiet;
    /** Blinking before it swings. */
    case Warning;
    /** Swinging from the rest angle to the swing angle. */
    case Out;
    /** Held at the swing angle. */
    case Hold;
    /** Swinging back to the rest angle. */
    case Back;
}
