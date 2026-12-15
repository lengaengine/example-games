<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Hazards;

/**
 * Where a lightning lane is in its cycle.
 */
enum LightningLanePhase
{
    /** Not on screen yet; the cycle has not started. */
    case Waiting;
    /** Nothing shows and nothing hurts. */
    case Quiet;
    /** The warning blinks; the lane does no harm yet. */
    case Warning;
    /** The bolt strikes; touching the lane costs a life. */
    case Strike;
    /** A lane that strikes once has struck. */
    case Spent;
}
