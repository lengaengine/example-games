<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Menus;

use Blasters\Game\Scripts\Arcade\HighScoreTable;
use Blasters\Game\Scripts\Settings\GameSettings;
use Blasters\Game\Scripts\Settings\VolumeSliders;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Application;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Input;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Enumerations\MouseButton;
use Lenga\Engine\SceneManagement\Scene;
use Lenga\Engine\SceneManagement\SceneManager;
use Lenga\Engine\UI\Button;
use Lenga\Engine\UI\Canvas;
use Lenga\Engine\UI\Slider;
use Lenga\Engine\UI\Text;
use Lenga\Engine\UI\UIElement;

/**
 * The title screen.
 *
 * It opens on Press Start. Start, Submit, Fire or the Start Button opens the
 * main menu: Play leads to the mode choice, Options holds the volume sliders and
 * the difficulty, and Quit closes the game. Cancel goes back one screen.
 *
 * Story and Time Attack are locked: they take focus like any button, and
 * choosing one plays the cancel sound and leaves the screen as it is.
 *
 * Left alone on Press Start, the title shows the high score table for the
 * chosen difficulty, then returns to Press Start. Any button or click returns
 * at once. With no scores yet, Press Start stays up.
 *
 * Each screen is a panel on the menu canvas, listed in {@see TitleView}. Only
 * one shows at a time, and its first button is selected so the keyboard and
 * gamepad work at once. A menu without a Start Panel opens on the main menu,
 * and one without an Attract Scores Panel never shows the scores. A
 * {@see MenuSounds} on the same object plays the menu sounds.
 *
 * A {@see TitleMotion} on the same object animates the Wordmark, Press Start
 * and the Background. The Focus Cursor moves under whichever control has focus on the menu screens,
 * so author it as a child of a row, placed relative to that row: for example
 * anchored to its left middle. It hides on Press Start and the scores. Its
 * child Focus Rail shows beside buttons and hides beside sliders.
 *
 * Options shows each volume as a percentage in Music Value and SFX Value, and
 * the difficulty in Difficulty Value.
 */
final class TitleMenu extends Behaviour
{
    #[Header("Canvas")]
    public string $canvasName = 'Menu';

    #[Header("Input")]
    #[Tooltip("Opens the main menu from Press Start. Cancel never does, even where the two share a key.")]
    public string $startInput = 'Pause';
    #[Tooltip("Also opens the main menu from Press Start.")]
    public string $fireInput = 'Fire';
    #[Tooltip("Also opens the main menu from Press Start, whichever control is selected.")]
    public string $submitInput = 'Submit';
    #[Tooltip("Goes back one screen.")]
    public string $cancelInput = 'Cancel';
    public string $verticalInput = 'Vertical';
    public string $horizontalInput = 'Horizontal';

    #[Header("Focus cursor")]
    public string $focusCursorName = 'Focus Cursor';
    #[Tooltip("A child of the Focus Cursor that shows beside buttons only.")]
    public string $focusRailName = 'Focus Rail';

    #[Header("Start panel")]
    public string $startPanelName = 'Start Panel';
    public string $startButtonName = 'Start Button';

    #[Header("Attract scores panel")]
    public string $attractPanelName = 'Attract Scores Panel';
    public string $attractHeadingName = 'Attract Heading';
    public string $attractRankColumnName = 'Attract Rank Column';
    public string $attractNameColumnName = 'Attract Name Column';
    public string $attractScoreColumnName = 'Attract Score Column';
    public string $attractCreditsColumnName = 'Attract Credits Column';
    #[Tooltip("Seconds Press Start stays up with no input before the scores show.")]
    public float $idleSeconds = 18.0;
    #[Tooltip("Seconds the scores show before Press Start returns.")]
    public float $attractSeconds = 10.0;

    #[Header("Main panel")]
    public string $mainPanelName = 'Main Panel';
    public string $playButtonName = 'Play Button';
    public string $optionsButtonName = 'Options Button';
    public string $quitButtonName = 'Quit Button';

    #[Header("Mode panel")]
    public string $modePanelName = 'Mode Panel';
    public string $arcadeButtonName = 'Arcade Button';
    public string $storyButtonName = 'Story Button';
    public string $timeAttackButtonName = 'Time Attack Button';
    public string $modeBackButtonName = 'Mode Back Button';
    #[Tooltip("The scene Arcade mode starts in.")]
    public string $arcadeScene = 'Level1';

    #[Header("Options panel")]
    public string $optionsPanelName = 'Options Panel';
    public string $musicSliderName = 'Music Slider';
    public string $sfxSliderName = 'SFX Slider';
    public string $musicValueName = 'Music Value';
    public string $sfxValueName = 'SFX Value';
    public string $difficultyButtonName = 'Difficulty Button';
    public string $difficultyValueName = 'Difficulty Value';
    public string $optionsBackButtonName = 'Options Back Button';

