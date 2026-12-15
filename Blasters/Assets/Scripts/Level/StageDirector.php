<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Level;

use Blasters\Game\Scripts\Enemies\Enemy;
use Generator;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\ListOf;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Core\WaitForSeconds;
use Lenga\Engine\Core\WaitUntil;

/**
 * Sends a stage's enemy waves on one stage clock.
 *
 * Each {@see Wave} starts at its start time; a wave marked "wait until clear"
 * also waits until no enemies are left, and the clock stops while it waits,
 * so the waves after it keep their spacing. Enemies placed in the scene, such
 * as turrets on the terrain, belong to the level: they never hold back a wave. The clock runs on gameplay time and
 * is independent of the scroll speed, so Boost does not change when waves
 * arrive. A wave can also change the starfield speed as it starts, through
 * the {@see LevelController} on the same object.
 */
final class StageDirector extends Behaviour
{
    #[Header("Stage")]
    #[Tooltip("This stage's number, counting from 1.")]
    public int $stageNumber = 1;
    #[Tooltip("On for the last stage: clearing it clears the game.")]
    public bool $finalStage = false;
    #[Tooltip("Scene of the stage that follows this one. Leave it empty to end the run when this stage is cleared.")]
    public string $nextStageScene = '';

    #[Header("Waves")]
    /** @var array<int, Wave> */
    #[ListOf(Wave::class)]
    public array $waves = [];

    #[Header("Entry")]
    #[Tooltip("World X where waves appear, just past the right edge of the screen.")]
    public float $entryX = 10.5;
    #[Tooltip("Tag the enemies carry; a clear screen has none left, apart from those placed in the scene.")]
    public string $enemyTag = 'Enemy';

    /** Seconds of stage time so far, not counting waits for a clear screen. */
    public float $stageTime {
        get => $this->clock;
    }

    private float $clock = 0.0;
    private int $membersStillToSpawn = 0;
    private bool $waitingForClear = false;
    /** @var array<int, true> Instance ids of the enemies placed in the scene, keyed for lookup. */
    private array $placedEnemies = [];
    private ?LevelController $levelController = null;

    public function start(): void
    {
        $this->levelController = $this->gameObject->getComponent(LevelController::class);
        foreach (GameObject::findGameObjectsWithTag($this->enemyTag) as $placed) {
            $id = $placed->getInstanceId();
            if ($id !== null) {
                $this->placedEnemies[$id] = true;
            }
        }
        $this->startCoroutine($this->runStage());
    }

    public function update(): void
    {
        if (!$this->waitingForClear) {
            $this->clock += Time::deltaTime();
        }
    }

    private function runStage(): Generator
    {
        $schedule = $this->waves;
        usort($schedule, static fn (Wave $a, Wave $b): int => $a->startTime <=> $b->startTime);

        foreach ($schedule as $wave) {
            yield new WaitUntil(fn (): bool => $this->clock >= $wave->startTime);
            if ($wave->waitUntilClear) {
                $this->waitingForClear = true;
                yield new WaitUntil($this->isClear(...));
                $this->waitingForClear = false;
            }

            if ($wave->changesScroll) {
                $this->levelController?->changeStageScroll($wave->scrollMultiplier);
            }
            $this->startCoroutine($this->sendWave($wave));
        }
    }

    private function sendWave(Wave $wave): Generator
    {
        if ($wave->enemy === null || $wave->count < 1) {
            return;
        }

        $this->membersStillToSpawn += $wave->count;
        for ($member = 0; $member < $wave->count; $member++) {
            if ($member > 0 && $wave->formation->isStaggered()) {
                yield new WaitForSeconds($wave->spacing);
            }

            $offset = $wave->formation->offset($member, $wave->count, $wave->gap);
            $spawned = GameObject::instantiate(
                $wave->enemy,
                new Vector3($this->entryX + $offset->x, $wave->entryY + $offset->y, 0.0)
            );
            $enemy = $spawned instanceof GameObject ? $spawned->getComponent(Enemy::class) : null;
            if ($enemy !== null) {
                $enemy->pattern = $wave->pattern;
                if ($member === $wave->count - 1) {
                    $enemy->drop = $wave->drop;
                }
            }
            $this->membersStillToSpawn--;
        }
    }

    private function isClear(): bool
    {
        if ($this->membersStillToSpawn > 0) {
            return false;
        }

        foreach (GameObject::findGameObjectsWithTag($this->enemyTag) as $enemy) {
            if (!isset($this->placedEnemies[$enemy->getInstanceId() ?? -1])) {
                return false;
            }
        }

        return true;
    }
}
