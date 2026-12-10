<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\SceneManagement\Scene;
use Lenga\Engine\UI\Slider;

/**
 * Shows a boss's health on a HUD slider while the boss is on screen.
 *
 * Add a Slider to the HUD canvas (values 0 to 1, not interactable, no
 * handle) and name it below. It stays hidden until a boss arrives and hides
 * again when the boss is destroyed.
 */
final class BossHealthBar extends Behaviour
{
    public string $canvasName = 'HUD';
    #[Tooltip("Name of the Slider on the canvas that shows the boss's health.")]
    public string $sliderName = 'Boss Health';

    private ?Slider $slider = null;

    public function start(): void
    {
        $element = Scene::getActive()?->findCanvas($this->canvasName)?->findElementByName($this->sliderName);
        $this->slider = $element instanceof Slider ? $element : null;
        if ($this->slider !== null) {
            $this->slider->visible = false;
        }
    }

    public function onEnable(): void
    {
        $this->onEvent(BossHealthChanged::EVENT, $this->show(...));
        $this->onEvent(BossDefeated::EVENT, $this->hide(...));
    }

    private function show(BossHealthChanged $change): void
    {
        if ($this->slider === null) {
            return;
        }

        $this->slider->visible = $change->share > 0.0;
        $this->slider->value = $change->share;
    }

    private function hide(): void
    {
        if ($this->slider !== null) {
            $this->slider->visible = false;
        }
    }
}