    private ?Canvas $canvas = null;
    private ?UIElement $startPanel = null;
    private ?UIElement $attractPanel = null;
    private ?UIElement $mainPanel = null;
    private ?UIElement $modePanel = null;
    private ?UIElement $optionsPanel = null;
    private ?Button $startButton = null;
    private ?Button $playButton = null;
    private ?Button $optionsButton = null;
    private ?Button $quitButton = null;
    private ?Button $arcadeButton = null;
    private ?Button $storyButton = null;
    private ?Button $timeAttackButton = null;
    private ?Button $modeBackButton = null;
    private ?Slider $musicSlider = null;
    private ?Button $difficultyButton = null;
    private ?Text $difficultyValue = null;
    private ?Button $optionsBackButton = null;
    private ?HighScoreColumns $attractScores = null;
    private ?TitleMotion $motion = null;
    private ?UIElement $focusCursor = null;
    private ?UIElement $focusRail = null;
    private ?int $cursorRowId = null;
    private ?MenuSounds $sounds = null;
    private TitleView $view = TitleView::Start;
    /** Seconds the current view has been showing. */
    private float $viewTime = 0.0;

    public function start(): void
    {
        $this->sounds = $this->gameObject->getComponent(MenuSounds::class);
        $this->motion = $this->gameObject->getComponent(TitleMotion::class);
        $this->canvas = Scene::getActive()?->findCanvas($this->canvasName);
        $canvas = $this->canvas;
        $this->startPanel = $canvas?->findElementByName($this->startPanelName);
        $this->attractPanel = $canvas?->findElementByName($this->attractPanelName);
        $this->mainPanel = $canvas?->findElementByName($this->mainPanelName);
        $this->modePanel = $canvas?->findElementByName($this->modePanelName);
        $this->optionsPanel = $canvas?->findElementByName($this->optionsPanelName);
        $this->startButton = $canvas?->findButtonByName($this->startButtonName);
        $this->playButton = $canvas?->findButtonByName($this->playButtonName);
        $this->optionsButton = $canvas?->findButtonByName($this->optionsButtonName);
        $this->quitButton = $canvas?->findButtonByName($this->quitButtonName);
        $this->arcadeButton = $canvas?->findButtonByName($this->arcadeButtonName);
        $this->storyButton = $canvas?->findButtonByName($this->storyButtonName);
        $this->timeAttackButton = $canvas?->findButtonByName($this->timeAttackButtonName);
        $this->modeBackButton = $canvas?->findButtonByName($this->modeBackButtonName);
        $this->difficultyButton = $canvas?->findButtonByName($this->difficultyButtonName);
        $this->optionsBackButton = $canvas?->findButtonByName($this->optionsBackButtonName);
        $this->focusCursor = $canvas?->findElementByName($this->focusCursorName);
        $this->focusRail = $canvas?->findElementByName($this->focusRailName);
        $this->difficultyValue = $canvas?->findTextByName($this->difficultyValueName);
        $this->attractScores = HighScoreColumns::find(
            $canvas,
            $this->attractHeadingName,
            $this->attractRankColumnName,
            $this->attractNameColumnName,
            $this->attractScoreColumnName,
            $this->attractCreditsColumnName,
        );

        $this->musicSlider = $canvas?->findSliderByName($this->musicSliderName);
        VolumeSliders::bind(
            $this->musicSlider,
            $canvas?->findSliderByName($this->sfxSliderName),
            $canvas?->findTextByName($this->musicValueName),
            $canvas?->findTextByName($this->sfxValueName),
        );

        $this->showDifficulty();
        $this->show($this->startPanel !== null ? TitleView::Start : TitleView::Main);
    }

    public function update(): void
    {
        $this->viewTime += Time::unscaledDeltaTime();

        match ($this->view) {
            TitleView::Start => $this->updateStart(),
            TitleView::Attract => $this->updateAttract(),
            TitleView::Main => $this->updateMain(),
            TitleView::Mode => $this->updateMode(),
            TitleView::Options => $this->updateOptions(),
        };

        $this->followFocus();
    }

    private function updateStart(): void
    {
        $startPressed = Input::getButtonDown($this->startInput) && !Input::getButtonDown($this->cancelInput);
        // The press that opens the menu is over by the next frame, so it cannot also choose Play.
        if ($this->startButton?->clicked || $startPressed || Input::getButtonDown($this->submitInput) || Input::getButtonDown($this->fireInput)) {
            $this->sounds?->confirm();
            $this->show(TitleView::Main);
        } elseif ($this->viewTime >= $this->idleSeconds) {
            if ($this->attractPanel !== null && HighScoreTable::load(GameSettings::getDifficulty()) !== []) {
                $this->show(TitleView::Attract);
            } else {
                $this->viewTime = 0.0;
            }
        }
    }

