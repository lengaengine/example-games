<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Settings\GameSettings;
use Blasters\Game\Scripts\Weapons\DamageKind;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Time;

/**
 * Keeps the score and the kill chain for one play.
 *
 * Kills within the chain window of each other raise the multiplier one step,
 * up to the maximum; when the window runs out the chain breaks and the
 * multiplier returns to 1.
 */
final class ScoreKeeper extends Behaviour
{
    #[Header("Chain")]
    #[Tooltip("Seconds a kill keeps the chain alive.")]
    #[Range(0.5, 5)]
    public float $chainWindow = 1.5;
    #[Range(1, 16)]
    public int $maxMultiplier = 8;
    #[Tooltip("Multiplier steps a charge-shot kill adds; other kills add one.")]
    #[Range(1, 4)]
    public int $chargeKillSteps = 2;

    /** Points scored in this play. */
    public int $score {
        get => $this->points;
    }

    /** What the next kill's points are multiplied by. */
    public int $multiplier {
        get => $this->chainMultiplier;
    }

    /** The longest chain in this play, for the Stage Clear tally. */
    public int $bestMultiplier {
        get => $this->bestChainMultiplier;
    }

    /** Enemies destroyed in this play. */
    public int $kills {
        get => $this->killCount;
    }

    /** Lives lost in this play, for the no-miss bonus. */
    public int $misses {
        get => $this->missCount;
    }

    /** Credits used in this play: the first one, then one for each continue. */
    public int $credits {
        get => $this->creditCount;
    }

    private int $points = 0;
    private int $chainMultiplier = 1;
    private int $bestChainMultiplier = 1;
    private int $killCount = 0;
    private int $missCount = 0;
    private int $creditCount = 1;
    private float $chainTimeLeft = 0.0;
    private float $difficultyMultiplier = 1.0;

    public function start(): void
    {
        $this->difficultyMultiplier = GameSettings::getDifficulty()->tier()->scoreMultiplier;
    }


    public function onEnable(): void
    {
        $this->onEvent(EnemyDestroyed::EVENT, $this->recordKill(...));
        $this->onEvent(PlayerLifeLost::EVENT, function (PlayerLifeLost $loss): void {
            $this->missCount++;
            $this->breakChain();
        });
        // Continuing costs the score, as in an arcade; kills, misses and the best chain stay for the tally.
        $this->onEvent(PlayerContinued::EVENT, function (PlayerContinued $continue): void {
            $this->points = 0;
            $this->creditCount++;
            $this->breakChain();
        });
    }

    public function update(): void
    {
        if ($this->chainTimeLeft <= 0.0) {
            return;
        }

        $this->chainTimeLeft -= Time::deltaTime();
        if ($this->chainTimeLeft <= 0.0) {
            $this->breakChain();
        }
    }

    /** Ends the chain at once, for example when the player loses a life. */
    public function breakChain(): void
    {
        $this->chainMultiplier = 1;
        $this->chainTimeLeft = 0.0;
    }

    /** Adds points that the chain multiplier does not affect, such as a Stage Clear bonus. */
    public function addBonus(int $points): void
    {
        $this->points += max(0, $points);
    }

    private function recordKill(EnemyDestroyed $kill): void
    {
        $this->points += (int) round($kill->scoreValue * $this->chainMultiplier * $this->difficultyMultiplier);
        $this->killCount++;
        $this->bestChainMultiplier = max($this->bestChainMultiplier, $this->chainMultiplier);
        $steps = $kill->kind === DamageKind::ChargeShot ? $this->chargeKillSteps : 1;
        $this->chainMultiplier = min($this->maxMultiplier, $this->chainMultiplier + $steps);
        $this->chainTimeLeft = $this->chainWindow;
    }
}
