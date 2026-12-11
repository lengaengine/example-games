<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\SceneManagement\Scene;
use Lenga\Engine\UI\Slider;
use Lenga\Engine\UI\UIElement;

/**
 * Shows a boss's health on the HUD while the boss is on screen.
 *
 * Build the boss block on the HUD canvas: a frame image holding a Slider
 * (values 0 to 1, not interactable, no handle) whose children are narrow
 * marker images. The block stays hidden until a boss arrives
 * and hides again when the boss is destroyed. Each marker moves to the health
 * share where one of the boss's later phases begins; markers the boss does
 * not need stay hidden.
 */
final class BossHealthBar extends Behaviour
{
    public string $canvasName = 'HUD';
    #[Tooltip("Element holding the whole boss health display, shown only during a boss fight.")]
    public string $blockName = 'Boss Health Block';
    #[Tooltip("Name of the Slider on the canvas that shows the boss's health.")]
    public string $sliderName = 'Boss Health';

    private ?UIElement $block = null;
    private ?Slider $slider = null;
    /** @var list<UIElement> */
    private array $phaseMarkers = [];
    /** @var list<float>|null */
    private ?array $shownPhaseShares = null;

    public function start(): void
    {
        $canvas = Scene::getActive()?->findCanvas($this->canvasName);
        $this->block = $canvas?->findElementByName($this->blockName);
        $this->slider = $canvas?->findSliderByName($this->sliderName);
        $this->phaseMarkers = $this->slider?->getChildren() ?? [];
        $this->setShown(false);
    }

    public function onEnable(): void
    {
        $this->onEvent(BossHealthChanged::EVENT, $this->show(...));
        $this->onEvent(BossDefeated::EVENT, fn () => $this->setShown(false));
    }

    private function show(BossHealthChanged $change): void
    {
        $this->setShown($change->share > 0.0);
        if ($this->slider !== null) {
            $this->slider->value = $change->share;
        }
        $this->placePhaseMarkers($change->phaseShares);
    }

    /** @param list<float> $phaseShares */
    private function placePhaseMarkers(array $phaseShares): void
    {
        if ($phaseShares === $this->shownPhaseShares) {
            return;
        }

        foreach ($this->phaseMarkers as $index => $marker) {
            $share = $phaseShares[$index] ?? null;
            $marker->visible = $share !== null;
            if ($share === null) {
                continue;
            }

            $rect = $marker->rectTransform;
            $rect->anchorMin = new Vector2($share, $rect->anchorMin->y);
            $rect->anchorMax = new Vector2($share, $rect->anchorMax->y);
            $rect->anchoredPosition = new Vector2(0.0, $rect->anchoredPosition->y);
        }
        $this->shownPhaseShares = $phaseShares;
    }

    private function setShown(bool $shown): void
    {
        if ($this->block !== null) {
            $this->block->visible = $shown;
        }
    }
}
