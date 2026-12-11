<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Settings;

use Lenga\Engine\Core\EventBus;
use Lenga\Engine\UI\Slider;

/**
 * Connects a Music slider and an SFX slider to the saved volumes.
 *
 * Every menu that shows the volume sliders uses this, so they all start at
 * the saved values and change the sound already playing as they move.
 */
final class VolumeSliders
{
    public static function bind(?Slider $music, ?Slider $sfx): void
    {
        if ($music !== null) {
            $music->value = GameSettings::getMusicVolume();
            $music->valueChanged->add(static function (float $volume): void {
                GameSettings::setMusicVolume($volume);
                EventBus::emit(VolumeChanged::EVENT, new VolumeChanged());
            });
        }

        if ($sfx !== null) {
            $sfx->value = GameSettings::getSfxVolume();
            $sfx->valueChanged->add(static function (float $volume): void {
                GameSettings::setSfxVolume($volume);
                EventBus::emit(VolumeChanged::EVENT, new VolumeChanged());
            });
        }
    }
}
