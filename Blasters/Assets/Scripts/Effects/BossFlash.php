<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Effects;

use Blasters\Game\Scripts\Arcade\BossDefeated;
use Blasters\Game\Scripts\Arcade\BossPhaseBroken;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Tweening\Tween;
use Lenga\Engine\UI\UIElement;

/**
 * Flashes the screen as a boss's final blast goes off, and more softly when a
 * boss breaks into a new phase.
 *
 * Assign a white Image that fills the canvas. It stays hidden until then.
 */
final class BossFlash extends Behaviour
{
    #[Tooltip("White Image that fills the canvas.")]
    public ?UIElement $image = null;
    #[Tooltip("How solid the flash is at its brightest.")]
    #[Range(0, 1)]
    public float $strength = 0.85;
    #[Tooltip("How solid the flash is when a boss breaks into a new phase. 0 turns it off.")]
    #[Range(0, 1)]
    public float $phaseStrength = 0.5;
    #[Tooltip("Seconds it takes to fade away.")]
    #[Range(0.1, 2)]
    public float $fadeSeconds = 0.6;

    public function start(): void
    {
        if ($this->image !== null) {
            $this->image->group->blocksRaycasts = false;
            $this->image->visible = false;
        }
    }

    public function onEnable(): void
    {
        $this->onEvent(BossPhaseBroken::EVENT, fn () => $this->flash($this->phaseStrength));
        $this->onEvent(BossDefeated::EVENT, fn () => $this->flash($this->strength));
    }

    private function flash(float $strength): void
    {
        if ($this->image === null || $strength <= 0.0) {
            return;
        }

        $this->image->visible = true;
        Tween::uiGroupAlphaTo($this->image, 0.0, $this->fadeSeconds, from: $strength);
    }
}
