<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Blasters\Game\Scripts\Arcade\EnemyDestroyed;
use Blasters\Game\Scripts\Weapons\Damageable;
use Blasters\Game\Scripts\Weapons\DamageKind;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Collision2D;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Rigidbody2D;
use Lenga\Engine\Core\Time;

/**
 * An enemy craft that flies across the screen, takes damage from the player's
 * shots and hurts the player on contact.
 *
 * Needs a kinematic Rigidbody2D and a solid (non-trigger) collider, so the
 * player's trigger shots detect it. Tag the object Enemy.
 */
final class Enemy extends Behaviour implements Damageable
{
    #[Header("Health")]
    #[Range(1, 50)]
    public int $health = 1;
    #[Tooltip("Points for destroying it, before the chain multiplier.")]
    public int $scoreValue = 100;
    #[Tooltip("A pickup it leaves where the player destroys it.")]
    public ?GameObject $drop = null;

    #[Header("Flight")]
    public FlightPattern $pattern = FlightPattern::Straight;
    #[Tooltip("World units per second towards the left of the screen.")]
    public float $speed = 4.0;
    #[Tooltip("Sine: world units above and below the line it entered on.")]
    public float $amplitude = 1.2;
    #[Tooltip("Sine: full waves per second.")]
    public float $frequency = 0.5;
    #[Tooltip("It leaves the game once it passes this world X.")]
    public float $despawnX = -11.0;

    #[Header("Contact")]
    public int $contactDamage = 1;
    public string $playerTag = 'Player';

    private ?Rigidbody2D $body = null;
    private float $age = 0.0;
    private bool $defeated = false;

    public function start(): void
    {
        $this->body = $this->gameObject->getComponent(Rigidbody2D::class);
    }

    public function fixedUpdate(): void
    {
        $this->age += Time::fixedDeltaTime();
        $this->body->velocity = $this->pattern->velocityAt($this->age, $this->speed, $this->amplitude, $this->frequency);
    }

    public function update(): void
    {
        if ($this->transform->position->x < $this->despawnX) {
            $this->gameObject->destroy();
        }
    }

    public function takeDamage(int $amount, DamageKind $kind): void
    {
        if ($this->defeated) {
            return;
        }

        $this->health -= $amount;
        if ($this->health <= 0) {
            $this->defeated = true;
            $position = $this->transform->position;
            $this->emitEvent(EnemyDestroyed::EVENT, new EnemyDestroyed($this->scoreValue, $position, $kind));
            if ($this->drop !== null) {
                GameObject::instantiate($this->drop, $position);
            }
            $this->gameObject->destroy();
        }
    }

    public function onCollisionEnter2D(Collision2D $collision): void
    {
        $other = $collision->otherGameObject;
        if ($this->defeated || $other === null || !$other->compareTag($this->playerTag)) {
            return;
        }

        foreach ($other->getComponents() as $component) {
            if ($component instanceof Damageable) {
                $component->takeDamage($this->contactDamage, DamageKind::Contact);
            }
        }

        // A collision destroys the enemy but scores nothing.
        $this->defeated = true;
        $this->gameObject->destroy();
    }
}
