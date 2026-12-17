<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Menus;

use Blasters\Game\Scripts\Arcade\HighScore;
use Blasters\Game\Scripts\Arcade\HighScoreTable;
use Blasters\Game\Scripts\Settings\Difficulty;
use Lenga\Engine\UI\Text;
use Lenga\Engine\UI\UIElement;

/**
 * Writes a high score table into its rows, one row per place.
 *
 * The table element holds a heading row first, then one row per place, best
 * first. Each place row holds texts named Rank, Name, Score, Stage and
 * Credits, and may hold an element named Highlight that shows on a new
 * score's row. Empty places show dashes.
 *
 * The high score screen and the title screen's idle display both use it, so
 * the table reads the same everywhere.
 */
final class HighScoreRows
{
    /** @var list<HighScoreRow> */
    private readonly array $rows;

    public function __construct(
        private readonly ?Text $heading,
        ?UIElement $table,
    ) {
        $placeRows = $table === null ? [] : array_slice($table->getChildren(), 1, HighScoreTable::SIZE);
        $this->rows = array_map(HighScoreRow::of(...), $placeRows);
    }

    /**
     * Shows the table for one difficulty.
     *
     * @param list<HighScore> $scores best first; places past the table size are left out
     */
    public function show(Difficulty $difficulty, array $scores): void
    {
        if ($this->heading !== null) {
            HighScoreRow::write($this->heading, 'HIGH SCORES - ' . $difficulty->label());
        }

        foreach ($this->rows as $place => $row) {
            $row->show($place + 1, $scores[$place] ?? null);
        }
    }

    /** Shows the highlight on one place's row, counted from 0, and hides it on the rest. Null hides it everywhere. */
    public function highlight(?int $place): void
    {
        foreach ($this->rows as $index => $row) {
            $row->highlight($index === $place);
        }
    }
}
