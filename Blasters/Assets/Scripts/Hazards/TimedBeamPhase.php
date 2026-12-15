<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Hazards;

/**
 * Where a {@see TimedBeam} is in its cycle.
 */
enum TimedBeamPhase
{
    /** Not on screen yet; the cycle has not started. */
    case Waiting;
    /** Nothing shows and nothing hurts. */
    case Quiet;
    /** The warning blinks; the beam does no harm yet. */
    case Warning;
    /** The beam fires; touching it costs a life. */
    case Strike;
    /** A beam that fires once has fired. */
    case Spent;
}
