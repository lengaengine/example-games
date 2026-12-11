<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Settings;

use Lenga\Engine\Core\Preferences;

/**
 * The player's options: music and sound effect volume and the difficulty.
 *
 * Values are read from and written to {@see Preferences}, so they carry over
 * between scenes and sessions. Call {@see GameSettings::save()} once the
 * player has finished changing them.
 */
final class GameSettings
{
    private const string MUSIC_VOLUME_KEY = 'blasters.musicVolume';
    private const string SFX_VOLUME_KEY = 'blasters.sfxVolume';
    private const string DIFFICULTY_KEY = 'blasters.difficulty';

    /** Music volume from 0 (silent) to 1 (full). */
    public static function getMusicVolume(): float
    {
        return self::clampVolume(Preferences::getFloat(self::MUSIC_VOLUME_KEY, 0.8));
    }

    public static function setMusicVolume(float $volume): void
    {
        Preferences::setFloat(self::MUSIC_VOLUME_KEY, self::clampVolume($volume));
    }

    /** Sound effect volume from 0 (silent) to 1 (full). */
    public static function getSfxVolume(): float
    {
        return self::clampVolume(Preferences::getFloat(self::SFX_VOLUME_KEY, 0.8));
    }

    public static function setSfxVolume(float $volume): void
    {
        Preferences::setFloat(self::SFX_VOLUME_KEY, self::clampVolume($volume));
    }

    public static function getDifficulty(): Difficulty
    {
        return Difficulty::tryFrom(Preferences::getString(self::DIFFICULTY_KEY, Difficulty::Normal->value))
            ?? Difficulty::Normal;
    }

    public static function setDifficulty(Difficulty $difficulty): void
    {
        Preferences::setString(self::DIFFICULTY_KEY, $difficulty->value);
    }

    /** Keeps the current options after the game closes. */
    public static function save(): void
    {
        Preferences::save();
    }

    private static function clampVolume(float $volume): float
    {
        return is_finite($volume) ? max(0.0, min(1.0, $volume)) : 1.0;
    }
}
