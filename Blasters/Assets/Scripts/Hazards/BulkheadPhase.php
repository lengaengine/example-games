<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Hazards;

/** Where a {@see Bulkhead} is in its closing. */
enum BulkheadPhase
{
    /** Off to the right of where it starts its countdown. */
    case Waiting;
    /** Standing open, counting down to its warning. */
    case Open;
    /** Blinking before it moves. */
    case Warning;
    /** Sliding shut. */
    case Closing;
    /** Shut for good. */
    case Closed;
}
