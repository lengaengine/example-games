<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Settings;

use Blasters\Game\Scripts\Arcade\GameEventType;
use Lenga\Engine\Core\EventBus;
use Lenga\Engine\UI\Slider;
use Lenga\Engine\UI\Text;

/**
 * Connects a Music slider and an SFX slider to the saved volumes.
 *
 * Every menu that shows the volume sliders uses this, so they all start at
 * the saved values and change the sound already playing as they move. A menu
 * can also pass a Text for each slider, which shows its volume as a percentage.
 */
final class VolumeSliders
{
    public static function bind(?Slider $music, ?Slider $sfx, ?Text $musicValue = null, ?Text $sfxValue = null): void
    {
        self::showPercent($musicValue, GameSettings::getMusicVolume());
        self::showPercent($sfxValue, GameSettings::getSfxVolume());

        if ($music !== null) {
            $music->value = GameSettings::getMusicVolume();
            $music->valueChanged->add(static function (float $volume) use ($musicValue): void {
                GameSettings::setMusicVolume($volume);
                self::showPercent($musicValue, GameSettings::getMusicVolume());
                EventBus::emit(GameEventType::VolumeChanged->value);
            });
        }

        if ($sfx !== null) {
            $sfx->value = GameSettings::getSfxVolume();
            $sfx->valueChanged->add(static function (float $volume) use ($sfxValue): void {
                GameSettings::setSfxVolume($volume);
                self::showPercent($sfxValue, GameSettings::getSfxVolume());
                EventBus::emit(GameEventType::VolumeChanged->value);
            });
        }
    }

    private static function showPercent(?Text $label, float $volume): void
    {
        if ($label !== null) {
            $label->text = (int) round($volume * 100.0) . '%';
        }
    }
}
