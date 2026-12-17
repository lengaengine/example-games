<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * How far a play got: the stage it ended on, or the whole game cleared.
 */
final readonly class StageReached
{
    public function __construct(
        /** The stage the play ended on, counting from 1. */
        public int $stage,
        /** True when the play cleared the final stage. */
        public bool $allClear,
    ) {
    }

    /** What the high score table shows: "ALL" for a clear, otherwise "ST" and the stage. */
    public function label(): string
    {
        return $this->allClear ? 'ALL' : 'ST ' . $this->stage;
    }
}
