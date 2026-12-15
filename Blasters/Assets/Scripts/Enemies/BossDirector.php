<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Blasters\Game\Scripts\Arcade\BossApproaching;
use Blasters\Game\Scripts\Arcade\BossDefeated;
use Blasters\Game\Scripts\Arcade\BossHealthChanged;
use Blasters\Game\Scripts\Arcade\EnemyFireCleared;
use Blasters\Game\Scripts\Motion\Station;
use Generator;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\ListOf;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Random;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Core\WaitForSeconds;
use Lenga\Engine\Core\WaitForSecondsRealtime;

/**
 * Runs a boss fight: it fires each phase's volleys in turn, moves to the next
 * phase as the boss's health falls, and plays the boss's destruction.
 *
 * Put it on the boss with an {@see Enemy} (Remove On Defeat off, flight
 * pattern None) and, usually, a {@see Station}. Firing starts when the
 * Station reaches its holding position.
 */
final class BossDirector extends Behaviour
{
    #[Header("Fight")]
    #[Tooltip("The bullet used by volleys that do not name their own.")]
    public ?GameObject $bullet = null;
    /** @var array<int, BossPhase> */
    #[ListOf(BossPhase::class)]
    public array $phases = [];
    /** @var array<int, Volley> */
    #[ListOf(Volley::class)]
    public array $volleys = [];
    public string $playerTag = 'Player';
    #[Tooltip("Sounds the boss warning and plays the boss music as it enters. Turn it off for a boss that arrives unannounced.")]
    public bool $announced = true;
    #[Tooltip("World X where the warning sounds as the boss comes into view, for a boss carried in by the scenery. A boss that enters further left is announced as it appears.")]
    public float $announceX = 11.0;

    #[Header("Destruction")]
    #[Tooltip("Seconds from the final hit until the boss is gone.")]
    public float $destructionTime = 2.5;
    #[Tooltip("Game speed during the hit-stop on the final hit.")]
    public float $hitStopScale = 0.15;
    #[Tooltip("Real seconds the hit-stop lasts.")]
    public float $hitStopTime = 0.3;
    #[Tooltip("An explosion prefab placed at random points on the hull while it breaks up.")]
    public ?GameObject $explosion = null;
    #[Tooltip("Explosions during the break-up.")]
    public int $explosionCount = 8;
    #[Tooltip("World units from the centre that explosions may appear.")]
    public ?Vector2 $explosionArea = null;

    /** The phase being fought, counting from 1; 0 before the fight starts and after the boss is destroyed. */
    public int $phaseNumber {
        get => $this->fighting ? $this->phaseIndex + 1 : 0;
    }

    private ?Enemy $enemy = null;
    private ?GameObject $player = null;
    private int $phaseIndex = -1;
    private int $fightGeneration = 0;
    private ?int $shownHealth = null;
    private bool $fighting = false;
    private bool $hasAnnounced = false;

    public function start(): void
    {
        $this->enemy = $this->gameObject->getComponent(Enemy::class);
        $this->announceWhenInView();
        $this->player = GameObject::findWithTag($this->playerTag);
        usort($this->phases, static fn (BossPhase $a, BossPhase $b): int => $b->healthShare <=> $a->healthShare);

        $this->enemy?->onDefeated->add(fn () => $this->startCoroutine($this->breakUp()));

        $station = $this->gameObject->getComponent(Station::class);
        if ($station !== null) {
            $station->onArrived->add($this->engage(...));
        } else {
            $this->engage();
        }
    }

    public function update(): void
    {
        $this->announceWhenInView();
        if (!$this->fighting || $this->enemy === null || $this->enemy->isDefeated) {
            return;
        }

        $health = $this->enemy->health;
        if ($health === $this->shownHealth) {
            return;
        }

        $this->shownHealth = $health;
        $share = $this->healthShare();
        $this->reportHealth($share);

        $phase = $this->phaseFor($share);
        if ($phase > $this->phaseIndex) {
            $this->enterPhase($phase);
        }
    }

    private function announceWhenInView(): void
    {
        if (!$this->announced || $this->hasAnnounced || $this->transform->position->x > $this->announceX) {
            return;
        }

        $this->hasAnnounced = true;
        $this->emitEvent(BossApproaching::EVENT, new BossApproaching());
    }

    private function engage(): void
    {
        if ($this->fighting) {
            return;
        }

        $this->fighting = true;
        $this->shownHealth = $this->enemy?->health;
        $share = $this->healthShare();
        $this->reportHealth($share);
        $this->enterPhase(max(0, $this->phaseFor($share)));
    }

