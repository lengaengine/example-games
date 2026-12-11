<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Menus;

use Blasters\Game\Scripts\Arcade\FinishedRun;
use Blasters\Game\Scripts\Arcade\HighScore;
use Blasters\Game\Scripts\Arcade\HighScoreTable;
use Blasters\Game\Scripts\Settings\Difficulty;
use Blasters\Game\Scripts\Settings\GameSettings;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Input;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\SceneManagement\Scene;
use Lenga\Engine\SceneManagement\SceneManager;
use Lenga\Engine\UI\Image;
use Lenga\Engine\UI\Text;

/**
 * Shows the high score table for the difficulty just played. When the play's
 * score makes the table, the player enters three initials first: Up and Down
 * change the letter, Fire or Right takes it, Cancel or Left goes back one.
 *
 * The table is four Text columns, each a heading line and then one line per
 * place. Place the row highlight over the first place; it moves to the new
 * score's line.
 *
 * A {@see MenuSounds} on the same object plays a tick for each letter change,
 * the confirm sound for each initial taken and the cancel sound for going back.
 */
final class HighScoreScreen extends Behaviour
{
    private const string LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    private const int INITIALS = 3;

    #[Header("Labels")]
    public string $canvasName = 'High Scores';
    public string $headingLabelName = 'Heading Label';
    public string $rankColumnName = 'Rank Column';
    public string $nameColumnName = 'Name Column';
    public string $scoreColumnName = 'Score Column';
    public string $creditsColumnName = 'Credits Column';
    public string $promptLabelName = 'Prompt Label';
    public string $rowHighlightName = 'Row Highlight';
    #[Tooltip("Distance between the table's lines, in canvas units.")]
    public float $rowHeight = 34.0;

    #[Header("Controls")]
    public string $verticalInput = 'Vertical';
    public string $horizontalInput = 'Horizontal';
    public string $confirmInput = 'Fire';
    public string $submitInput = 'Submit';
    public string $cancelInput = 'Cancel';
    #[Tooltip("Seconds Up or Down is held before the letter starts to change on its own.")]
    public float $repeatDelay = 0.35;
    #[Tooltip("Seconds between letter changes while Up or Down stays held.")]
    public float $repeatInterval = 0.09;

    #[Header("Afterwards")]
    #[Tooltip("Seconds the table shows before the title screen, unless Fire is pressed.")]
    public float $showTime = 12.0;
    public string $titleScene = 'Title';

    private ?Text $rankColumn = null;
    private ?Text $nameColumn = null;
    private ?Text $scoreColumn = null;
    private ?Text $creditsColumn = null;
    private ?Text $promptLabel = null;
    private ?Image $rowHighlight = null;
    private ?FinishedRun $run = null;
    private Difficulty $difficulty = Difficulty::Normal;
    private ?int $newPlace = null;
    private bool $entering = false;
    /** @var list<int> */
    private array $letters = [];
    private int $letter = 0;
    private int $heldDirection = 0;
    private float $repeatTimeLeft = 0.0;
    private float $timeLeft = 0.0;
    private float $blinkTime = 0.0;
    /** Where the row highlight sits over the first place, read once from the scene. */
    private ?float $highlightTop = null;
    private ?MenuSounds $sounds = null;

    public function start(): void
    {
        $this->sounds = $this->gameObject->getComponent(MenuSounds::class);
        $canvas = Scene::getActive()?->findCanvas($this->canvasName);
        $this->rankColumn = $canvas?->findTextByName($this->rankColumnName);
        $this->nameColumn = $canvas?->findTextByName($this->nameColumnName);
        $this->scoreColumn = $canvas?->findTextByName($this->scoreColumnName);
        $this->creditsColumn = $canvas?->findTextByName($this->creditsColumnName);
        $this->promptLabel = $canvas?->findTextByName($this->promptLabelName);
        $element = $canvas?->findElementByName($this->rowHighlightName);
        $this->rowHighlight = $element instanceof Image ? $element : null;

        $this->run = FinishedRun::take();
        $this->difficulty = $this->run?->difficulty ?? GameSettings::getDifficulty();
        $heading = $canvas?->findTextByName($this->headingLabelName);
        if ($heading !== null) {
            $heading->text = 'HIGH SCORES - ' . $this->difficulty->label();
        }

        $this->newPlace = $this->run === null ? null : HighScoreTable::placeFor($this->difficulty, $this->run->score);
        $this->entering = $this->newPlace !== null;
        $this->placeHighlight();
        $this->timeLeft = $this->showTime;
        $this->refresh();
    }

    public function update(): void
    {
        $this->blinkTime += Time::unscaledDeltaTime();

        if ($this->entering) {
            $this->enterInitials();
            $this->refresh();
            return;
        }

        $this->timeLeft -= Time::unscaledDeltaTime();
        if ($this->timeLeft <= 0.0 || Input::getButtonDown($this->confirmInput) || Input::getButtonDown($this->submitInput)) {
            SceneManager::loadScene($this->titleScene);
        }
    }

