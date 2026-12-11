<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Settings;

/**
 * Sent with {@see VolumeChanged::EVENT} when the player moves a volume
 * slider, so the sound already playing follows it at once.
 */
final readonly class VolumeChanged
{
    public const string EVENT = 'blasters.settings.volume-changed';
}
