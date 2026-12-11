<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Menus;

use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Audio\AudioSource;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\SceneManagement\Scene;
use Lenga\Engine\UI\Canvas;

/**
 * Plays a menu's sounds: a tick when the selection moves to another control,
 * and the confirm and cancel sounds when the menu reports a choice.
 *
 * Add it to the same object as the menu. The menu calls
 * {@see MenuSounds::confirm()} and {@see MenuSounds::cancel()}; a selection
 * change caused by a choice, such as opening another panel, stays quiet.
 */
final class MenuSounds extends Behaviour
{
    #[Tooltip("The canvas whose selection plays the focus sound. Leave it empty for menus that call focus() themselves.")]
    public string $canvasName = '';

    #[Header("Sounds")]
    #[Tooltip("The selection moves to another control.")]
    public ?AudioSource $focusSound = null;
    #[Tooltip("A choice is made.")]
    public ?AudioSource $confirmSound = null;
    #[Tooltip("The menu goes back or refuses a choice.")]
    public ?AudioSource $cancelSound = null;

    private ?Canvas $canvas = null;
    private ?int $selectedId = null;
    private bool $quiet = true;

    public function start(): void
    {
        if ($this->canvasName !== '') {
            $this->canvas = Scene::getActive()?->findCanvas($this->canvasName);
        }
    }

    public function update(): void
    {
        if ($this->canvas !== null) {
            $selectedId = $this->canvas->getSelectedElement()?->getId();
            if ($selectedId !== $this->selectedId) {
                if ($selectedId !== null && !$this->quiet) {
                    $this->focusSound?->play();
                }
                $this->selectedId = $selectedId;
            }
        }

        $this->quiet = false;
    }

    public function focus(): void
    {
        $this->focusSound?->play();
    }

    public function confirm(): void
    {
        $this->confirmSound?->play();
        $this->quiet = true;
    }

    public function cancel(): void
    {
        $this->cancelSound?->play();
        $this->quiet = true;
    }
}
