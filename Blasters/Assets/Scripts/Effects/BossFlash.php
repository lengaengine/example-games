<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Effects;

use Blasters\Game\Scripts\Arcade\BossDefeated;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\SceneManagement\Scene;
use Lenga\Engine\Tweening\Tween;
use Lenga\Engine\UI\UIElement;

/**
 * Flashes the screen once as a boss's final blast goes off.
 *
 * Needs a white Image that fills the canvas. It stays hidden until then.
 */
final class BossFlash extends Behaviour
{
    public string $canvasName = 'HUD';
    public string $imageName = 'Boss Flash';
    #[Tooltip("How solid the flash is at its brightest.")]
    #[Range(0, 1)]
    public float $strength = 0.85;
    #[Tooltip("Seconds it takes to fade away.")]
    #[Range(0.1, 2)]
    public float $fadeSeconds = 0.6;

    private ?UIElement $image = null;

    public function start(): void
    {
        $this->image = Scene::getActive()?->findCanvas($this->canvasName)?->findElementByName($this->imageName);
        if ($this->image !== null) {
            $this->image->group->blocksRaycasts = false;
            $this->image->visible = false;
        }
    }

    public function onEnable(): void
    {
        $this->onEvent(BossDefeated::EVENT, function (): void {
            if ($this->image !== null) {
                $this->image->visible = true;
                Tween::uiGroupAlphaTo($this->image, 0.0, $this->fadeSeconds, from: $this->strength);
            }
        });
    }
}
