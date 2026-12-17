<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Pickups;

use Blasters\Game\Scripts\Arcade\GameEventType;
use Blasters\Game\Scripts\Arcade\ScoreItemCollected;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Collision2D;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Random;
use Lenga\Engine\Core\Rigidbody2D;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector3;

/**
 * A small score item left where a cleared enemy bullet was. It pops out,
 * then flies to the ship so the player collects every one.
 *
 * Needs a kinematic Rigidbody2D and a trigger collider.
 */
final class ScoreMedal extends Behaviour
{
    #[Tooltip("Points it is worth before the difficulty multiplier.")]
    public int $points = 20;
    #[Tooltip("Seconds it drifts before flying to the ship.")]
    public float $popTime = 0.35;
    #[Tooltip("World units per second it drifts while popping out.")]
    public float $popSpeed = 2.0;
    #[Tooltip("World units per second it flies to the ship.")]
    public float $homingSpeed = 14.0;
    #[Tooltip("Seconds before it removes itself if the ship is gone.")]
    public float $lifetime = 4.0;
    public string $playerTag = 'Player';

    private float $age = 0.0;
    private ?Rigidbody2D $body = null;
    private ?GameObject $ship = null;

    public function start(): void
    {
        $this->body = $this->gameObject->getComponent(Rigidbody2D::class);
        $this->ship = GameObject::findWithTag($this->playerTag);

        $angle = Random::rangeFloat(0.0, 2.0 * M_PI);
        $this->setVelocity(cos($angle) * $this->popSpeed, sin($angle) * $this->popSpeed);
    }

    public function update(): void
    {
        $this->age += Time::deltaTime();
        if ($this->age >= $this->lifetime) {
            $this->gameObject->destroy();
            return;
        }

        if ($this->age < $this->popTime || $this->ship === null || !$this->ship->activeInHierarchy) {
            return;
        }

        $here = $this->transform->position;
        $target = $this->ship->transform->position;
        $dx = $target->x - $here->x;
        $dy = $target->y - $here->y;
        $distance = sqrt($dx * $dx + $dy * $dy);
        if ($distance > 0.0001) {
            $this->setVelocity($dx / $distance * $this->homingSpeed, $dy / $distance * $this->homingSpeed);
        }
    }

    public function onTriggerEnter2D(Collision2D $collision): void
    {
        $ship = $collision->otherGameObject;
        if ($ship === null || !$ship->compareTag($this->playerTag)) {
            return;
        }

        $this->emitEvent(GameEventType::ScoreItemCollected->value, new ScoreItemCollected($this->points));
        $this->gameObject->destroy();
    }

    private function setVelocity(float $x, float $y): void
    {
        if ($this->body !== null) {
            $this->body->velocity = new Vector3($x, $y, 0.0);
        }
    }
}
