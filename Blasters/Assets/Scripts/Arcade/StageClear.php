<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Level\StageDirector;
use Generator;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\WaitForSeconds;
use Lenga\Engine\UI\Text;
use Lenga\Engine\UI\UIElement;

/**
 * Shows the Stage Clear tally once the stage's boss is destroyed: enemies
 * destroyed, the best chain and the no-miss bonus, which is added to the
 * score only when no life was lost. After the final stage an ALL CLEAR
 * section follows: a bonus for each life in stock and the credits used, with
 * ONE CREDIT CLEAR when the run never continued.
 *
 * Put it on the object that holds the {@see ScoreKeeper}. On the HUD canvas,
 * add a panel holding a heading Text and two tally Texts: one for the line
 * names and one, right-aligned, for their values. Assign them in the
 * Inspector. The panel stays hidden until the tally.
 * Once the total has shown it sends {@see StageEnded}.
 */
final class StageClear extends Behaviour
{
    #[Header("Panel")]
    #[Tooltip("Holds the heading and the tally; shown when the tally starts.")]
    public ?UIElement $panel = null;
    public ?Text $titleLabel = null;
    #[Tooltip("Text for the names of the tally lines.")]
    public ?Text $tallyLabel = null;
    #[Tooltip("Text for the values of the tally lines, one per name.")]
    public ?Text $tallyValuesLabel = null;

    #[Header("Tally")]
    #[Tooltip("Seconds after the boss is destroyed before the tally appears.")]
    public float $delay = 1.5;
    #[Tooltip("Seconds between the lines of the tally.")]
    public float $lineInterval = 0.6;
    #[Tooltip("Points for clearing the stage without losing a life.")]
    public int $noMissBonus = 20000;

    #[Header("All clear")]
    #[Tooltip("After the final stage: points for each life held beyond the one in play.")]
    public int $lifeInStockBonus = 30000;

    #[Header("Afterwards")]
    #[Tooltip("Seconds the total shows before the next stage or the high score screen.")]
    public float $returnDelay = 4.0;

    private ?ScoreKeeper $scoreKeeper = null;
    private ?StageDirector $stageDirector = null;
    private ?RunResults $runResults = null;
    private bool $shown = false;

    public function start(): void
    {
        $this->scoreKeeper = $this->gameObject->getComponent(ScoreKeeper::class);
        $this->stageDirector = $this->gameObject->getComponent(StageDirector::class);
        $this->runResults = $this->gameObject->getComponent(RunResults::class);
        $this->setPanelVisible(false);
    }

    public function onEnable(): void
    {
        $this->onEvent(GameEventType::BossDefeated->value, function (): void {
            if (!$this->shown) {
                $this->shown = true;
                $this->startCoroutine($this->tally());
            }
        });
    }

    private function tally(): Generator
    {
        yield new WaitForSeconds($this->delay);

        $bonus = ($this->scoreKeeper?->misses ?? 0) === 0 ? $this->noMissBonus : 0;
        $lines = [];

        if ($this->titleLabel !== null) {
            $this->titleLabel->text = 'STAGE CLEAR';
        }
        $this->setPanelVisible(true);
        $this->showLines($lines);

        foreach ([
            'ENEMIES DESTROYED' => number_format($this->scoreKeeper?->kills ?? 0),
            'BEST CHAIN' => 'x' . ($this->scoreKeeper?->bestMultiplier ?? 1),
            'NO-MISS BONUS' => number_format($bonus),
        ] as $name => $value) {
            yield new WaitForSeconds($this->lineInterval);
            $lines[$name] = $value;
            $this->showLines($lines);
        }

        $this->scoreKeeper?->addBonus($bonus);
        if ($this->stageDirector?->finalStage === true) {
            yield from $this->allClear($lines);
        }

        yield new WaitForSeconds($this->lineInterval);
        $lines[''] = '';
        $lines['TOTAL'] = number_format($this->scoreKeeper?->score ?? 0);
        $this->showLines($lines);

        yield new WaitForSeconds($this->returnDelay);
        $this->emitEvent(GameEventType::StageEnded->value, new StageEnded(cleared: true));
    }

    /**
     * Adds the ALL CLEAR section to the tally and its bonus to the score.
     *
     * @param array<string, string> $lines line names and their values so far, in order
     */
    private function allClear(array &$lines): Generator
    {
        $livesInStock = $this->runResults?->livesInStock ?? 0;
        $credits = $this->scoreKeeper?->credits ?? 1;
        $bonus = $livesInStock * $this->lifeInStockBonus;

        yield new WaitForSeconds($this->lineInterval);
        if ($this->titleLabel !== null) {
            $this->titleLabel->text = 'ALL CLEAR';
        }
        $lines[' '] = '';
        $lines['LIVES IN STOCK x' . $livesInStock] = number_format($bonus);
        $this->showLines($lines);

        yield new WaitForSeconds($this->lineInterval);
        $lines['CREDITS USED'] = (string) $credits;
        if ($credits === 1) {
            $lines['ONE CREDIT CLEAR'] = '';
        }
        $this->showLines($lines);
        $this->scoreKeeper?->addBonus($bonus);
    }

    /** @param array<string, string> $lines line names and their values, in order */
    private function showLines(array $lines): void
    {
        if ($this->tallyLabel !== null) {
            $this->tallyLabel->text = implode("\n", array_map(strval(...), array_keys($lines)));
        }
        if ($this->tallyValuesLabel !== null) {
            $this->tallyValuesLabel->text = implode("\n", $lines);
        }
    }

    private function setPanelVisible(bool $visible): void
    {
        if ($this->panel !== null) {
            $this->panel->visible = $visible;
        }
    }
}
