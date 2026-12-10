<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Motion;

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
 * Use it for mid-bosses and bosses. Needs a kinematic Rigidbody2D. Set the
 * ship's Enemy flight pattern to None so the two do not both steer it.
 */
final class Station extends Behaviour
{
    #[Header("Approach")]
    #[Tooltip("World X where it stops and holds.")]
    public float $holdX = 5.0;
    #[Tooltip("World units per second while it flies in.")]
    public float $approachSpeed = 3.0;

    #[Header("Hold")]
    #[Tooltip("World units it bobs above and below its holding height.")]
    public float $bobAmplitude = 0.6;
    #[Tooltip("Full bobs per second.")]
    public float $bobFrequency = 0.2;
    #[Tooltip("Seconds it holds before leaving. 0 holds until it is destroyed.")]
    public float $holdTime = 0.0;

    #[Header("Leave")]
    #[Tooltip("World units per second while it flies off to the left.")]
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
    }

    public function fixedUpdate(): void
    {
        if ($this->body === null) {
            return;
        }

        $this->body->velocity = match ($this->currentPhase) {
            StationPhase::Approach => $this->approach(),
            StationPhase::Hold => $this->hold(),
            StationPhase::Leave => new Vector3(-$this->leaveSpeed, 0.0, 0.0),
        };
    }

    private function approach(): Vector3
    {
        if ($this->transform->position->x > $this->holdX) {
            return new Vector3(-$this->approachSpeed, 0.0, 0.0);
        }

        $this->currentPhase = StationPhase::Hold;
        $this->holdAge = 0.0;
        $this->onArrived->dispatch();

        return $this->hold();
    }

    private function hold(): Vector3
    {
        $this->holdAge += Time::fixedDeltaTime();
        if ($this->holdTime > 0.0 && $this->holdAge >= $this->holdTime) {
            $this->currentPhase = StationPhase::Leave;

            return new Vector3(-$this->leaveSpeed, 0.0, 0.0);
        }

        $turn = 2.0 * M_PI * $this->bobFrequency;

        return new Vector3(0.0, $this->bobAmplitude * $turn * cos($turn * $this->holdAge), 0.0);
    }
}
