<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Motion;

use Blasters\Game\Scripts\Arcade\GameEventType;
use Blasters\Game\Scripts\Enemies\Enemy;
use Blasters\Game\Scripts\Level\StageScrollRequested;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Rigidbody2D;
use Lenga\Engine\Core\Signal;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector3;

/**
 * Flies a large ship in from the right, holds it on screen bobbing up and
 * down, and, if it has a holding time, flies it off to the left afterwards.
 *
 * A ship placed in the scrolling scenery, such as a rig set in the terrain,
 * can be carried in instead: the scenery brings it on screen, and the stage
 * stops scrolling when it reaches its holding position. If it has a holding
 * time, the stage scrolls again and carries it away, when that time is up or
 * as soon as the player destroys it, whichever comes first.
 *
 * It and its parts take no damage until it reaches its holding position, so
 * it cannot be destroyed before its fight starts.
 *
 * Use it for mid-bosses and bosses. Needs a kinematic Rigidbody2D. Set the
 * ship's Enemy flight pattern to None so the two do not both steer it.
 */
final class Station extends Behaviour
{
    #[Header("Approach")]
    #[Tooltip("Carried on screen by the scenery it is placed in, instead of flying. The stage stops scrolling when it reaches Hold X, so it settles a little to the left as the scroll eases to a stop.")]
    public bool $carriedByScenery = false;
    #[Tooltip("World X where it stops and holds.")]
    public float $holdX = 5.0;
    #[Tooltip("World units per second while it flies in. Not used when carried by the scenery.")]
    public float $approachSpeed = 3.0;

    #[Header("Hold")]
    #[Tooltip("World units it bobs above and below its holding height.")]
    public float $bobAmplitude = 0.6;
    #[Tooltip("Full bobs per second.")]
    public float $bobFrequency = 0.2;
    #[Tooltip("World units it sways left and right of Hold X. With a bob at twice the sway frequency it traces a figure eight.")]
    public float $swayAmplitude = 0.0;
    #[Tooltip("Full sways per second.")]
    public float $swayFrequency = 0.1;
    #[Tooltip("Seconds it holds before leaving. Destroying it ends the hold early. 0 holds until it is destroyed.")]
    public float $holdTime = 0.0;

    #[Header("Leave")]
    #[Tooltip("World units per second while it flies off to the left. Not used when carried by the scenery.")]
    public float $leaveSpeed = 3.5;

    /** Dispatched once, when it reaches its holding position. */
    public Signal $onArrived;

    /** Where it is in its visit. */
    public StationPhase $phase {
        get => $this->currentPhase;
    }

    private StationPhase $currentPhase = StationPhase::Approach;
    private ?Rigidbody2D $body = null;
    private float $holdAge = 0.0;

    public function awake(): void
    {
        $this->onArrived = $this->createSignal();
    }

    public function start(): void
    {
        $this->body = $this->gameObject->getComponent(Rigidbody2D::class);
        $this->gameObject->getComponent(Enemy::class)?->onDefeated->add($this->onDestroyedByPlayer(...));
    }

    /** A carried visitor destroyed while it holds lets the stage scroll on. */
    private function onDestroyedByPlayer(): void
    {
        if ($this->currentPhase !== StationPhase::Hold || $this->holdTime <= 0.0) {
            return;
        }

        $this->currentPhase = StationPhase::Leave;
        if ($this->carriedByScenery) {
            $this->emitEvent(GameEventType::StageScrollRequested->value, new StageScrollRequested(1.0));
        }
    }

    public function fixedUpdate(): void
    {
        if ($this->body === null) {
            return;
        }

        $this->body->velocity = match ($this->currentPhase) {
            StationPhase::Approach => $this->approach(),
            StationPhase::Hold => $this->hold(),
            StationPhase::Leave => $this->leave(),
        };
    }

    private function approach(): Vector3
    {
        if ($this->transform->position->x > $this->holdX) {
            return $this->carriedByScenery ? Vector3::zero() : new Vector3(-$this->approachSpeed, 0.0, 0.0);
        }

        $this->currentPhase = StationPhase::Hold;
        $this->holdAge = 0.0;
        if ($this->carriedByScenery) {
            $this->emitEvent(GameEventType::StageScrollRequested->value, new StageScrollRequested(0.0));
        }
        $this->onArrived->dispatch();

        return $this->hold();
    }

    private function hold(): Vector3
    {
        $this->holdAge += Time::fixedDeltaTime();
        if ($this->holdTime > 0.0 && $this->holdAge >= $this->holdTime) {
            $this->currentPhase = StationPhase::Leave;
            if ($this->carriedByScenery) {
                $this->emitEvent(GameEventType::StageScrollRequested->value, new StageScrollRequested(1.0));
            }

            return $this->leave();
        }

        $bobTurn = 2.0 * M_PI * $this->bobFrequency;
        $swayTurn = 2.0 * M_PI * $this->swayFrequency;

        return new Vector3(
            $this->swayAmplitude * $swayTurn * cos($swayTurn * $this->holdAge),
            $this->bobAmplitude * $bobTurn * cos($bobTurn * $this->holdAge),
            0.0
        );
    }

    private function leave(): Vector3
    {
        return $this->carriedByScenery ? Vector3::zero() : new Vector3(-$this->leaveSpeed, 0.0, 0.0);
    }
}
