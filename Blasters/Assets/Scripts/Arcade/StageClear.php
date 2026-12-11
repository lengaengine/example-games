<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Player\PlayerLives;
use Generator;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\WaitForSeconds;
use Lenga\Engine\SceneManagement\Scene;
use Lenga\Engine\SceneManagement\SceneManager;
use Lenga\Engine\UI\Text;

/**
 * Shows the Stage Clear tally once the stage's boss is destroyed: enemies
 * destroyed, the best chain and a bonus for each life left, which is added
 * to the score.
 *
 * Put it on the object that holds the {@see ScoreKeeper}. Add two Text
 * elements to the HUD canvas, named below; they stay hidden until the tally.
 */
final class StageClear extends Behaviour
{
    #[Header("Labels")]
    public string $canvasName = 'HUD';
    public string $titleLabelName = 'Stage Clear Label';
    public string $tallyLabelName = 'Tally Label';

    #[Header("Tally")]
    #[Tooltip("Seconds after the boss is destroyed before the tally appears.")]
    public float $delay = 1.5;
    #[Tooltip("Seconds between the lines of the tally.")]
    public float $lineInterval = 0.6;
    #[Tooltip("Points for each life left.")]
    public int $lifeBonus = 5000;
    #[Tooltip("Tag of the object that holds PlayerLives.")]
    public string $playerTag = 'Player';

    #[Header("Afterwards")]
    #[Tooltip("Seconds the total shows before the title screen.")]
    public float $returnDelay = 4.0;
    public string $titleScene = 'Title';

    private ?ScoreKeeper $scoreKeeper = null;
    private ?Text $titleLabel = null;
    private ?Text $tallyLabel = null;
    private bool $shown = false;

    public function start(): void
    {
        $this->scoreKeeper = $this->gameObject->getComponent(ScoreKeeper::class);
        $canvas = Scene::getActive()?->findCanvas($this->canvasName);
        $this->titleLabel = $canvas?->findTextByName($this->titleLabelName);
        $this->tallyLabel = $canvas?->findTextByName($this->tallyLabelName);
        $this->setLabelsVisible(false);
    }

    public function onEnable(): void
    {
        $this->onEvent(BossDefeated::EVENT, function (): void {
            if (!$this->shown) {
                $this->shown = true;
                $this->startCoroutine($this->tally());
            }
        });
    }

    private function tally(): Generator
    {
        yield new WaitForSeconds($this->delay);

        $lives = GameObject::findWithTag($this->playerTag)?->getComponent(PlayerLives::class)?->lives ?? 0;
        $bonus = max(0, $lives) * $this->lifeBonus;
        $lines = [];

        if ($this->titleLabel !== null) {
            $this->titleLabel->text = 'STAGE CLEAR';
        }
        $this->setLabelsVisible(true);
        $this->showLines($lines);

        foreach ([
            'ENEMIES DESTROYED   ' . number_format($this->scoreKeeper?->kills ?? 0),
            'BEST CHAIN   x' . ($this->scoreKeeper?->bestMultiplier ?? 1),
            'LIVES BONUS   ' . $lives . ' x ' . number_format($this->lifeBonus) . ' = ' . number_format($bonus),
        ] as $line) {
            yield new WaitForSeconds($this->lineInterval);
            $lines[] = $line;
            $this->showLines($lines);
        }

        $this->scoreKeeper?->addBonus($bonus);
        yield new WaitForSeconds($this->lineInterval);
        $lines[] = '';
        $lines[] = 'TOTAL   ' . number_format($this->scoreKeeper?->score ?? 0);
        $this->showLines($lines);

        yield new WaitForSeconds($this->returnDelay);
        SceneManager::loadScene($this->titleScene);
    }

    /** @param list<string> $lines */
    private function showLines(array $lines): void
    {
        if ($this->tallyLabel !== null) {
            $this->tallyLabel->text = implode("\n", $lines);
        }
    }

    private function setLabelsVisible(bool $visible): void
    {
        if ($this->titleLabel !== null) {
            $this->titleLabel->visible = $visible;
        }
        if ($this->tallyLabel !== null) {
            $this->tallyLabel->visible = $visible;
        }
    }
}
