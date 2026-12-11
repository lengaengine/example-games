<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Menus;

use Blasters\Game\Scripts\Settings\GameSettings;
use Blasters\Game\Scripts\Settings\VolumeChanged;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Application;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\SceneManagement\Scene;
use Lenga\Engine\SceneManagement\SceneManager;
use Lenga\Engine\UI\Button;
use Lenga\Engine\UI\Canvas;
use Lenga\Engine\UI\Slider;
use Lenga\Engine\UI\UIElement;

/**
 * The title screen: Play leads to the mode choice, Options holds the volume
 * sliders and the difficulty, and Quit closes the game.
 *
 * Each screen is a panel on the menu canvas. Only one panel shows at a time,
 * and its first button is selected so the keyboard and gamepad work at once.
 */
final class TitleMenu extends Behaviour
{
    #[Header("Canvas")]
    public string $canvasName = 'Menu';

    #[Header("Main panel")]
    public string $mainPanelName = 'Main Panel';
    public string $playButtonName = 'Play Button';
    public string $optionsButtonName = 'Options Button';
    public string $quitButtonName = 'Quit Button';

    #[Header("Mode panel")]
    public string $modePanelName = 'Mode Panel';
    public string $arcadeButtonName = 'Arcade Button';
    public string $modeBackButtonName = 'Mode Back Button';
    #[Tooltip("The scene Arcade mode starts in.")]
    public string $arcadeScene = 'Level1';

    #[Header("Options panel")]
    public string $optionsPanelName = 'Options Panel';
    public string $musicSliderName = 'Music Slider';
    public string $sfxSliderName = 'SFX Slider';
    public string $difficultyButtonName = 'Difficulty Button';
    public string $optionsBackButtonName = 'Options Back Button';

    private ?Canvas $canvas = null;
    private ?UIElement $mainPanel = null;
    private ?UIElement $modePanel = null;
    private ?UIElement $optionsPanel = null;
    private ?Button $playButton = null;
    private ?Button $optionsButton = null;
    private ?Button $quitButton = null;
    private ?Button $arcadeButton = null;
    private ?Button $modeBackButton = null;
    private ?Button $difficultyButton = null;
    private ?Button $optionsBackButton = null;

    public function start(): void
    {
        $this->canvas = Scene::getActive()?->findCanvas($this->canvasName);
        $canvas = $this->canvas;
        $this->mainPanel = $canvas?->findElementByName($this->mainPanelName);
        $this->modePanel = $canvas?->findElementByName($this->modePanelName);
        $this->optionsPanel = $canvas?->findElementByName($this->optionsPanelName);
        $this->playButton = $canvas?->findButtonByName($this->playButtonName);
        $this->optionsButton = $canvas?->findButtonByName($this->optionsButtonName);
        $this->quitButton = $canvas?->findButtonByName($this->quitButtonName);
        $this->arcadeButton = $canvas?->findButtonByName($this->arcadeButtonName);
        $this->modeBackButton = $canvas?->findButtonByName($this->modeBackButtonName);
        $this->difficultyButton = $canvas?->findButtonByName($this->difficultyButtonName);
        $this->optionsBackButton = $canvas?->findButtonByName($this->optionsBackButtonName);

        $musicSlider = $canvas?->findSliderByName($this->musicSliderName);
        $sfxSlider = $canvas?->findSliderByName($this->sfxSliderName);
        if ($musicSlider !== null) {
            $musicSlider->value = GameSettings::getMusicVolume();
            $musicSlider->valueChanged->add($this->changeMusicVolume(...));
        }
        if ($sfxSlider !== null) {
            $sfxSlider->value = GameSettings::getSfxVolume();
            $sfxSlider->valueChanged->add($this->changeSfxVolume(...));
        }

        $this->showDifficulty();
        $this->showPanel($this->mainPanel, $this->playButton);
    }

    public function update(): void
    {
        if ($this->playButton?->clicked) {
            $this->showPanel($this->modePanel, $this->arcadeButton);
        } elseif ($this->optionsButton?->clicked) {
            $this->showPanel($this->optionsPanel, $this->difficultyButton);
        } elseif ($this->quitButton?->clicked) {
            Application::quit();
        } elseif ($this->arcadeButton?->clicked) {
            SceneManager::loadScene($this->arcadeScene);
        } elseif ($this->modeBackButton?->clicked) {
            $this->showPanel($this->mainPanel, $this->playButton);
        } elseif ($this->difficultyButton?->clicked) {
            GameSettings::setDifficulty(GameSettings::getDifficulty()->next());
            $this->showDifficulty();
        } elseif ($this->optionsBackButton?->clicked) {
            GameSettings::save();
            $this->showPanel($this->mainPanel, $this->optionsButton);
        }
    }

    private function showPanel(?UIElement $panel, ?Button $selected): void
    {
        foreach ([$this->mainPanel, $this->modePanel, $this->optionsPanel] as $candidate) {
            if ($candidate !== null) {
                $candidate->visible = $candidate === $panel;
            }
        }

        if ($selected !== null) {
            $this->canvas?->selectElement($selected);
        }
    }

    private function showDifficulty(): void
    {
        if ($this->difficultyButton !== null) {
            $this->difficultyButton->text = 'DIFFICULTY  ' . GameSettings::getDifficulty()->label();
        }
    }

    private function changeMusicVolume(float $volume): void
    {
        GameSettings::setMusicVolume($volume);
        $this->emitEvent(VolumeChanged::EVENT, new VolumeChanged());
    }

    private function changeSfxVolume(float $volume): void
    {
        GameSettings::setSfxVolume($volume);
        $this->emitEvent(VolumeChanged::EVENT, new VolumeChanged());
    }
}
