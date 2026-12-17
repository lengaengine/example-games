<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Player\PlayerLives;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\RequireComponent;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Input;
use Lenga\Engine\Core\Time;
use Lenga\Engine\UI\Text;
use Lenga\Engine\UI\UIElement;

/**
 * When the last life goes, pauses play and counts down from ten. Pressing
 * Fire before it reaches zero continues with full lives and the score reset;
 * otherwise, or once every continue is used, GAME OVER shows with the final
 * score and {@see StageEnded} is sent.
 *
 * Continues are counted for the whole run, across stages: the
 * {@see ScoreKeeper} holds the credits used, which carry from stage to stage.
 *
 * Put it on the object that holds the {@see ScoreKeeper}.
 */
#[RequireComponent(ScoreKeeper::class)]
final class ContinueCountdown extends Behaviour
{
    #[Header("Panel")]
    #[Tooltip("The panel that holds the countdown and GAME OVER. Hidden during play.")]
    public ?UIElement $panel = null;
    #[Tooltip("Shows CONTINUE? or GAME OVER.")]
    public ?Text $headingLabel = null;
    #[Tooltip("Shows the countdown number, or the final score at GAME OVER.")]
    public ?Text $countLabel = null;
    #[Tooltip("The line under the number: PRESS FIRE, or FINAL SCORE at GAME OVER.")]
    public ?Text $promptLabel = null;

    #[Header("Timing")]
    #[Tooltip("Seconds after the ship is lost before the countdown appears.")]
    public float $delay = 1.0;
    #[Tooltip("The number the countdown starts from; it lasts this many seconds.")]
    #[Range(3, 20)]
    public int $countFrom = 10;
    #[Tooltip("Seconds GAME OVER shows before the play ends.")]
    public float $gameOverTime = 3.0;

    #[Header("Rules")]
    #[Tooltip("Continues allowed in one run, across all its stages.")]
    #[Range(0, 9)]
    public int $continues = 3;

    #[Header("Player")]
    #[Tooltip("The player's lives, which a continue refills.")]
    public ?PlayerLives $playerLives = null;
    public string $fireButton = 'Fire';

    private ContinuePhase $phase = ContinuePhase::Playing;
    private float $phaseTimeLeft = 0.0;
    private int $shownCount = -1;
    private ?ScoreKeeper $scoreKeeper = null;

    public function start(): void
    {
        $this->scoreKeeper = $this->gameObject->getComponent(ScoreKeeper::class);
        $this->hidePanel();
    }

    public function onEnable(): void
    {
        $this->onEvent(GameEventType::PlayerLifeLost->value, function (PlayerLifeLost $loss): void {
            if ($loss->isGameOver && $this->phase === ContinuePhase::Playing) {
                $this->phase = ContinuePhase::Waiting;
                $this->phaseTimeLeft = $this->delay;
            }
        });
    }

    public function update(): void
    {
        if ($this->phase === ContinuePhase::Playing) {
            return;
        }

        // The countdown runs while gameplay is paused, so it follows real time.
        $this->phaseTimeLeft -= Time::unscaledDeltaTime();

        match ($this->phase) {
            ContinuePhase::Waiting => $this->waitForCountdown(),
            ContinuePhase::Counting => $this->countDown(),
            ContinuePhase::GameOver => $this->waitForEnd(),
        };
    }

    private function waitForCountdown(): void
    {
        if ($this->phaseTimeLeft > 0.0) {
            return;
        }

        Time::pauseGameplay();
        if ($this->continuesUsed() >= $this->continues) {
            $this->showGameOver();
            return;
        }

        $this->phase = ContinuePhase::Counting;
        $this->phaseTimeLeft = (float) $this->countFrom;
        $this->shownCount = -1;
    }

    private function countDown(): void
    {
        if (Input::getButtonDown($this->fireButton)) {
            $this->continuePlay();
            return;
        }

        if ($this->phaseTimeLeft <= 0.0) {
            $this->showGameOver();
            return;
        }

        // Shows countFrom down to 1, one number a second, so the countdown lasts countFrom seconds.
        $count = (int) ceil($this->phaseTimeLeft);
        if ($count !== $this->shownCount) {
            $this->shownCount = $count;
            $this->showPanel('CONTINUE?', (string) $count, 'PRESS FIRE');
        }
    }

    private function waitForEnd(): void
    {
        if ($this->phaseTimeLeft > 0.0) {
            return;
        }

        $this->phase = ContinuePhase::Playing;
        Time::resumeGameplay();
        $this->emitEvent(GameEventType::StageEnded->value, new StageEnded(cleared: false));
    }

    private function showGameOver(): void
    {
        $this->phase = ContinuePhase::GameOver;
        $this->phaseTimeLeft = $this->gameOverTime;
        $this->showPanel('GAME OVER', number_format($this->scoreKeeper?->score ?? 0), 'FINAL SCORE');
    }

    /** Continues taken so far in the run: every credit after the first. */
    private function continuesUsed(): int
    {
        return ($this->scoreKeeper?->credits ?? 1) - 1;
    }

    private function continuePlay(): void
    {
        $this->phase = ContinuePhase::Playing;
        $this->hidePanel();
        Time::resumeGameplay();
        $this->playerLives?->continuePlay();
    }

    private function showPanel(string $heading, string $count, string $prompt): void
    {
        self::write($this->headingLabel, $heading);
        self::write($this->countLabel, $count);
        self::write($this->promptLabel, $prompt);
        if ($this->panel !== null) {
            $this->panel->visible = true;
        }
    }

    private function hidePanel(): void
    {
        if ($this->panel !== null) {
            $this->panel->visible = false;
        }
    }

    private static function write(?Text $label, string $text): void
    {
        if ($label !== null) {
            $label->text = $text;
        }
    }
}
