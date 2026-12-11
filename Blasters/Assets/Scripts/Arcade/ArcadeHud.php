<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Player\PlayerLives;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\SceneManagement\Scene;
use Lenga\Engine\UI\Text;

/**
 * Shows the score, the chain multiplier and the lives left on the HUD canvas.
 *
 * Put it on the object that holds the {@see ScoreKeeper}. Labels are only
 * rewritten when their value changes.
 */
final class ArcadeHud extends Behaviour
{
    #[Header("Labels")]
    public string $canvasName = 'HUD';
    public string $scoreLabelName = 'Score Label';
    public string $multiplierLabelName = 'Multiplier Label';
    public string $livesLabelName = 'Lives Label';

    #[Header("Player")]
    #[Tooltip("Tag of the object that holds PlayerLives.")]
    public string $playerTag = 'Player';

    private ?ScoreKeeper $scoreKeeper = null;
    private ?PlayerLives $playerLives = null;
    private ?Text $scoreLabel = null;
    private ?Text $multiplierLabel = null;
    private ?Text $livesLabel = null;
    private ?int $shownScore = null;
    private ?int $shownMultiplier = null;
    private ?int $shownLives = null;

    public function start(): void
    {
        $this->scoreKeeper = $this->gameObject->getComponent(ScoreKeeper::class);
        $this->playerLives = GameObject::findWithTag($this->playerTag)?->getComponent(PlayerLives::class);

        $canvas = Scene::getActive()?->findCanvas($this->canvasName);
        $this->scoreLabel = $canvas?->findTextByName($this->scoreLabelName);
        $this->multiplierLabel = $canvas?->findTextByName($this->multiplierLabelName);
        $this->livesLabel = $canvas?->findTextByName($this->livesLabelName);

        $this->showLives($this->playerLives?->lives ?? 0);
    }

    public function onEnable(): void
    {
        $this->onEvent(PlayerLifeLost::EVENT, fn (PlayerLifeLost $loss) => $this->showLives($loss->livesLeft));
        $this->onEvent(PlayerContinued::EVENT, fn (PlayerContinued $continue) => $this->showLives($continue->lives));
    }

    public function update(): void
    {
        if ($this->scoreKeeper === null) {
            return;
        }

        $score = $this->scoreKeeper->score;
        if ($score !== $this->shownScore && $this->scoreLabel !== null) {
            $this->scoreLabel->text = 'SCORE ' . number_format($score);
            $this->shownScore = $score;
        }

        $multiplier = $this->scoreKeeper->multiplier;
        if ($multiplier !== $this->shownMultiplier && $this->multiplierLabel !== null) {
            $this->multiplierLabel->text = 'x' . $multiplier;
            $this->shownMultiplier = $multiplier;
        }
    }

    private function showLives(int $lives): void
    {
        if ($lives === $this->shownLives || $this->livesLabel === null) {
            return;
        }

        $this->livesLabel->text = 'LIVES ' . $lives;
        $this->shownLives = $lives;
    }
}
