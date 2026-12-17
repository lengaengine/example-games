<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Menus;

use Blasters\Game\Scripts\Settings\GameSettings;
use Blasters\Game\Scripts\Settings\VolumeSliders;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Input;
use Lenga\Engine\Core\Time;
use Lenga\Engine\SceneManagement\SceneManager;
use Lenga\Engine\UI\Button;
use Lenga\Engine\UI\Canvas;
use Lenga\Engine\UI\Slider;
use Lenga\Engine\UI\UIElement;

/**
 * The in-game pause menu: Resume, Options with the volume sliders, and Quit to Title.
 *
 * Pause opens it and stops gameplay time. Pause or Cancel closes it again, or
 * goes back from Options. It does not open while something else, such as the
 * continue countdown, has already paused gameplay. A {@see MenuSounds} on the
 * same object plays the menu sounds.
 */
final class PauseMenu extends Behaviour
{
    #[Header("Canvas")]
    #[Tooltip("The canvas holding the pause and options panels.")]
    public ?Canvas $canvas = null;

    #[Header("Input")]
    #[Tooltip("Input that opens and closes the pause menu.")]
    public string $pauseInput = 'Pause';
    #[Tooltip("Input that closes the pause menu, or goes back from Options.")]
    public string $cancelInput = 'Cancel';

    #[Header("Pause panel")]
    public ?UIElement $pausePanel = null;
    public ?Button $resumeButton = null;
    public ?Button $optionsButton = null;
    public ?Button $quitButton = null;
    #[Tooltip("The scene Quit to Title loads.")]
    public string $titleScene = 'Title';

    #[Header("Options panel")]
    public ?UIElement $optionsPanel = null;
    public ?Slider $musicSlider = null;
    public ?Slider $sfxSlider = null;
    public ?Button $backButton = null;

    private ?UIElement $shownPanel = null;
    private ?MenuSounds $sounds = null;

    public function start(): void
    {
        $this->sounds = $this->gameObject->getComponent(MenuSounds::class);
        VolumeSliders::bind($this->musicSlider, $this->sfxSlider);

        $this->showPanel(null, null);
    }

    public function update(): void
    {
        if ($this->shownPanel === null) {
            if ($this->pausePanel !== null && Input::getButtonDown($this->pauseInput) && !Time::isGameplayPaused()) {
                Time::pauseGameplay();
                $this->sounds?->confirm();
                $this->showPanel($this->pausePanel, $this->resumeButton);
            }

            return;
        }

        $backPressed = Input::getButtonDown($this->pauseInput) || Input::getButtonDown($this->cancelInput);

        if ($this->shownPanel === $this->optionsPanel) {
            if ($backPressed || $this->backButton?->clicked) {
                $this->sounds?->cancel();
                GameSettings::save();
                $this->showPanel($this->pausePanel, $this->optionsButton);
            }
        } elseif ($backPressed || $this->resumeButton?->clicked) {
            if ($backPressed) {
                $this->sounds?->cancel();
            } else {
                $this->sounds?->confirm();
            }
            $this->resume();
        } elseif ($this->optionsButton?->clicked) {
            $this->sounds?->confirm();
            $this->showPanel($this->optionsPanel, $this->musicSlider);
        } elseif ($this->quitButton?->clicked) {
            $this->resume();
            SceneManager::loadScene($this->titleScene);
        }
    }

    private function resume(): void
    {
        $this->showPanel(null, null);
        Time::resumeGameplay();
    }

    private function showPanel(?UIElement $panel, ?UIElement $selected): void
    {
        foreach ([$this->pausePanel, $this->optionsPanel] as $candidate) {
            if ($candidate !== null) {
                $candidate->visible = $candidate === $panel;
            }
        }

        $this->shownPanel = $panel;
        if ($selected !== null) {
            $this->canvas?->selectElement($selected);
        } elseif ($panel === null) {
            $this->canvas?->clearSelection();
        }
    }
}
