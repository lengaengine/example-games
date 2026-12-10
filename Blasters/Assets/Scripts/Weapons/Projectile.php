<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Weapons;

use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Collision2D;
use Lenga\Engine\Core\Rigidbody2D;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;

/**
 * A shot that flies in a straight line, hurts the first target it touches and
 * removes itself when it hits or when its lifetime runs out.
 *
 * Needs a kinematic Rigidbody2D and a trigger collider on the same object.
 */
final class Projectile extends Behaviour
{
    #[Header("Flight")]
    #[Tooltip("World units per second.")]
    public float $speed = 22.0;
    #[Tooltip("The direction it flies when nothing launches it another way.")]
    public ?Vector2 $direction = null;
    #[Tooltip("Seconds before it removes itself.")]
    public float $lifetime = 1.0;

    #[Header("Damage")]
    public int $damage = 1;
    #[Tooltip("Objects with this tag take damage.")]
    public string $targetTag = 'Enemy';
    #[Tooltip("Keeps flying after a hit.")]
    public bool $piercing = false;

    private float $age = 0.0;
    private ?Rigidbody2D $body = null;

    public function start(): void
    {
        $this->body = $this->gameObject->getComponent(Rigidbody2D::class);
        $this->launch($this->direction ?? Vector2::right());
    }

    /** Sends the projectile along `$direction` at its speed. */
    public function launch(Vector2 $direction): void
    {
        $heading = $direction->normalized;
        $this->body->velocity = new Vector3($heading->x * $this->speed, $heading->y * $this->speed, 0.0);
    }

    public function update(): void
    {
        $this->age += Time::deltaTime();
        if ($this->age >= $this->lifetime) {
            $this->gameObject->destroy();
        }
    }

    public function onTriggerEnter2D(Collision2D $collision): void
    {
        $target = $collision->otherGameObject;
        if ($target === null || !$target->compareTag($this->targetTag)) {
            return;
        }

        foreach ($target->getComponents() as $component) {
            if ($component instanceof Damageable) {
                $component->takeDamage($this->damage);
            }
        }

        if (!$this->piercing) {
            $this->gameObject->destroy();
        }
    }
}
