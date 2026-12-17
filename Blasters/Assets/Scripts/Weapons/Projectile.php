<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Weapons;

use Blasters\Game\Scripts\Arcade\EnemyFireCleared;
use Blasters\Game\Scripts\Arcade\GameEventType;
use Blasters\Game\Scripts\Arcade\ShotLanded;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Collision2D;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Rigidbody2D;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;

/**
 * A shot that flies in a straight line, hurts the targets it touches and
 * removes itself when it hits (unless it pierces) or when its lifetime runs
 * out.
 *
 * Needs a kinematic Rigidbody2D and a trigger collider on the same object.
 */
final class Projectile extends Behaviour
{
    #[Header("Flight")]
    #[Tooltip("World units per second.")]
    public float $speed = 22.0;
    #[Tooltip("The direction it flies when nothing aims it another way.")]
    public ?Vector2 $direction = null;
    #[Tooltip("Seconds before it removes itself.")]
    public float $lifetime = 1.0;

    #[Header("Damage")]
    public int $damage = 1;
    public DamageKind $kind = DamageKind::Shot;
    #[Tooltip("Objects with this tag take damage.")]
    public string $targetTag = 'Enemy';
    #[Tooltip("Keeps flying after a hit.")]
    public bool $piercing = false;
    #[Tooltip("Objects with this tag stop it without taking damage, such as terrain. Leave it empty to fly through everything.")]
    public string $blockedByTag = 'Terrain';
    #[Tooltip("Vanishes when enemy fire is cleared, for example when the player loses a life. Set it on enemy bullets.")]
    public bool $clearable = false;
    #[Tooltip("Score item left in its place when fire is cleared for points, such as when a boss phase breaks.")]
    public ?GameObject $scoreItem = null;

    private float $age = 0.0;
    private ?Rigidbody2D $body = null;

    public function onEnable(): void
    {
        if ($this->clearable) {
            $this->onEvent(GameEventType::EnemyFireCleared->value, $this->clear(...));
        }
    }

    public function start(): void
    {
        $this->body = $this->gameObject->getComponent(Rigidbody2D::class);
        $this->aim($this->direction ?? Vector2::right());
    }

    /** Points the projectile along `$direction`, turning its sprite to match. */
    public function aim(Vector2 $direction): void
    {
        $this->direction = $direction->normalized;
        $this->transform->localEulerAngles = new Vector3(0.0, 0.0, rad2deg(atan2($this->direction->y, $this->direction->x)));

        if ($this->body !== null) {
            $this->body->velocity = new Vector3($this->direction->x * $this->speed, $this->direction->y * $this->speed, 0.0);
        }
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
        if ($target === null) {
            return;
        }

        if ($this->blockedByTag !== '' && $target->compareTag($this->blockedByTag)) {
            $this->gameObject->destroy();

            return;
        }

        if (!$target->compareTag($this->targetTag)) {
            return;
        }

        $this->emitEvent(GameEventType::ShotLanded->value, new ShotLanded($this->transform->position, $this->targetTag));
        foreach ($target->getComponents() as $component) {
            if ($component instanceof Damageable) {
                $component->takeDamage($this->damage, $this->kind);
            }
        }

        if (!$this->piercing) {
            $this->gameObject->destroy();
        }
    }

    private function clear(EnemyFireCleared $clear): void
    {
        if ($clear->leavesScore && $this->scoreItem !== null) {
            GameObject::instantiate($this->scoreItem, $this->transform->position);
        }
        $this->gameObject->destroy();
    }
}