    private function updateAttract(): void
    {
        if ($this->anyInput() || $this->viewTime >= $this->attractSeconds) {
            $this->show(TitleView::Start);
        }
    }

    private function updateMain(): void
    {
        if ($this->playButton?->clicked) {
            $this->sounds?->confirm();
            $this->show(TitleView::Mode);
        } elseif ($this->optionsButton?->clicked) {
            $this->sounds?->confirm();
            $this->show(TitleView::Options);
        } elseif ($this->quitButton?->clicked) {
            Application::quit();
        } elseif ($this->startPanel !== null && Input::getButtonDown($this->cancelInput)) {
            $this->sounds?->cancel();
            $this->show(TitleView::Start);
        }
    }

    private function updateMode(): void
    {
        if ($this->arcadeButton?->clicked) {
            $this->sounds?->confirm();
            SceneManager::loadScene($this->arcadeScene);
        } elseif ($this->storyButton?->clicked || $this->timeAttackButton?->clicked) {
            $this->sounds?->cancel();
        } elseif ($this->modeBackButton?->clicked || Input::getButtonDown($this->cancelInput)) {
            $this->sounds?->cancel();
            $this->show(TitleView::Main, $this->playButton);
        }
    }

    private function updateOptions(): void
    {
        if ($this->difficultyButton?->clicked) {
            $this->sounds?->confirm();
            GameSettings::setDifficulty(GameSettings::getDifficulty()->next());
            $this->showDifficulty();
        } elseif ($this->optionsBackButton?->clicked || Input::getButtonDown($this->cancelInput)) {
            $this->sounds?->cancel();
            GameSettings::save();
            $this->show(TitleView::Main, $this->optionsButton);
        }
    }

    /**
     * Shows one view's panel and hides the rest, then selects a control on it:
     * the given one, or the view's first control.
     */
    private function show(TitleView $view, ?UIElement $selected = null): void
    {
        $this->view = $view;
        $this->viewTime = 0.0;

        foreach (TitleView::cases() as $candidate) {
            $panel = $this->panelFor($candidate);
            if ($panel !== null) {
                $panel->visible = $candidate === $view;
            }
        }

        $this->motion?->showView($view);

        if ($view === TitleView::Attract) {
            $difficulty = GameSettings::getDifficulty();
            $this->attractScores?->show($difficulty, HighScoreTable::load($difficulty));
        }

        $selected ??= $this->firstControlFor($view);
        if ($selected !== null) {
            $this->canvas?->selectElement($selected);
        } else {
            $this->canvas?->clearSelection();
        }
    }

    /** Moves the Focus Cursor under the focused control on the menu screens, and hides it elsewhere. */
    private function followFocus(): void
    {
        if ($this->focusCursor === null) {
            return;
        }

        $focused = $this->view->hasMenuControls() ? $this->canvas?->getSelectedElement() : null;
        $this->focusCursor->visible = $focused !== null;
        if ($focused !== null && $focused->getId() !== $this->cursorRowId) {
            $this->focusCursor->setParent($focused);
            if ($this->focusRail !== null) {
                $this->focusRail->visible = $focused instanceof Button;
            }
        }
        $this->cursorRowId = $focused?->getId();
    }

    private function panelFor(TitleView $view): ?UIElement
    {
        return match ($view) {
            TitleView::Start => $this->startPanel,
            TitleView::Attract => $this->attractPanel,
            TitleView::Main => $this->mainPanel,
            TitleView::Mode => $this->modePanel,
            TitleView::Options => $this->optionsPanel,
        };
    }

    private function firstControlFor(TitleView $view): ?UIElement
    {
        return match ($view) {
            TitleView::Start => $this->startButton,
            TitleView::Attract => null,
            TitleView::Main => $this->playButton,
            TitleView::Mode => $this->arcadeButton,
            TitleView::Options => $this->musicSlider,
        };
    }

    /** Whether the player pressed any menu button or clicked this frame. */
    private function anyInput(): bool
    {
        foreach ([$this->startInput, $this->fireInput, $this->cancelInput, $this->submitInput, $this->verticalInput, $this->horizontalInput] as $input) {
            if (Input::getButtonDown($input)) {
                return true;
            }
        }

        return Input::getMouseButtonDown(MouseButton::LEFT) || Input::getMouseButtonDown(MouseButton::RIGHT);
    }

    private function showDifficulty(): void
    {
        if ($this->difficultyValue !== null) {
            $this->difficultyValue->text = GameSettings::getDifficulty()->label();
        }
    }
}
