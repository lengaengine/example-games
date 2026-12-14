<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Generator;
use Lenga\Engine\Attributes\ListOf;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Core\WaitForSeconds;
use Lenga\Engine\Core\WaitUntil;

/**
 * Launches fighters from a carrier boss during the phases that list them.
 *
 * Each {@see Launch} belongs to one phase of the {@see BossDirector} on the
 * same object. Launches of the current phase repeat in order until the boss
 * moves to another phase or is destroyed. The launch rhythm follows the
 * chosen difficulty, like the boss's own volleys.
 */
final class FighterBay extends Behaviour
{
    /** @var array<int, Launch> */
    #[ListOf(Launch::class)]
    public array $launches = [];
    #[Tooltip("Seconds after a phase starts before its first launch.")]
    public float $firstLaunchDelay = 2.0;

    private ?BossDirector $director = null;

    public function start(): void
    {
        $this->director = $this->gameObject->getComponent(BossDirector::class);
        if ($this->director !== null && $this->launches !== []) {
            $this->startCoroutine($this->operate());
        }
    }

    private function operate(): Generator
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
                $this->startCoroutine($this->launchDuring($phase, $launches));
            }
        }
    }

    /** @param list<Launch> $launches */
    private function launchDuring(int $phase, array $launches): Generator
    {
        $scale = EnemyFire::tier()->fireIntervalScale;
        yield new WaitForSeconds($this->firstLaunchDelay * $scale);

        while ($this->director !== null && $this->director->phaseNumber === $phase) {
            foreach ($launches as $launch) {
                for ($member = 0; $member < max(1, $launch->count); $member++) {
                    if ($this->director->phaseNumber !== $phase) {
                        return;
                    }

                    $this->launch($launch);
                    yield new WaitForSeconds(max(0.05, $launch->spacing * $scale));
                }

                yield new WaitForSeconds(max(0.05, $launch->restAfter * $scale));
            }
        }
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
