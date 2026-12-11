<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Weapons;

use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Audio\AudioSource;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\SpriteRenderer;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Transform;
use Lenga\Engine\Core\Vector3;

/**
 * Charges while Fire is held and fires a piercing bolt when it is released.
 *
 * Charging starts once Fire has been held for the delay. The first ring
 * shows when the bolt is half charged and the second when it is fully
 * charged; releasing before the first ring fires no bolt.
 */
final class ChargeShot extends Behaviour
{
    #[Header("Charge")]
    #[Tooltip("Seconds Fire must be held before charging starts.")]
    #[Range(0, 1)]
    public float $chargeDelay = 0.4;
    #[Tooltip("Seconds of charging to reach half charge.")]
    #[Range(0.1, 2)]
    public float $halfChargeSeconds = 0.5;
    #[Tooltip("Seconds of charging to reach full charge.")]
    #[Range(0.2, 4)]
    public float $fullChargeSeconds = 1.2;

    #[Header("Bolt")]
    #[Tooltip("The piercing projectile prefab released at half or full charge.")]
    public ?GameObject $bolt = null;
    #[Tooltip("Where the bolt leaves the ship. Defaults to the ship itself.")]
    public ?Transform $muzzle = null;
    public int $halfChargeDamage = 3;
    public int $fullChargeDamage = 8;
    #[Tooltip("Size of a half-charged bolt compared with a fully charged one.")]
    #[Range(0.2, 1)]
    public float $halfChargeScale = 0.6;

    #[Header("Rings")]
    #[Tooltip("Shown from half charge.")]
    public ?SpriteRenderer $halfChargeRing = null;
    #[Tooltip("Shown at full charge.")]
    public ?SpriteRenderer $fullChargeRing = null;
    #[Tooltip("Degrees per second the rings turn while shown.")]
    public float $ringSpinSpeed = 240.0;

    #[Header("Sound")]
    #[Tooltip("Starts when charging starts and stops when Fire is released.")]
    public ?AudioSource $chargeSound = null;
    #[Tooltip("Plays when a bolt is fired.")]
    public ?AudioSource $releaseSound = null;

    /** Seconds Fire has been held in the current press. */
    private float $heldSeconds = 0.0;

    /** Whether Fire has been held since the last release. */
    public bool $holding {
        get => $this->heldSeconds > 0.0;
    }

    /** 0 while not charged, 1 at half charge, 2 at full charge. */
    public int $chargeLevel {
        get {
            $charging = $this->heldSeconds - $this->chargeDelay;

            return match (true) {
                $charging >= $this->fullChargeSeconds => 2,
                $charging >= $this->halfChargeSeconds => 1,
                default => 0,
            };
        }
    }

    public function start(): void
    {
        $this->showRings();
    }

    /** Call every frame Fire is held. */
    public function hold(): void
    {
        $wasCharging = $this->holding && $this->heldSeconds >= $this->chargeDelay;
        $this->heldSeconds += Time::deltaTime();
        if (!$wasCharging && $this->heldSeconds >= $this->chargeDelay) {
            $this->chargeSound?->play();
        }
        $this->showRings();
        $this->spinRings();
    }

    /** Call once Fire is no longer held: fires a bolt if the charge reached half. */
    public function release(): void
    {
        $level = $this->chargeLevel;
        $this->heldSeconds = 0.0;
        $this->showRings();
        $this->chargeSound?->stop();

        if ($level === 0 || $this->bolt === null) {
            return;
        }

        $origin = ($this->muzzle ?? $this->transform)->position;
        $bolt = GameObject::instantiate($this->bolt, $origin);
        $this->releaseSound?->play();
        if (!$bolt instanceof GameObject) {
            return;
        }

        $projectile = $bolt->getComponent(Projectile::class);
        if ($projectile !== null) {
            $projectile->damage = $level === 2 ? $this->fullChargeDamage : $this->halfChargeDamage;
            $projectile->kind = DamageKind::ChargeShot;
            $projectile->piercing = true;
        }

        if ($level === 1) {
            $scale = $bolt->transform->localScale;
            $bolt->transform->localScale = new Vector3($scale->x * $this->halfChargeScale, $scale->y * $this->halfChargeScale, $scale->z);
        }
    }

    private function showRings(): void
    {
        $level = $this->chargeLevel;
        if ($this->halfChargeRing !== null) {
            $this->halfChargeRing->enabled = $level >= 1;
        }
        if ($this->fullChargeRing !== null) {
            $this->fullChargeRing->enabled = $level >= 2;
        }
    }

    private function spinRings(): void
    {
        $turn = $this->ringSpinSpeed * Time::deltaTime();
        $this->halfChargeRing?->transform->rotate2D($turn);
        $this->fullChargeRing?->transform->rotate2D(-$turn);
    }
}
