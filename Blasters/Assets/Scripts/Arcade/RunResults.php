<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Level\StageDirector;
use Blasters\Game\Scripts\Settings\GameSettings;
use Lenga\Engine\Attributes\RequireComponent;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\SceneManagement\SceneManager;
use LogicException;

/**
 * When the play is over, takes the score and the stage reached to the high
 * score screen.
 *
 * Put it on the object that holds the {@see ScoreKeeper} and the
 * {@see StageDirector}.
 */
#[RequireComponent(ScoreKeeper::class, StageDirector::class)]
final class RunResults extends Behaviour
{
    public string $resultsScene = 'HighScores';

    private ?ScoreKeeper $scoreKeeper = null;
    private ?StageDirector $stageDirector = null;

    public function start(): void
    {
        $this->scoreKeeper = $this->gameObject->getComponent(ScoreKeeper::class);
        $this->stageDirector = $this->gameObject->getComponent(StageDirector::class);
    }

    public function onEnable(): void
    {
        $this->onEvent(RunEnded::EVENT, function (RunEnded $ended): void {
            FinishedRun::record(new FinishedRun(
                $this->scoreKeeper?->score ?? 0,
                $this->scoreKeeper?->credits ?? 1,
                GameSettings::getDifficulty(),
                $this->stageReached($ended),
            ));
            SceneManager::loadScene($this->resultsScene);
        });
    }

    private function stageReached(RunEnded $ended): StageReached
    {
        $director = $this->stageDirector
            ?? throw new LogicException('RunResults needs a StageDirector on the same object.');

        return new StageReached($director->stageNumber, $ended->stageCleared && $director->finalStage);
    }
}
