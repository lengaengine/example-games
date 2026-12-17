<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Level;

use Blasters\Game\Scripts\Arcade\GameEventType;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Audio\AudioSource;
use Lenga\Engine\Core\Behaviour;

/**
 * Plays the stage theme, switches to the boss theme when an announced boss
 * enters and back to the stage theme once the boss is destroyed.
 *
 * Give both themes looping Audio Sources routed through the mixer's music
 * channel. Turn Play On Awake on for the stage theme only.
 */
final class StageMusic extends Behaviour
{
    #[Tooltip("Plays from the start of the stage.")]
    public ?AudioSource $stageTheme = null;
    #[Tooltip("Replaces the stage theme while an announced boss fights.")]
    public ?AudioSource $bossTheme = null;

    public function onEnable(): void
    {
        $this->onEvent(GameEventType::BossApproaching->value, fn () => $this->switchTo($this->bossTheme, $this->stageTheme));
        $this->onEvent(GameEventType::BossDefeated->value, $this->onBossDefeated(...));
    }

    private function onBossDefeated(): void
    {
        if ($this->bossTheme?->isPlaying) {
            $this->switchTo($this->stageTheme, $this->bossTheme);
        }
    }

    private function switchTo(?AudioSource $next, ?AudioSource $current): void
    {
        $current?->stop();
        $next?->play();
    }
}
