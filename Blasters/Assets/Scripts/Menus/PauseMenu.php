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
use Lenga\Engine\SceneManagement\Scene;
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
    public string $canvasName = 'HUD';

    #[Header("Input")]
    #[Tooltip("Input that opens and closes the pause menu.")]
    public string $pauseInput = 'Pause';
    #[Tooltip("Input that closes the pause menu, or goes back from Options.")]
    public string $cancelInput = 'Cancel';

    #[Header("Pause panel")]
    public string $pausePanelName = 'Pause Panel';
    public string $resumeButtonName = 'Resume Button';
    public string $optionsButtonName = 'Pause Options Button';
    public string $quitButtonName = 'Quit Button';
    #[Tooltip("The scene Quit to Title loads.")]
    public string $titleScene = 'Title';

    #[Header("Options panel")]
    public string $optionsPanelName = 'Pause Options Panel';
    public string $musicSliderName = 'Pause Music Slider';
    public string $sfxSliderName = 'Pause SFX Slider';
    public string $backButtonName = 'Pause Back Button';

    private ?Canvas $canvas = null;
    private ?UIElement $pausePanel = null;
    private ?UIElement $optionsPanel = null;
    private ?Button $resumeButton = null;
    private ?Button $optionsButton = null;
    private ?Button $quitButton = null;
    private ?Button $backButton = null;
    private ?Slider $musicSlider = null;
    private ?UIElement $shownPanel = null;
    private ?MenuSounds $sounds = null;

    public function start(): void
    {
        $this->sounds = $this->gameObject->getComponent(MenuSounds::class);
        $this->canvas = Scene::getActive()?->findCanvas($this->canvasName);
        $canvas = $this->canvas;
        $this->pausePanel = $canvas?->findElementByName($this->pausePanelName);
        $this->optionsPanel = $canvas?->findElementByName($this->optionsPanelName);
        $this->resumeButton = $canvas?->findButtonByName($this->resumeButtonName);
        $this->optionsButton = $canvas?->findButtonByName($this->optionsButtonName);
        $this->quitButton = $canvas?->findButtonByName($this->quitButtonName);
        $this->backButton = $canvas?->findButtonByName($this->backButtonName);

        $this->musicSlider = $canvas?->findSliderByName($this->musicSliderName);
        VolumeSliders::bind(
            $this->musicSlider,
            $canvas?->findSliderByName($this->sfxSliderName),
        );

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