    private function enterPhase(int $phase): void
    {
        $isFirst = $this->phaseIndex < 0;
        $this->phaseIndex = $phase;
        $this->fightGeneration++;
        if (!$isFirst) {
            $this->emitEvent(EnemyFireCleared::EVENT, new EnemyFireCleared(leavesScore: true));
        }

        $lull = $this->phases[$phase]->lull ?? 0.0;
        $this->startCoroutine($this->fight($this->fightGeneration, $phase + 1, $lull));
    }

    private function fight(int $generation, int $phaseNumber, float $lull): Generator
    {
        if ($lull > 0.0) {
            yield new WaitForSeconds($lull);
        }

        $volleys = array_values(array_filter($this->volleys, static fn (Volley $volley): bool => $volley->phase === $phaseNumber));
        if ($volleys === []) {
            return;
        }

        $fireIntervalScale = EnemyFire::tier()->fireIntervalScale;
        while ($generation === $this->fightGeneration) {
            foreach ($volleys as $volley) {
                for ($burst = 0; $burst < max(1, $volley->bursts); $burst++) {
                    if ($generation !== $this->fightGeneration) {
                        return;
                    }

                    $this->fire($volley);
                    if ($burst < $volley->bursts - 1) {
                        yield new WaitForSeconds($volley->burstInterval * $fireIntervalScale);
                    }
                }

                yield new WaitForSeconds(max(0.05, $volley->restAfter * $fireIntervalScale));
            }
        }
    }

    private function fire(Volley $volley): void
    {
        $bullet = $volley->bullet ?? $this->bullet;
        if ($bullet === null) {
            return;
        }

        $centre = $this->transform->position;
        $origin = new Vector3(
            $centre->x + ($volley->offset->x ?? 0.0),
            $centre->y + ($volley->offset->y ?? 0.0),
            0.0
        );

        $baseAngle = deg2rad($volley->directionDegrees);
        // Harder difficulties turn some volleys with a set direction towards the ship.
        $aimed = $volley->aimed || Random::rangeFloat(0.0, 1.0) < EnemyFire::tier()->aimedShare;
        if ($aimed && $this->player !== null && $this->player->activeInHierarchy) {
            $target = $this->player->transform->position;
            $baseAngle = atan2($target->y - $origin->y, $target->x - $origin->x);
        }

        EnemyFire::fan($bullet, $origin, EnemyFire::burstSize($volley->count), $baseAngle, deg2rad($volley->spreadDegrees));
    }

    private function breakUp(): Generator
    {
        $this->fighting = false;
        $this->fightGeneration++;
        $this->reportHealth(0.0);
        $this->emitEvent(EnemyFireCleared::EVENT, new EnemyFireCleared(leavesScore: true));

        $normalScale = Time::timeScale();
        Time::setTimeScale($this->hitStopScale);
        yield new WaitForSecondsRealtime($this->hitStopTime);
        Time::setTimeScale($normalScale);

        $count = max(0, $this->explosionCount);
        $interval = $count > 0 ? $this->destructionTime / $count : $this->destructionTime;
        for ($blast = 0; $blast < $count; $blast++) {
            $this->placeExplosion();
            yield new WaitForSeconds($interval);
        }

        if ($count === 0) {
            yield new WaitForSeconds($this->destructionTime);
        }

        $this->emitEvent(EnemyFireCleared::EVENT, new EnemyFireCleared(leavesScore: true));
        $this->emitEvent(BossDefeated::EVENT, new BossDefeated());
        $this->gameObject->destroy();
    }

    private function placeExplosion(): void
    {
        if ($this->explosion === null) {
            return;
        }

        $area = $this->explosionArea ?? new Vector2(1.5, 1.0);
        $centre = $this->transform->position;
        GameObject::instantiate($this->explosion, new Vector3(
            $centre->x + Random::rangeFloat(-$area->x, $area->x),
            $centre->y + Random::rangeFloat(-$area->y, $area->y),
            0.0
        ));
    }

    private function healthShare(): float
    {
        if ($this->enemy === null) {
            return 0.0;
        }

        return max(0.0, $this->enemy->health / $this->enemy->startingHealth);
    }

    private function phaseFor(float $share): int
    {
        $phase = 0;
        foreach ($this->phases as $index => $candidate) {
            if ($share <= $candidate->healthShare) {
                $phase = $index;
            }
        }

        return $phase;
    }

    private function reportHealth(float $share): void
    {
        $later = array_slice($this->phases, 1);
        $this->emitEvent(BossHealthChanged::EVENT, new BossHealthChanged(
            $share,
            array_map(static fn (BossPhase $phase): float => $phase->healthShare, $later)
        ));
    }
}
