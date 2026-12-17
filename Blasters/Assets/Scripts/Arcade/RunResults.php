<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Level\StageDirector;
use Blasters\Game\Scripts\Player\PlayerLives;
use Blasters\Game\Scripts\Settings\GameSettings;
use Blasters\Game\Scripts\Weapons\Gun;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\RequireComponent;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\SceneManagement\SceneManager;
use LogicException;

/**
 * Carries the run from stage to stage. When a stage is cleared and the
 * {@see StageDirector} names a next stage, the score, credits, lives and
 * Blaster level go on to that stage's scene. Otherwise the run is over, and
 * its score and the stage reached go to the high score screen, by way of the
 * ending when the final stage was cleared.
 *
 * Put it on the object that holds the {@see ScoreKeeper} and the
 * {@see StageDirector}, and assign the ship's lives and Blaster.
 */
#[RequireComponent(ScoreKeeper::class, StageDirector::class)]
final class RunResults extends Behaviour
{
    #[Header("Ship")]
    #[Tooltip("The ship's lives, carried to the next stage.")]
    public ?PlayerLives $playerLives = null;
    #[Tooltip("The ship's Blaster, whose power level carries to the next stage.")]
    public ?Gun $gun = null;

    #[Header("Afterwards")]
    #[Tooltip("Scene that shows the score when the run is over.")]
    public string $resultsScene = 'HighScores';
    #[Tooltip("Scene that plays after the final stage is cleared, before the score. It goes on to the score itself.")]
    public string $endingScene = 'Ending';

    /** Lives the ship holds beyond the one in play. */
    public int $livesInStock {
        get => max(0, $this->ship()->lives - 1);
    }

    private ?ScoreKeeper $scoreKeeper = null;
    private ?StageDirector $stageDirector = null;

    public function start(): void
    {
        $this->scoreKeeper = $this->gameObject->getComponent(ScoreKeeper::class);
        $this->stageDirector = $this->gameObject->getComponent(StageDirector::class);

        $run = CarriedRun::take();
        if ($run !== null) {
            $this->resume($run);
        }
    }

    public function onEnable(): void
    {
        $this->onEvent(GameEventType::StageEnded->value, function (StageEnded $ended): void {
            $director = $this->director();
            if ($ended->cleared && !$director->finalStage && $director->nextStageScene !== '') {
                CarriedRun::carry($this->carried());
                SceneManager::loadScene($director->nextStageScene);

                return;
            }

            $allClear = $ended->cleared && $director->finalStage;
            FinishedRun::record(new FinishedRun(
                $this->scoreKeeper?->score ?? 0,
                $this->scoreKeeper?->credits ?? 1,
                GameSettings::getDifficulty(),
                new StageReached($director->stageNumber, $allClear),
            ));
            SceneManager::loadScene($allClear && $this->endingScene !== '' ? $this->endingScene : $this->resultsScene);
        });
    }

    private function carried(): CarriedRun
    {
        $scoreKeeper = $this->keeper();

        return new CarriedRun(
            $scoreKeeper->score,
            $scoreKeeper->credits,
            $scoreKeeper->nextExtraLifeAt,
            $this->ship()->lives,
            $this->blaster()->level,
        );
    }

    /** Continues the run carried in from the previous stage. */
    private function resume(CarriedRun $run): void
    {
        $this->keeper()->resumeRun($run->score, $run->credits, $run->nextExtraLifeAt);
        $this->ship()->lives = $run->lives;
        $this->blaster()->level = $run->blasterLevel;
    }

    private function keeper(): ScoreKeeper
    {
        return $this->scoreKeeper
            ?? throw new LogicException('RunResults needs a ScoreKeeper on the same object.');
    }

    private function director(): StageDirector
    {
        return $this->stageDirector
            ?? throw new LogicException('RunResults needs a StageDirector on the same object.');
    }

    private function ship(): PlayerLives
    {
        return $this->playerLives
            ?? throw new LogicException("{$this->gameObject->name}: assign the ship's PlayerLives to RunResults in the Inspector.");
    }

    private function blaster(): Gun
    {
        return $this->gun
            ?? throw new LogicException("{$this->gameObject->name}: assign the ship's Gun to RunResults in the Inspector.");
    }
}
