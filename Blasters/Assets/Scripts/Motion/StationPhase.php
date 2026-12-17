<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Motion;

/**
 * Where a {@see Station} ship is in its visit to the screen.
 */
enum StationPhase
{
    /** Flying in from the right towards its holding position. */
    case Approach;
    /** Holding its position and bobbing up and down. */
    case Hold;
    /** Flying off to the left after its holding time. */
    case Leave;
}
