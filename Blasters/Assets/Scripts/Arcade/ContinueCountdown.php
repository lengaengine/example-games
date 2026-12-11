<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Player\PlayerLives;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Input;
use Lenga\Engine\Core\Time;
use Lenga\Engine\SceneManagement\Scene;
use Lenga\Engine\SceneManagement\SceneManager;
use Lenga\Engine\UI\Text;

/**
 * When the last life goes, pauses play and counts down from ten. Pressing
 * Fire before it reaches zero continues with full lives and the score reset;
 * otherwise, or once every continue is used, GAME OVER shows and the game
 * returns to the title screen.
 */
final class ContinueCountdown extends Behaviour
{
    #[Header("Labels")]
    public string $canvasName = 'HUD';
    public string $continueLabelName = 'Continue Label';

    #[Header("Timing")]
    #[Tooltip("Seconds after the ship is lost before the countdown appears.")]
    public float $delay = 1.0;
    #[Tooltip("The number the countdown starts from; it lasts this many seconds.")]
    #[Range(3, 20)]
    public int $countFrom = 10;
    #[Tooltip("Seconds GAME OVER shows before the title screen.")]
    public float $gameOverTime = 3.0;

    #[Header("Rules")]
    #[Tooltip("Continues allowed in one play.")]
    #[Range(0, 9)]
    public int $continues = 3;

    #[Header("Scenes")]
    public string $titleScene = 'Title';

    #[Header("Player")]
    public string $playerTag = 'Player';
    public string $fireButton = 'Fire';

    private ?Text $label = null;
    private ?PlayerLives $playerLives = null;
    private ContinuePhase $phase = ContinuePhase::Playing;
    private float $phaseTimeLeft = 0.0;
    private int $shownCount = -1;
    private int $continuesUsed = 0;

    public function start(): void
    {
        $this->label = Scene::getActive()?->findCanvas($this->canvasName)?->findTextByName($this->continueLabelName);
        $this->playerLives = GameObject::findWithTag($this->playerTag)?->getComponent(PlayerLives::class);
        $this->showText(null);
    }

    public function onEnable(): void
    {
        $this->onEvent(PlayerLifeLost::EVENT, function (PlayerLifeLost $loss): void {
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
            ContinuePhase::GameOver => $this->waitForTitle(),
        };
    }

    private function waitForCountdown(): void
    {
        if ($this->phaseTimeLeft > 0.0) {
            return;
        }

        Time::pauseGameplay();
        if ($this->continuesUsed >= $this->continues) {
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
            $this->showText("CONTINUE?\n" . $count . "\nPRESS FIRE");
        }
    }

    private function waitForTitle(): void
    {
        if ($this->phaseTimeLeft > 0.0) {
            return;
        }

        $this->phase = ContinuePhase::Playing;
        Time::resumeGameplay();
        SceneManager::loadScene($this->titleScene);
    }

    private function showGameOver(): void
    {
        $this->phase = ContinuePhase::GameOver;
        $this->phaseTimeLeft = $this->gameOverTime;
        $this->showText('GAME OVER');
    }

    private function continuePlay(): void
    {
        $this->continuesUsed++;
        $this->phase = ContinuePhase::Playing;
        $this->showText(null);
        Time::resumeGameplay();
        $this->playerLives?->continuePlay();
    }

    private function showText(?string $text): void
    {
        if ($this->label === null) {
            return;
        }

        $this->label->visible = $text !== null;
        if ($text !== null) {
            $this->label->text = $text;
        }
    }
}
