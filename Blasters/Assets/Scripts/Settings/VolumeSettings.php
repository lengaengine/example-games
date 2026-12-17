<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Settings;

use Blasters\Game\Scripts\Arcade\GameEventType;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Audio\AudioMixer;
use Lenga\Engine\Core\Behaviour;

/**
 * Sets the mixer's music and sound effect channels to the player's chosen
 * volumes, when the scene starts and whenever a volume slider moves.
 *
 * Add one to every scene that plays sound.
 */
final class VolumeSettings extends Behaviour
{
    #[Tooltip("The mixer that music and sound effects are routed through.")]
    public ?AudioMixer $mixer = null;
    #[Tooltip("Channel Id of the music channel, as the channel's Inspector shows it in the Audio Mixer view.")]
    public string $musicChannel = 'channel-1';
    #[Tooltip("Channel Id of the sound effect channel, as the channel's Inspector shows it in the Audio Mixer view.")]
    public string $sfxChannel = 'channel-2';

    public function start(): void
    {
        $this->apply();
    }

    public function onEnable(): void
    {
        $this->onEvent(GameEventType::VolumeChanged->value, fn () => $this->apply());
    }

    private function apply(): void
    {
        $this->mixer?->setChannelGain($this->musicChannel, GameSettings::getMusicVolume());
        $this->mixer?->setChannelGain($this->sfxChannel, GameSettings::getSfxVolume());
    }
}
