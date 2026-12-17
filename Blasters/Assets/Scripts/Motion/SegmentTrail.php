<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Motion;

use Blasters\Game\Scripts\Enemies\Enemy;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Rigidbody2D;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;

/**
 * Lays a segmented body along the path its head has travelled, such as a
 * worm whose segments follow the head through every turn.
 *
 * Put it on the object that leads the body and move that object with
 * anything, such as a {@see Station} or an Enemy flight pattern. Its child
 * enemies, in Hierarchy order, are the segments: the first sits Lead Gap
 * behind the leader on its path, and each next one Spacing further back. Give
 * the segments the flight pattern None; they only follow.
 *
 * When a segment is destroyed, the segments behind it close the gap, so the
 * body gets shorter. For a worm whose every segment can be shot, head
 * included, use an unseen leader with a Lead Gap of 0, so the first segment is
 * the head. For a boss whose head is the leader, set the Lead Gap to the space
 * between the head and the first body segment.
 *
 * Before the leader has moved far enough, the body lies in a straight line
 * behind it, in the Trail Direction.
 */
final class SegmentTrail extends Behaviour
{
    #[Header("Body")]
    #[Tooltip("World units between neighbouring segments along the path.")]
    public float $spacing = 0.9;
    #[Tooltip("World units along the path between the leader and the first segment. 0 puts the first segment on the leader.")]
    public float $leadGap = 0.0;
    #[Tooltip("Direction the body lies from the head before the head has moved. (1, 0) lies to the right.")]
    public ?Vector2 $trailDirection = null;
    #[Tooltip("Removes the leader once every segment is destroyed. Leave it off when the leader is a part the player still has to destroy, such as a boss head.")]
    public bool $removedWithLastSegment = false;

    /** @var list<Vector3> Points the head has passed, newest first. */
    private array $path = [];

    public function start(): void
    {
        $direction = $this->trailDirection ?? new Vector2(1.0, 0.0);
        $length = sqrt($direction->x * $direction->x + $direction->y * $direction->y);
        if ($length <= 0.0) {
            $direction = new Vector2(1.0, 0.0);
            $length = 1.0;
        }

        $head = $this->transform->position;
        $reach = $this->distanceBehind(count($this->segments()));
        $this->path = [
            $head,
            new Vector3($head->x + $direction->x / $length * $reach, $head->y + $direction->y / $length * $reach, $head->z),
        ];
    }

    public function fixedUpdate(): void
    {
        $this->record($this->transform->position);

        $segments = $this->segments();
        if ($segments === [] && $this->removedWithLastSegment) {
            $this->gameObject->destroy();

            return;
        }

        foreach ($segments as $index => $segment) {
            $this->place($segment, $this->pointBehind($this->distanceBehind($index)));
        }

        $this->trim($this->distanceBehind(count($segments)));
    }

    /** Path distance from the leader to the segment at the given place, 0 being the first. */
    private function distanceBehind(int $place): float
    {
        return $this->leadGap + $this->spacing * $place;
    }

    /** @return list<Enemy> The body segments still in play, front to back. */
    private function segments(): array
    {
        $own = $this->gameObject->getInstanceId();
        $segments = [];
        foreach ($this->gameObject->getComponentsInChildren(Enemy::class) as $enemy) {
            if ($enemy->gameObject->getInstanceId() !== $own && !$enemy->isDefeated) {
                $segments[] = $enemy;
            }
        }

        return $segments;
    }

    private function record(Vector3 $head): void
    {
        $newest = $this->path[0] ?? null;
        if ($newest !== null && Vector3::distance($newest, $head) < $this->spacing * 0.25) {
            $this->path[0] = $head;

            return;
        }

        array_unshift($this->path, $head);
    }

    /** The point the given distance back along the path, or its far end if the path is shorter. */
    private function pointBehind(float $distance): Vector3
    {
        $left = $distance;
        for ($index = 0; $index + 1 < count($this->path); $index++) {
            $from = $this->path[$index];
            $to = $this->path[$index + 1];
            $step = Vector3::distance($from, $to);
            if ($step >= $left && $step > 0.0) {
                return Vector3::lerp($from, $to, $left / $step);
            }

            $left -= $step;
        }

        return $this->path[count($this->path) - 1] ?? $this->transform->position;
    }

    /** Drops path points beyond the given distance, keeping one past it. */
    private function trim(float $distance): void
    {
        $covered = 0.0;
        for ($index = 0; $index + 1 < count($this->path); $index++) {
            $covered += Vector3::distance($this->path[$index], $this->path[$index + 1]);
            if ($covered > $distance) {
                $this->path = array_slice($this->path, 0, $index + 2);

                return;
            }
        }
    }

    private function place(Enemy $segment, Vector3 $point): void
    {
        $body = $segment->gameObject->getComponent(Rigidbody2D::class);
        if ($body !== null) {
            $body->movePosition(new Vector2($point->x, $point->y));

            return;
        }

        $segment->transform->position = $point;
    }
}
