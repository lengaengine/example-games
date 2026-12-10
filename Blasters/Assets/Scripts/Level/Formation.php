<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Level;

use Lenga\Engine\Core\Vector2;

/**
 * How the members of a wave are arranged as they enter from the right.
 */
enum Formation: string
{
    /** One after another at the same height, one every spacing seconds. */
    case Line = 'line';
    /** A chevron pointing left, leader in front, all entering together. */
    case V = 'v';
    /** A vertical stack, all entering together. */
    case Column = 'column';

    /** Whether members enter one at a time rather than all at once. */
    public function isStaggered(): bool
    {
        return $this === self::Line;
    }

    /**
     * The offset of one member from the wave's entry point, in world units.
     *
     * @param int $index The member's place in the wave, from 0.
     * @param int $count How many members the wave has.
     * @param float $gap World units between neighbouring members.
     */
    public function offset(int $index, int $count, float $gap): Vector2
    {
        return match ($this) {
            self::Line => new Vector2(0.0, 0.0),
            self::Column => new Vector2(0.0, ($index - ($count - 1) / 2.0) * $gap),
            self::V => self::chevron($index, $gap),
        };
    }

    /** Leader at 0; then alternating above and below, each pair one gap further back. */
    private static function chevron(int $index, float $gap): Vector2
    {
        if ($index === 0) {
            return new Vector2(0.0, 0.0);
        }

        $rank = intdiv($index + 1, 2);
        $side = $index % 2 === 1 ? 1.0 : -1.0;

        return new Vector2($rank * $gap, $side * $rank * $gap);
    }
}
