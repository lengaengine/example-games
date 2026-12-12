<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Weapons\ChargeShot;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\SceneManagement\Scene;
use Lenga\Engine\UI\Image;
use Lenga\Engine\UI\UIElement;

/**
 * Lights the Blastar gauge on the HUD as the player charges a shot.
 *
 * Build the gauge on the HUD canvas as a panel image whose child images are
 * the cells, half charge first. Each cell shows its unlit picture and holds one
 * child image with its lit picture, laid over it. A cell's lit picture shows
 * once the charge reaches that cell: the first at half charge, the second at
 * full charge. The gauge is only redrawn when the charge level changes.
 */
final class ChargeGauge extends Behaviour
{
    public string $canvasName = 'HUD';
    #[Tooltip("Panel whose child images are the gauge cells, half charge first.")]
    public string $gaugeName = 'Blastar Gauge';
    #[Tooltip("Tag of the object that holds the ChargeShot.")]
    public string $playerTag = 'Player';

    private ?ChargeShot $chargeShot = null;
    /** @var list<UIElement> */
    private array $litCells = [];
    private ?int $shownLevel = null;

    public function start(): void
    {
        $this->chargeShot = GameObject::findWithTag($this->playerTag)?->getComponent(ChargeShot::class);

        $gauge = Scene::getActive()?->findCanvas($this->canvasName)?->findElementByName($this->gaugeName);
        foreach ($gauge?->getChildren() ?? [] as $cell) {
            if (!$cell instanceof Image) {
                continue;
            }
            $lit = $cell->getChildren()[0] ?? null;
            if ($lit !== null) {
                $this->litCells[] = $lit;
            }
        }

        $this->show(0);
    }

    public function update(): void
    {
        $this->show($this->chargeShot?->chargeLevel ?? 0);
    }

    private function show(int $level): void
    {
        if ($level === $this->shownLevel) {
            return;
        }

        foreach ($this->litCells as $index => $lit) {
            $lit->visible = $index < $level;
        }
        $this->shownLevel = $level;
    }
}
