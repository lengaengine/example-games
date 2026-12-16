<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Enemies;

use Blasters\Game\Scripts\Arcade\BossBreakingUp;
use Blasters\Game\Scripts\Arcade\EnemyDestroyed;
use Blasters\Game\Scripts\Arcade\EnemyHit;
use Blasters\Game\Scripts\Motion\Station;
use Blasters\Game\Scripts\Motion\StationPhase;
use Blasters\Game\Scripts\Weapons\Damageable;
use Blasters\Game\Scripts\Weapons\DamageKind;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\NonSerialized;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Collision2D;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Rigidbody2D;
use Lenga\Engine\Core\Signal;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;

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
    #[Range(1, 2000)]
    public int $health = 1;
    #[Tooltip("Removed as soon as it is destroyed. Turn it off when another component plays a longer destruction, such as a boss's.")]
    public bool $removeOnDefeat = true;
    #[Tooltip("Points for destroying it, before the chain multiplier.")]
    public int $scoreValue = 100;
    #[Tooltip("A pickup it leaves where the player destroys it.")]
    public ?GameObject $drop = null;
    #[Tooltip("On the harder difficulties it fires a last shot at the ship when destroyed. Leave it off for rocks and bosses.")]
    public bool $firesRevenge = false;
    #[Tooltip("Takes no damage while any enemy part attached to it, such as a boss's arms, is still in play. A boss's health bar counts those parts' health too.")]
    public bool $guardedByParts = false;

    #[Header("Flight")]
    public FlightPattern $pattern = FlightPattern::Straight;
    #[Tooltip("World units per second towards the left of the screen.")]
    public float $speed = 4.0;
    #[Tooltip("Sine: world units above and below the line it entered on.")]
    public float $amplitude = 1.2;
    #[Tooltip("Sine: full waves per second.")]
    public float $frequency = 0.5;
    #[Tooltip("Extra velocity added to its flight, for example the push from breaking off a larger rock.")]
    public ?Vector2 $drift = null;
    #[Tooltip("It leaves the game once it passes this world X.")]
    public float $despawnX = -11.0;

    #[Header("Contact")]
    public int $contactDamage = 1;
    #[Tooltip("Stays in play after ramming the player, like a large rock; otherwise it is destroyed.")]
    public bool $survivesContact = false;
    public string $playerTag = 'Player';

    /** Dispatched with its position when the player destroys it. */
    public Signal $onDefeated;

    private ?Rigidbody2D $body = null;
    private ?Station $station = null;
    private float $age = 0.0;
    private bool $defeated = false;
    private ?int $initialHealth = null;

    public function awake(): void
    {
        $this->onDefeated = $this->createSignal();
        $this->initialHealth = max(1, $this->health);
    }

    public function onEnable(): void
    {
        $this->onEvent(BossBreakingUp::EVENT, $this->fallWithBoss(...));
    }

    public function start(): void
    {
        $this->body = $this->gameObject->getComponent(Rigidbody2D::class);
        $this->station = $this->gameObject->getComponentInParent(Station::class);
    }

    /**
     * Destroys it when the stage's boss breaks up, with its defeat effect and
     * no score, as when it rams the ship. The boss itself is already defeated.
     */
    private function fallWithBoss(): void
    {
        if ($this->defeated) {
            return;
        }

        $this->defeated = true;
        $this->onDefeated->dispatch($this->transform->position);
        $this->gameObject->destroy();
    }

    public function fixedUpdate(): void
    {
        $this->age += Time::fixedDeltaTime();
        $flight = $this->pattern->velocityAt($this->age, $this->speed, $this->amplitude, $this->frequency);
        if ($flight === null || $this->body === null) {
            return;
        }

        $this->body->velocity = $this->drift === null
            ? $flight
            : new Vector3($flight->x + $this->drift->x, $flight->y + $this->drift->y, 0.0);
    }

    public function update(): void
    {
        if ($this->transform->position->x < $this->despawnX) {
            $this->gameObject->destroy();
        }
    }

    public function takeDamage(int $amount, DamageKind $kind): void
    {
        if ($this->defeated || $this->isShielded || $this->isArriving() || $this->isGuarded()) {
            return;
        }

        $this->health -= $amount;
        if ($this->health > 0) {
            $this->emitEvent(EnemyHit::EVENT, new EnemyHit());

            return;
        }

        $this->defeated = true;
        $position = $this->transform->position;
        $this->emitEvent(EnemyDestroyed::EVENT, new EnemyDestroyed($this->scoreValue, $position, $kind, $this->firesRevenge));
        if ($this->drop !== null) {
            GameObject::instantiate($this->drop, $position);
        }
        $this->onDefeated->dispatch($position);
        if ($this->removeOnDefeat) {
            $this->gameObject->destroy();
        }
    }

    /**
     * Whether it, or the mid-boss or boss it is part of, is still flying in.
     * A visitor takes no damage until it settles, so it cannot be destroyed
     * before its fight starts.
     */
    private function isArriving(): bool
    {
        return $this->station?->phase === StationPhase::Approach;
    }

    /** Whether a part that guards it is still in play. */
    private function isGuarded(): bool
    {
        return $this->guardingParts !== [];
    }

    /**
     * The enemy parts attached to it that still guard it, such as a boss's
     * guns. Empty unless Guarded By Parts is on.
     *
     * @var list<Enemy>
     */
    public array $guardingParts {
        get => $this->guardedByParts ? $this->partsInPlay(includeHidden: false) : [];
    }

    /**
     * Every enemy part attached to it that the player has not destroyed,
     * including parts switched off until a later boss phase.
     *
     * @var list<Enemy>
     */
    public array $parts {
        get => $this->partsInPlay(includeHidden: true);
    }

    /** True once the player has destroyed it. */
    public bool $isDefeated {
        get => $this->defeated;
    }

    /** Health at the start, for health bars. A part not yet switched on starts with the health it has. */
    public int $startingHealth {
        get => $this->initialHealth ?? max(1, $this->health);
    }

    /** While true it takes no damage, such as a boss between two phases. */
    #[NonSerialized]
    public bool $isShielded = false;

    /** @return list<Enemy> */
    private function partsInPlay(bool $includeHidden): array
    {
        $parts = [];
        foreach ($this->gameObject->getComponentsInChildren(self::class, $includeHidden) as $part) {
            if ($part->gameObject->getInstanceId() !== $this->gameObject->getInstanceId() && !$part->isDefeated) {
                $parts[] = $part;
            }
        }

        return $parts;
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

        if ($this->survivesContact) {
            return;
        }

        // A collision destroys the enemy but scores nothing.
        $this->defeated = true;
        $this->gameObject->destroy();
    }
}
