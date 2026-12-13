<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Menus;

use Blasters\Game\Scripts\Arcade\HighScore;
use Blasters\Game\Scripts\Arcade\HighScoreTable;
use Blasters\Game\Scripts\Settings\Difficulty;
use Lenga\Engine\UI\Text;

/**
 * Writes a high score table into five Text columns: rank, name,
 * score, stage reached and credits. Each column is a heading line and then one line per
 * place, with dashes for empty places.
 *
 * The high score screen and the title screen's idle display both use it, so
 * the table reads the same everywhere.
 */
final class HighScoreColumns
{
    public function __construct(
        private readonly ?Text $heading,
        private readonly ?Text $rank,
        private readonly ?Text $name,
        private readonly ?Text $score,
        private readonly ?Text $stage,
        private readonly ?Text $credits,
    ) {
    }

    /**
     * Shows the table for one difficulty.
     *
     * @param list<HighScore> $scores best first; places past the table size are left out
     */
    public function show(Difficulty $difficulty, array $scores): void
    {
        self::write($this->heading, 'HIGH SCORES - ' . $difficulty->label());

        $ranks = ['RANK'];
        $names = ['NAME'];
        $points = ['SCORE'];
        $stages = ['STAGE'];
        $credits = ['CREDITS'];
        for ($place = 0; $place < HighScoreTable::SIZE; $place++) {
            $entry = $scores[$place] ?? null;
            $ranks[] = self::ordinal($place + 1);
            $names[] = $entry?->initials ?? '---';
            $points[] = $entry === null ? '-' : number_format($entry->score);
            $stages[] = $entry?->stageReached->label() ?? '-';
            $credits[] = $entry === null ? '-' : (string) $entry->credits;
        }

        self::write($this->rank, implode("\n", $ranks));
        self::write($this->name, implode("\n", $names));
        self::write($this->score, implode("\n", $points));
        self::write($this->stage, implode("\n", $stages));
        self::write($this->credits, implode("\n", $credits));
    }

    private static function write(?Text $label, string $text): void
    {
        if ($label !== null && $label->text !== $text) {
            $label->text = $text;
        }
    }

    private static function ordinal(int $place): string
    {
        return $place . match (true) {
            $place % 100 >= 11 && $place % 100 <= 13 => 'TH',
            $place % 10 === 1 => 'ST',
            $place % 10 === 2 => 'ND',
            $place % 10 === 3 => 'RD',
            default => 'TH',
        };
    }
}
