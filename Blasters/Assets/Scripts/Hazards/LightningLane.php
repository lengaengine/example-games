<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Hazards;

use Blasters\Game\Scripts\Enemies\Enemy;
use Blasters\Game\Scripts\Weapons\Damageable;
use Blasters\Game\Scripts\Weapons\DamageKind;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Collision2D;
use Lenga\Engine\Core\Color;
use Lenga\Engine\Core\Renderer2D;
use Lenga\Engine\Core\Time;

/**
 * A lane of lightning that warns, then strikes, then goes quiet, over and
 * over while it is on screen.
 *
 * The lane's trigger collider is the area the bolt hits, and its 2D
 * renderer, such as a Rectangle or Sprite, draws it. Scale the object to set
 * the lane's length and thickness, across the screen or down it. The renderer
 * blinks in the Warning Color during the warning, when the lane does no harm,
 * and shows in the Bolt Color while it strikes. It is hidden while quiet.
 *
 * Placed on an enemy, such as a boss that calls lightning, it moves with the
 * enemy and stops for good as soon as that enemy is defeated.
 */
final class LightningLane extends Behaviour
{
    #[Header("Look")]
    #[Tooltip("Tint while the lane warns. It blinks and does no harm.")]
    public Color $warningColor;
    #[Tooltip("Tint while the bolt strikes.")]
    public Color $boltColor;
    #[Tooltip("Seconds between the warning showing and hiding.")]
    #[Range(0.05, 1)]
    public float $blinkInterval = 0.125;

    #[Header("Timing")]
    #[Tooltip("Seconds after it comes on screen before its first warning.")]
    #[Range(0, 10)]
    public float $firstDelay = 0.0;
    #[Tooltip("Seconds the warning shows before the bolt strikes.")]
    #[Range(0.25, 3)]
    public float $warningSeconds = 1.0;
    #[Tooltip("Seconds the bolt strikes.")]
    #[Range(0.1, 3)]
    public float $strikeSeconds = 0.6;
    #[Tooltip("Seconds between a strike ending and the next warning.")]
    #[Range(0.5, 10)]
    public float $quietSeconds = 2.4;
    #[Tooltip("Keeps cycling while on screen. Off strikes once.")]
    public bool $repeats = true;
    #[Tooltip("Its cycle starts only once it is left of this world X, so it never strikes from off screen.")]
    public float $activeFromX = 8.5;
    #[Tooltip("Removed once it is left of this world X, after it scrolls off screen.")]
    public float $despawnX = -14.0;

    #[Header("Hit")]
    public string $playerTag = 'Player';

    private LightningLanePhase $phase = LightningLanePhase::Waiting;
    private float $phaseTimeLeft = 0.0;
    private float $blinkTimeLeft = 0.0;
    private ?Renderer2D $renderer = null;

    /** Whether the bolt is striking now. */
    public bool $striking {
        get => $this->phase === LightningLanePhase::Strike;
    }

    public function start(): void
    {
        foreach ($this->gameObject->getComponents() as $component) {
            if ($component instanceof Renderer2D) {
                $this->renderer = $component;
                break;
            }
        }

        $this->gameObject->getComponentInParent(Enemy::class)?->onDefeated->add($this->stop(...));
        $this->show($this->phase);
    }

    public function update(): void
    {
        if ($this->transform->position->x < $this->despawnX) {
            $this->gameObject->destroy();

            return;
        }

        if ($this->phase === LightningLanePhase::Spent) {
            return;
        }

        if ($this->phase === LightningLanePhase::Waiting) {
            if ($this->transform->position->x > $this->activeFromX) {
                return;
            }

            $this->enter(LightningLanePhase::Quiet, $this->firstDelay);
        }

        $step = Time::deltaTime();
        $this->phaseTimeLeft -= $step;

        if ($this->phase === LightningLanePhase::Warning) {
            $this->blinkTimeLeft -= $step;
            if ($this->blinkTimeLeft <= 0.0) {
                $this->blinkTimeLeft = $this->blinkInterval;
                if ($this->renderer !== null) {
                    $this->renderer->enabled = !$this->renderer->enabled;
                }
            }
        }

        if ($this->phaseTimeLeft <= 0.0) {
            $this->advance();
        }
    }

    public function onTriggerStay2D(Collision2D $collision): void
    {
        if (!$this->striking) {
            return;
        }

        $target = $collision->otherGameObject;
        if ($target === null || !$target->compareTag($this->playerTag)) {
            return;
        }

        foreach ($target->getComponents() as $component) {
            if ($component instanceof Damageable) {
                $component->takeDamage(1, DamageKind::Hazard);
            }
        }
    }

    private function stop(): void
    {
        $this->enter(LightningLanePhase::Spent, 0.0);
    }

    private function advance(): void
    {
        match ($this->phase) {
            LightningLanePhase::Quiet => $this->enter(LightningLanePhase::Warning, $this->warningSeconds),
            LightningLanePhase::Warning => $this->enter(LightningLanePhase::Strike, $this->strikeSeconds),
            LightningLanePhase::Strike => $this->repeats
                ? $this->enter(LightningLanePhase::Quiet, $this->quietSeconds)
                : $this->enter(LightningLanePhase::Spent, 0.0),
            LightningLanePhase::Waiting, LightningLanePhase::Spent => null,
        };
    }

    private function enter(LightningLanePhase $phase, float $seconds): void
    {
        $this->phase = $phase;
        $this->phaseTimeLeft = $seconds;
        $this->blinkTimeLeft = $this->blinkInterval;
        $this->show($phase);
    }

    private function show(LightningLanePhase $phase): void
    {
        if ($this->renderer === null) {
            return;
        }

        $this->renderer->enabled = $phase === LightningLanePhase::Warning || $phase === LightningLanePhase::Strike;
        if ($phase === LightningLanePhase::Warning) {
            $this->renderer->color = $this->warningColor;
        } elseif ($phase === LightningLanePhase::Strike) {
            $this->renderer->color = $this->boltColor;
        }
    }
}