    private function enterInitials(): void
    {
        $step = $this->letterStep();
        if ($step !== 0) {
            $count = strlen(self::LETTERS);
            $this->letter = ($this->letter + $step + $count) % $count;
            $this->sounds?->focus();
            $this->blinkTime = 0.0;
        }

        $horizontal = Input::getButtonDown($this->horizontalInput) ? Input::getAxisRaw($this->horizontalInput) : 0.0;
        if (Input::getButtonDown($this->confirmInput) || Input::getButtonDown($this->submitInput) || $horizontal > 0.0) {
            $this->letters[] = $this->letter;
            $this->sounds?->confirm();
            $this->blinkTime = 0.0;
            if (count($this->letters) === self::INITIALS) {
                $this->finishEntry();
            }
        } elseif ((Input::getButtonDown($this->cancelInput) || $horizontal < 0.0) && $this->letters !== []) {
            $this->letter = array_pop($this->letters);
            $this->sounds?->cancel();
            $this->blinkTime = 0.0;
        }
    }

    /** One step up or down the alphabet when Up or Down is pressed, then again at the repeat rate while it is held. */
    private function letterStep(): int
    {
        $vertical = Input::getAxisRaw($this->verticalInput);
        $direction = $vertical < -0.5 ? -1 : ($vertical > 0.5 ? 1 : 0);

        if ($direction !== $this->heldDirection) {
            $this->heldDirection = $direction;
            $this->repeatTimeLeft = $this->repeatDelay;
            return $direction;
        }

        if ($direction === 0) {
            return 0;
        }

        $this->repeatTimeLeft -= Time::unscaledDeltaTime();
        if ($this->repeatTimeLeft > 0.0) {
            return 0;
        }

        $this->repeatTimeLeft += $this->repeatInterval;
        return $direction;
    }

    private function finishEntry(): void
    {
        $this->entering = false;
        if ($this->run !== null) {
            $this->newPlace = HighScoreTable::add(
                $this->difficulty,
                new HighScore($this->initials(), $this->run->score, $this->run->credits),
            );
        }
        $this->placeHighlight();
        $this->timeLeft = $this->showTime;
    }

    private function refresh(): void
    {
        $scores = HighScoreTable::load($this->difficulty);
        if ($this->entering && $this->newPlace !== null && $this->run !== null) {
            array_splice($scores, $this->newPlace, 0, [new HighScore($this->initialsBeingEntered(), $this->run->score, $this->run->credits)]);
        }

        $ranks = ['RANK'];
        $names = ['NAME'];
        $points = ['SCORE'];
        $credits = ['CREDITS'];
        for ($place = 0; $place < HighScoreTable::SIZE; $place++) {
            $entry = $scores[$place] ?? null;
            $ranks[] = self::ordinal($place + 1);
            $names[] = $entry?->initials ?? '---';
            $points[] = $entry === null ? '-' : number_format($entry->score);
            $credits[] = $entry === null ? '-' : (string) $entry->credits;
        }

        $this->setText($this->rankColumn, implode("\n", $ranks));
        $this->setText($this->nameColumn, implode("\n", $names));
        $this->setText($this->scoreColumn, implode("\n", $points));
        $this->setText($this->creditsColumn, implode("\n", $credits));
        $this->setText($this->promptLabel, match (true) {
            $this->entering => 'NEW HIGH SCORE!   ENTER YOUR INITIALS',
            $this->run !== null && $this->newPlace === null => 'YOUR SCORE   ' . number_format($this->run->score) . '   PRESS FIRE',
            default => 'PRESS FIRE',
        });
    }

    private function initials(): string
    {
        return implode('', array_map(static fn (int $letter): string => self::LETTERS[$letter], $this->letters));
    }

    /** The letters taken so far, the one being chosen blinking, and dots for the rest. */
    private function initialsBeingEntered(): string
    {
        $current = fmod($this->blinkTime, 0.5) < 0.3 ? self::LETTERS[$this->letter] : '_';
        return str_pad($this->initials() . $current, self::INITIALS, '.');
    }

    private function placeHighlight(): void
    {
        if ($this->rowHighlight === null) {
            return;
        }

        $this->rowHighlight->visible = $this->newPlace !== null;
        if ($this->newPlace === null) {
            return;
        }

        $rect = $this->rowHighlight->rectTransform;
        $this->highlightTop ??= $rect->anchoredPosition->y;
        $rect->anchoredPosition = new Vector2($rect->anchoredPosition->x, $this->highlightTop + $this->newPlace * $this->rowHeight);
    }

    private function setText(?Text $label, string $text): void
    {
        if ($label !== null && $label->text !== $text) {
            $label->text = $text;
        }
    }

    private static function ordinal(int $place): string
    {
        return $place . match (true) {
            $place % 100 >= 11 && $place % 100 <= 13 => 'TH',
            $place % 10 === 1 => 'ST',
            $place % 10 === 2 => 'ND',
            $place % 10 === 3 => 'RD',
            default => 'TH',
        };
    }
}
