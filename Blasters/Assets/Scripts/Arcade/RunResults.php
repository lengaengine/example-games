<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Settings\GameSettings;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\SceneManagement\SceneManager;

/**
 * When the play is over, takes the score to the high score screen.
 *
 * Put it on the object that holds the {@see ScoreKeeper}.
 */
final class RunResults extends Behaviour
{
    public string $resultsScene = 'HighScores';

    private ?ScoreKeeper $scoreKeeper = null;

    public function start(): void
    {
        $this->scoreKeeper = $this->gameObject->getComponent(ScoreKeeper::class);
    }

    public function onEnable(): void
    {
        $this->onEvent(RunEnded::EVENT, function (): void {
            FinishedRun::record(new FinishedRun(
                $this->scoreKeeper?->score ?? 0,
                $this->scoreKeeper?->credits ?? 1,
                GameSettings::getDifficulty(),
            ));
            SceneManager::loadScene($this->resultsScene);
        });
    }
}
