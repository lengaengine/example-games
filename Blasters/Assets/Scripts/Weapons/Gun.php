<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Weapons;

use Blasters\Game\Scripts\Arcade\GameEventType;
use Blasters\Game\Scripts\Arcade\PlayerLifeLost;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\ListOf;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Audio\AudioSource;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Debug;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\ParticleSystem;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Transform;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;

/**
 * The ship's Blaster: fires volleys of a projectile prefab at a set rate in
 * the pattern of its current power level.
 *
 * Power capsules raise the level one step; losing a life lowers it one step.
 * The ship's controller decides when to pull the trigger.
 */
final class Gun extends Behaviour
{
    #[Header("Projectile")]
    #[Tooltip("The projectile prefab each shot uses.")]
    public ?GameObject $projectile = null;
    #[Tooltip("Where the shots leave the ship. Defaults to the ship itself.")]
    public ?Transform $muzzle = null;
    #[Range(1, 30)]
    public float $shotsPerSecond = 12.0;

    #[Header("Power levels")]
    /** @var array<int, BlasterLevel> */
    #[ListOf(BlasterLevel::class)]
    #[Tooltip("Shot patterns from the weakest level to the strongest.")]
    public array $levels = [];
    #[Tooltip("The level the ship starts with, counted from 1.")]
    #[Range(1, 5)]
    public int $startingLevel = 1;

    #[Header("Muzzle flash")]
    #[Tooltip("Bursts once for each volley. Set its emission rate to 0.")]
    public ?ParticleSystem $muzzleFlash = null;
    #[Range(1, 20)]
    public int $flashParticles = 3;

    #[Header("Sound")]
    #[Tooltip("Plays once for each volley.")]
    public ?AudioSource $shotSound = null;

    /**
     * The current power level, counted from 1. Setting it, as when a run
     * carries into the next stage, keeps it within the levels the Gun has.
     */
    public int $level {
        get => $this->levelIndex + 1;
        set {
            $this->levelIndex = max(0, min($value, count($this->levels)) - 1);
        }
    }

    /** Whether the Blaster is at its strongest level. */
    public bool $isAtMaxLevel {
        get => $this->levelIndex >= count($this->levels) - 1;
    }

    private int $levelIndex = 0;
    private float $cooldown = 0.0;

    public function onEnable(): void
    {
        $this->onEvent(GameEventType::PlayerLifeLost->value, $this->onLifeLost(...));
    }

    public function awake(): void
    {
        $this->level = $this->startingLevel;
    }

    public function start(): void
    {
        if ($this->levels === []) {
            Debug::warn("{$this->gameObject->name}: the Gun has no power levels, so it cannot fire. Add at least one level in the Inspector.");
        }
    }

    public function update(): void
    {
        $this->cooldown = max(0.0, $this->cooldown - Time::deltaTime());
    }

    /** Raises the power level one step. Returns false when it is already at the top. */
    public function raiseLevel(): bool
    {
        if ($this->isAtMaxLevel) {
            return false;
        }

        $this->levelIndex++;

        return true;
    }

    /** Lowers the power level one step, never below the first. */
    public function lowerLevel(): void
    {
        $this->levelIndex = max(0, $this->levelIndex - 1);
    }

    /** Fires one volley when the gun has cooled down. Returns whether it fired. */
    public function fire(): bool
    {
        $pattern = $this->levels[$this->levelIndex] ?? null;
        if ($this->cooldown > 0.0 || $this->projectile === null || $pattern === null) {
            return false;
        }

        $origin = ($this->muzzle ?? $this->transform)->position;
        $firstOffset = -($pattern->forwardShots - 1) / 2.0;
        for ($shot = 0; $shot < $pattern->forwardShots; $shot++) {
            $step = $firstOffset + $shot;
            $this->spawnShot($origin, $step * $pattern->gap, $step * $pattern->spreadDegrees);
        }

        if ($pattern->sideShots) {
            // Lenga 2D has +Y pointing down, so a negative angle aims up the screen.
            $this->spawnShot($origin, 0.0, -$pattern->sideShotDegrees);
            $this->spawnShot($origin, 0.0, $pattern->sideShotDegrees);
        }

        $this->cooldown = 1.0 / $this->shotsPerSecond;
        $this->shotSound?->play();
        $this->muzzleFlash?->emit($this->flashParticles);

        return true;
    }

    private function spawnShot(Vector3 $origin, float $offsetY, float $degrees): void
    {
        $shot = GameObject::instantiate($this->projectile, new Vector3($origin->x, $origin->y + $offsetY, $origin->z));
        $radians = deg2rad($degrees);
        if ($shot instanceof GameObject) {
            $shot->getComponent(Projectile::class)?->aim(new Vector2(cos($radians), sin($radians)));
        }
    }

    private function onLifeLost(PlayerLifeLost $loss): void
    {
        if (!$loss->isGameOver) {
            $this->lowerLevel();
        }
    }
}
