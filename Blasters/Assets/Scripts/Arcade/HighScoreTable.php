<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Settings\Difficulty;
use Lenga\Engine\Core\Preferences;

/**
 * The ten best scores for each difficulty, kept with {@see Preferences} so they
 * last between sessions.
 */
final class HighScoreTable
{
    public const int SIZE = 10;

    private const string KEY_PREFIX = 'blasters.highScores.';

    /**
     * The table for one difficulty, best first.
     *
     * @return list<HighScore>
     */
    public static function load(Difficulty $difficulty): array
    {
        $rows = json_decode(Preferences::getString(self::key($difficulty), '[]'), true);
        if (!is_array($rows)) {
            return [];
        }

        $scores = [];
        foreach ($rows as $row) {
            if (is_array($row) && is_string($row[0] ?? null) && is_int($row[1] ?? null) && is_int($row[2] ?? null)) {
                $scores[] = new HighScore($row[0], $row[1], $row[2]);
            }
        }

        usort($scores, static fn (HighScore $a, HighScore $b): int => $b->score <=> $a->score);

        return array_slice($scores, 0, self::SIZE);
    }

    /**
     * Where a score would go in the table, counting from 0, or null when it
     * does not make the table. A score that ties an existing one goes below it.
     */
    public static function placeFor(Difficulty $difficulty, int $score): ?int
    {
        if ($score <= 0) {
            return null;
        }

        $place = count(array_filter(
            self::load($difficulty),
            static fn (HighScore $entry): bool => $entry->score >= $score,
        ));

        return $place < self::SIZE ? $place : null;
    }

    /**
     * Adds a score to the table and saves it.
     *
     * @return int|null Where the score went, counting from 0, or null when it did not make the table.
     */
    public static function add(Difficulty $difficulty, HighScore $entry): ?int
    {
        $place = self::placeFor($difficulty, $entry->score);
        if ($place === null) {
            return null;
        }

        $scores = self::load($difficulty);
        array_splice($scores, $place, 0, [$entry]);
        $rows = array_map(
            static fn (HighScore $score): array => [$score->initials, $score->score, $score->credits],
            array_slice($scores, 0, self::SIZE),
        );

        Preferences::setString(self::key($difficulty), (string) json_encode($rows));
        Preferences::save();

        return $place;
    }

    private static function key(Difficulty $difficulty): string
    {
        return self::KEY_PREFIX . $difficulty->value;
    }
}
