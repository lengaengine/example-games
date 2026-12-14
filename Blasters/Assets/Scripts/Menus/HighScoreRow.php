<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Menus;

use Blasters\Game\Scripts\Arcade\HighScore;
use Lenga\Engine\UI\Text;
use Lenga\Engine\UI\UIElement;

/**
 * One place in a high score table: the texts named Rank, Name, Score, Stage
 * and Credits under a row element, and its optional Highlight.
 */
final readonly class HighScoreRow
{
    private function __construct(
        private ?Text $rank,
        private ?Text $name,
        private ?Text $score,
        private ?Text $stage,
        private ?Text $credits,
        private ?UIElement $highlight,
    ) {
    }

    public static function of(UIElement $row): self
    {
        return new self(
            self::text($row, 'Rank'),
            self::text($row, 'Name'),
            self::text($row, 'Score'),
            self::text($row, 'Stage'),
            self::text($row, 'Credits'),
            $row->findDescendantByName('Highlight'),
        );
    }

    /** Shows one place, counted from 1, with dashes when it is empty. */
    public function show(int $place, ?HighScore $entry): void
    {
        self::write($this->rank, self::ordinal($place));
        self::write($this->name, $entry?->initials ?? '---');
        self::write($this->score, $entry === null ? '-' : number_format($entry->score));
        self::write($this->stage, $entry?->stageReached->label() ?? '-');
        self::write($this->credits, $entry === null ? '-' : (string) $entry->credits);
    }

    public function highlight(bool $shown): void
    {
        if ($this->highlight !== null && $this->highlight->visible !== $shown) {
            $this->highlight->visible = $shown;
        }
    }

    /** Sets a label's text, skipping the change when it already reads the same. */
    public static function write(?Text $label, string $text): void
    {
        if ($label !== null && $label->text !== $text) {
            $label->text = $text;
        }
    }

    private static function text(UIElement $row, string $name): ?Text
    {
        $element = $row->findDescendantByName($name);

        return $element instanceof Text ? $element : null;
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
