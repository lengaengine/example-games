<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Blasters\Game\Scripts\Arcade\BossApproaching;
use Blasters\Game\Scripts\Arcade\BossBreakingUp;
use Blasters\Game\Scripts\Arcade\BossDefeated;
use Blasters\Game\Scripts\Arcade\BossHealthChanged;
use Blasters\Game\Scripts\Arcade\BossPhaseBroken;
use Blasters\Game\Scripts\Arcade\EnemyFireCleared;
use Blasters\Game\Scripts\Motion\Station;
use Generator;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\ListOf;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Random;
use Lenga\Engine\Core\Signal;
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
 *
 * A boss with Guarded By Parts counts its guarding parts' health with its
 * own, including parts that join in a later phase: the health bar falls from
 * the first hit on a guard, and phases change as that whole pool falls.
 *
 * Parts can follow the phases: Phase Parts switch a part on or off as a
 * phase begins (see {@see PhasePart}), and {@see \Blasters\Game\Scripts\Effects\BreakAway} can shed
 * armour as a phase begins.
 *
 * Death Volleys fire once as the break-up begins, a last burst of bullets
 * while the boss explodes; what is left turns into score items at the end.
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
    /** @var array<int, PhasePart> */
    #[ListOf(PhasePart::class)]
    #[Tooltip("Parts present only in some phases. A part waits switched off until its first phase, and blows up when its last phase ends. A part that leaves on its own does not count towards the health bar.")]
    public array $phaseParts = [];
    public string $playerTag = 'Player';
    #[Tooltip("Sounds the boss warning and plays the boss music as it enters. Turn it off for a boss that arrives unannounced.")]
    public bool $announced = true;
    #[Tooltip("World X where the warning sounds as the boss comes into view, for a boss carried in by the scenery. A boss that enters further left is announced as it appears.")]
    public float $announceX = 11.0;

    #[Header("Phase change")]
    #[Tooltip("At each new phase the boss breaks: it takes no damage during the phase's lull, explosions go off on its hull, and the screen flashes and shakes.")]
    public bool $breaksBetweenPhases = false;
    #[Tooltip("Explosions on the hull as each new phase begins, when the boss breaks between phases.")]
    public int $phaseExplosionCount = 4;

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
    #[Tooltip("A larger blast at the boss's centre as the break-up ends. Empty for none.")]
    public ?GameObject $finalExplosion = null;
    /** @var array<int, Volley> */
    #[ListOf(Volley::class)]
    #[Tooltip("Volleys fired once each as the break-up begins, a last threat while it explodes. Their Phase is not used. The bullets left when the break-up ends turn into score items.")]
    public array $deathVolleys = [];

    /** Dispatched with the new phase number, counting from 1, each time a later phase begins. */
    public Signal $onPhaseChanged;

    /** The phase being fought, counting from 1; 0 before the fight starts and after the boss is destroyed. */
    public int $phaseNumber {
        get => $this->fighting ? $this->phaseIndex + 1 : 0;
    }

    private ?Enemy $enemy = null;
    private ?GameObject $player = null;
    private int $phaseIndex = -1;
    private int $fightGeneration = 0;
    private ?int $shownHealth = null;
    private int $startingPool = 1;
    private bool $fighting = false;
    private bool $hasAnnounced = false;

    public function awake(): void
    {
        $this->onPhaseChanged = $this->createSignal();
    }

    public function start(): void
    {
        $this->enemy = $this->gameObject->getComponent(Enemy::class);
        $this->showPartsFor(1, explode: false);
        $this->startingPool = max(1, array_sum(array_map(
            static fn (Enemy $member): int => $member->startingHealth,
            $this->poolMembers()
        )));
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

        $health = $this->poolHealth();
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
        $this->shownHealth = $this->poolHealth();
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
            if ($this->breaksBetweenPhases) {
                $this->breakForPhase();
            }
            $this->showPartsFor($phase + 1, explode: true);
            $this->onPhaseChanged->dispatch($phase + 1);
        }

        $lull = $this->phases[$phase]->lull ?? 0.0;
        $this->startCoroutine($this->fight($this->fightGeneration, $phase + 1, $lull));
    }

    /** Shields the boss and its parts for the lull and plays the break: explosions, a flash and a shake. */
    private function breakForPhase(): void
    {
        $this->setPoolShielded(true);
        for ($blast = 0; $blast < max(0, $this->phaseExplosionCount); $blast++) {
            $this->placeExplosion();
        }
        $this->emitEvent(BossPhaseBroken::EVENT, new BossPhaseBroken());
    }

    /** Switches on the phase parts that a phase brings, and blows up those it ends. */
    private function showPartsFor(int $phase, bool $explode): void
    {
        foreach ($this->phaseParts as $entry) {
            $part = $entry->part;
            if ($part === null) {
                continue;
            }

            $present = $entry->presentIn($phase);
            if ($part->activeSelf === $present) {
                continue;
            }

            if ($present || $phase < $entry->fromPhase) {
                $part->setActive($present);

                continue;
            }

            if ($explode && $this->explosion !== null) {
                GameObject::instantiate($this->explosion, $part->transform->position);
            }
            $part->destroy();
            $entry->part = null;
        }
    }

    private function setPoolShielded(bool $shielded): void
    {
        foreach ($this->poolMembers() as $member) {
            $member->isShielded = $shielded;
        }
    }

    private function fight(int $generation, int $phaseNumber, float $lull): Generator
    {
        if ($lull > 0.0) {
            yield new WaitForSeconds($lull);
        }

        if ($generation !== $this->fightGeneration) {
            return;
        }

        $this->setPoolShielded(false);
        $volleys = array_values(array_filter($this->volleys, static fn (Volley $volley): bool => $volley->phase === $phaseNumber));
        if ($volleys === []) {
            return;
        }

        $fireIntervalScale = EnemyFire::tier()->fireIntervalScale;
        while ($generation === $this->fightGeneration) {
            foreach ($volleys as $volley) {
                yield from $this->fireBursts($volley, fn (): bool => $generation === $this->fightGeneration);
                if ($generation !== $this->fightGeneration) {
                    return;
                }

                yield new WaitForSeconds(max(0.05, $volley->restAfter * $fireIntervalScale));
            }
        }
    }

    /**
     * Fires every burst of a volley while it may go on.
     *
     * @param callable(): bool $mayContinue
     */
    private function fireBursts(Volley $volley, callable $mayContinue): Generator
    {
        $fireIntervalScale = EnemyFire::tier()->fireIntervalScale;
        $aim = null;
        for ($burst = 0; $burst < max(1, $volley->bursts); $burst++) {
            if (!$mayContinue()) {
                return;
            }

            // A turning volley keeps its first burst's aim and turns from it; others aim afresh each burst.
            if ($aim === null || $volley->turnDegrees === 0.0) {
                $aim = $this->aimFor($volley);
            }
            $this->fire($volley, $aim + deg2rad($volley->turnDegrees * $burst));
            if ($burst < $volley->bursts - 1) {
                yield new WaitForSeconds($volley->burstInterval * $fireIntervalScale);
            }
        }
    }

    /** Fires the death volleys one after another while the boss breaks up. */
    private function deathBurst(): Generator
    {
        foreach ($this->deathVolleys as $volley) {
            yield from $this->fireBursts($volley, fn (): bool => $this->gameObject->activeInHierarchy);
        }
    }

    /** The centre angle of a volley's first burst, in radians. */
    private function aimFor(Volley $volley): float
    {
        $baseAngle = deg2rad($volley->directionDegrees);
        // Harder difficulties turn some volleys with a set direction towards the ship.
        $aimed = $volley->aimed || Random::rangeFloat(0.0, 1.0) < EnemyFire::tier()->aimedShare;
        if ($aimed && $this->player !== null && $this->player->activeInHierarchy) {
            $origin = $this->volleyOrigin($volley);
            $target = $this->player->transform->position;
            $baseAngle = atan2($target->y - $origin->y, $target->x - $origin->x);
        }

        return $baseAngle;
    }

    private function fire(Volley $volley, float $angle): void
    {
        $bullet = $volley->bullet ?? $this->bullet;
        if ($bullet === null) {
            return;
        }

        EnemyFire::fan($bullet, $this->volleyOrigin($volley), EnemyFire::burstSize($volley->count), $angle, deg2rad($volley->spreadDegrees));
    }

    private function volleyOrigin(Volley $volley): Vector3
    {
        $centre = $this->transform->position;

        return new Vector3(
            $centre->x + ($volley->offset->x ?? 0.0),
            $centre->y + ($volley->offset->y ?? 0.0),
            0.0
        );
    }

    private function breakUp(): Generator
    {
        $this->fighting = false;
        $this->fightGeneration++;
        $this->reportHealth(0.0);
        $this->emitEvent(EnemyFireCleared::EVENT, new EnemyFireCleared(leavesScore: true));
        $this->emitEvent(BossBreakingUp::EVENT, new BossBreakingUp());

        $normalScale = Time::timeScale();
        Time::setTimeScale($this->hitStopScale);
        yield new WaitForSecondsRealtime($this->hitStopTime);
        Time::setTimeScale($normalScale);

        if ($this->deathVolleys !== []) {
            $this->startCoroutine($this->deathBurst());
        }

        $count = max(0, $this->explosionCount);
        $interval = $count > 0 ? $this->destructionTime / $count : $this->destructionTime;
        for ($blast = 0; $blast < $count; $blast++) {
            $this->placeExplosion();
            yield new WaitForSeconds($interval);
        }

        if ($count === 0) {
            yield new WaitForSeconds($this->destructionTime);
        }

        if ($this->finalExplosion !== null) {
            GameObject::instantiate($this->finalExplosion, $this->transform->position);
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
        return $this->poolHealth() / $this->startingPool;
    }

    /** Health left in the boss and its guarding parts. */
    private function poolHealth(): int
    {
        return array_sum(array_map(static fn (Enemy $member): int => max(0, $member->health), $this->poolMembers()));
    }

    /**
     * The boss and, when its parts guard it, every part still to destroy,
     * including parts that join in a later phase. Parts that leave on their
     * own at a later phase are left out.
     *
     * @return list<Enemy>
     */
    private function poolMembers(): array
    {
        if ($this->enemy === null) {
            return [];
        }

        if (!$this->enemy->guardedByParts) {
            return [$this->enemy];
        }

        $leaving = [];
        foreach ($this->phaseParts as $entry) {
            if ($entry->part !== null && $entry->untilPhase > 0) {
                $leaving[$entry->part->getInstanceId()] = true;
            }
        }

        return [$this->enemy, ...array_values(array_filter(
            $this->enemy->parts,
            static fn (Enemy $part): bool => !isset($leaving[$part->gameObject->getInstanceId()])
        ))];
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
