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
 * main menu: Play leads to the mode choice, Options holds the volume sliders,
 * the difficulty and the credits, and Quit closes the game. Cancel goes back one screen.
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
    #[Tooltip("The menu canvas, whose selection the menu drives.")]
    public ?Canvas $canvas = null;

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
    public ?UIElement $focusCursor = null;
    #[Tooltip("A child of the Focus Cursor that shows beside buttons only.")]
    public ?UIElement $focusRail = null;

    #[Header("Start panel")]
    public ?UIElement $startPanel = null;
    public ?Button $startButton = null;

    #[Header("Attract scores panel")]
    public ?UIElement $attractPanel = null;
    public ?Text $attractHeading = null;
    #[Tooltip("The table: a heading row, then one row per place. Each place row holds texts named Rank, Name, Score, Stage and Credits.")]
    public ?UIElement $attractTable = null;
    #[Tooltip("Seconds Press Start stays up with no input before the scores show.")]
    public float $idleSeconds = 18.0;
    #[Tooltip("Seconds the scores show before Press Start returns.")]
    public float $attractSeconds = 10.0;

    #[Header("Main panel")]
    public ?UIElement $mainPanel = null;
    public ?Button $playButton = null;
    public ?Button $optionsButton = null;
    public ?Button $quitButton = null;

    #[Header("Mode panel")]
    public ?UIElement $modePanel = null;
    public ?Button $arcadeButton = null;
    public ?Button $storyButton = null;
    public ?Button $timeAttackButton = null;
    public ?Button $modeBackButton = null;
    #[Tooltip("The scene Arcade mode starts in.")]
    public string $arcadeScene = 'Level1';

    #[Header("Options panel")]
    public ?UIElement $optionsPanel = null;
    public ?Slider $musicSlider = null;
    public ?Slider $sfxSlider = null;
    public ?Text $musicValue = null;
    public ?Text $sfxValue = null;
    public ?Button $difficultyButton = null;
    public ?Text $difficultyValue = null;
    #[Tooltip("Plays the credits, which return to Options when they end.")]
    public ?Button $creditsButton = null;
    #[Tooltip("The credit pages the Credits button plays.")]
    public ?CreditsRoll $credits = null;
    public ?Button $optionsBackButton = null;

    private ?HighScoreRows $attractScores = null;
    private ?TitleMotion $motion = null;
    private ?int $cursorRowId = null;
    private ?MenuSounds $sounds = null;
    private TitleView $view = TitleView::Start;
    private bool $creditsEnded = false;
    /** Seconds the current view has been showing. */
    private float $viewTime = 0.0;

    public function start(): void
    {
        $this->sounds = $this->gameObject->getComponent(MenuSounds::class);
        $this->motion = $this->gameObject->getComponent(TitleMotion::class);
        $this->attractScores = new HighScoreRows($this->attractHeading, $this->attractTable);

        VolumeSliders::bind($this->musicSlider, $this->sfxSlider, $this->musicValue, $this->sfxValue);

        $this->credits?->onFinished->add(function (): void {
            $this->creditsEnded = true;
        });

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
            TitleView::Credits => $this->updateCredits(),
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

    /**
     * Cancel ends the credits; when they end, Options returns on the next
     * frame, so the press that ended them does nothing more.
     */
    private function updateCredits(): void
    {
        if ($this->creditsEnded) {
            $this->creditsEnded = false;
            $this->show(TitleView::Options, $this->creditsButton);
        } elseif (Input::getButtonDown($this->cancelInput)) {
            $this->sounds?->cancel();
            $this->credits?->stop();
        }
    }

    private function updateOptions(): void
    {
        if ($this->difficultyButton?->clicked) {
            $this->sounds?->confirm();
            GameSettings::setDifficulty(GameSettings::getDifficulty()->next());
            $this->showDifficulty();
        } elseif ($this->creditsButton?->clicked && $this->credits !== null) {
            $this->sounds?->confirm();
            $this->creditsEnded = false;
            $this->show(TitleView::Credits);
            $this->credits->play();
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
            TitleView::Credits => null,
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
            TitleView::Credits => null,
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
