<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Blasters\Game\Scripts\Motion\Station;
use Blasters\Game\Scripts\Motion\StationPhase;
use Closure;
use Generator;
use Lenga\Engine\Attributes\ListOf;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Core\WaitForSeconds;
use Lenga\Engine\Core\WaitUntil;

/**
 * Launches enemies from a carrier, such as fighters from a carrier boss or
 * cargo dropped by a loader.
 *
 * On a boss with a {@see BossDirector}, each {@see Launch} belongs to one
 * phase. Launches of the current phase repeat in order until the boss moves
 * to another phase or is destroyed.
 *
 * On any other carrier, every launch repeats in order while the carrier holds
 * its {@see Station}, from when it arrives until it leaves or is destroyed.
 * Without a Station, launching starts at once.
 *
 * The launch rhythm follows the chosen difficulty, like enemy fire.
 */
final class FighterBay extends Behaviour
{
    /** @var array<int, Launch> */
    #[ListOf(Launch::class)]
    public array $launches = [];
    #[Tooltip("Seconds after launching starts, or after a boss phase starts, before the first launch.")]
    public float $firstLaunchDelay = 2.0;

    private ?BossDirector $director = null;
    private ?Station $station = null;

    public function start(): void
    {
        if ($this->launches === []) {
            return;
        }

        $this->director = $this->gameObject->getComponent(BossDirector::class);
        if ($this->director !== null) {
            $this->startCoroutine($this->followPhases());

            return;
        }

        $this->station = $this->gameObject->getComponent(Station::class);
        if ($this->station !== null) {
            $this->station->onArrived->add(fn () => $this->startCoroutine(
                $this->launchWhile(array_values($this->launches), $this->holdingStation(...))
            ));
        } else {
            $this->startCoroutine($this->launchWhile(array_values($this->launches), static fn (): bool => true));
        }
    }

    private function followPhases(): Generator
    {
        $phase = 0;
        while (true) {
            yield new WaitUntil(fn (): bool => $this->director !== null && $this->director->phaseNumber !== $phase);
            $phase = $this->director?->phaseNumber ?? 0;
            if ($phase === 0) {
                continue;
            }

            $launches = array_values(array_filter($this->launches, static fn (Launch $launch): bool => $launch->phase === $phase));
            if ($launches !== []) {
                $this->startCoroutine($this->launchWhile(
                    $launches,
                    fn (): bool => $this->director !== null && $this->director->phaseNumber === $phase
                ));
            }
        }
    }

    /**
     * @param list<Launch> $launches
     * @param Closure(): bool $active Whether launching goes on.
     */
    private function launchWhile(array $launches, Closure $active): Generator
    {
        $scale = EnemyFire::tier()->fireIntervalScale;
        yield new WaitForSeconds($this->firstLaunchDelay * $scale);

        while ($active()) {
            foreach ($launches as $launch) {
                for ($member = 0; $member < max(1, $launch->count); $member++) {
                    if (!$active()) {
                        return;
                    }

                    $this->launch($launch);
                    yield new WaitForSeconds(max(0.05, $launch->spacing * $scale));
                }

                yield new WaitForSeconds(max(0.05, $launch->restAfter * $scale));
            }
        }
    }

    private function holdingStation(): bool
    {
        return $this->station !== null && $this->station->phase === StationPhase::Hold;
    }

    private function launch(Launch $launch): void
    {
        if ($launch->fighter === null) {
            return;
        }

        $centre = $this->transform->position;
        $spawned = GameObject::instantiate($launch->fighter, new Vector3(
            $centre->x + ($launch->offset->x ?? 0.0),
            $centre->y + ($launch->offset->y ?? 0.0),
            0.0
        ));
        $enemy = $spawned instanceof GameObject ? $spawned->getComponent(Enemy::class) : null;
        if ($enemy !== null) {
            $enemy->pattern = $launch->pattern;
        }
    }
}
