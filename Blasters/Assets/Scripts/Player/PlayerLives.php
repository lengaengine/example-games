<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Player;

use Blasters\Game\Scripts\Arcade\EnemyFireCleared;
use Blasters\Game\Scripts\Arcade\GameEventType;
use Blasters\Game\Scripts\Arcade\PlayerContinued;
use Blasters\Game\Scripts\Arcade\PlayerLifeLost;
use Blasters\Game\Scripts\Settings\GameSettings;
use Blasters\Game\Scripts\Weapons\Damageable;
use Blasters\Game\Scripts\Weapons\DamageKind;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\SpriteRenderer;
use Lenga\Engine\Core\Time;

/**
 * The player's lives. Any hit costs one life and clears all enemy fire;
 * the ship's {@see ShipEntry} flies it back in from the left, and it
 * blinks and ignores hits for a short time. When the last
 * life goes the ship leaves play until the player continues.
 */
final class PlayerLives extends Behaviour implements Damageable
{
    #[Header("Lives")]
    #[Tooltip("Lives at the start and after a continue. The difficulty can add more.")]
    #[Range(1, 9)]
    public int $startingLives = 3;
    #[Tooltip("Most lives the ship can hold; extra lives beyond it are not kept.")]
    #[Range(1, 9)]
    public int $maxLives = 5;

    #[Header("After a hit")]
    #[Tooltip("Seconds the ship blinks and ignores hits.")]
    #[Range(0.5, 5)]
    public float $invulnerableSeconds = 2.5;
    #[Tooltip("Seconds between the ship showing and hiding while it blinks.")]
    public float $blinkInterval = 0.08;

    /**
     * Lives left, the one in play included. Setting it, as when a run
     * carries into the next stage, keeps it between 1 and the most lives.
     */
    public int $lives {
        get => $this->livesLeft;
        set {
            $this->livesLeft = max(1, min($this->maxLives, $value));
        }
    }

    /** Whether hits are ignored right now. */
    public bool $isInvulnerable {
        get => $this->invulnerableTimeLeft > 0.0;
    }

    private int $livesLeft = 0;
    private float $invulnerableTimeLeft = 0.0;
    private float $blinkTimeLeft = 0.0;
    private ?SpriteRenderer $sprite = null;

    public function awake(): void
    {
        $this->livesLeft = $this->fullLives();
    }

    public function onEnable(): void
    {
        $this->onEvent(GameEventType::ExtraLifeEarned->value, function (): void {
            if ($this->livesLeft > 0) {
                $this->livesLeft = min($this->maxLives, $this->livesLeft + 1);
            }
        });
    }

    public function start(): void
    {
        $this->sprite = $this->gameObject->getComponent(SpriteRenderer::class);
    }

    public function update(): void
    {
        if (!$this->isInvulnerable) {
            return;
        }

        $step = Time::deltaTime();
        $this->invulnerableTimeLeft -= $step;
        $this->blinkTimeLeft -= $step;

        if (!$this->isInvulnerable) {
            $this->setShipVisible(true);
        } elseif ($this->blinkTimeLeft <= 0.0) {
            $this->setShipVisible(!($this->sprite?->enabled ?? true));
            $this->blinkTimeLeft = $this->blinkInterval;
        }
    }

    public function takeDamage(int $amount, DamageKind $kind): void
    {
        if ($this->isInvulnerable || $this->livesLeft <= 0) {
            return;
        }

        $this->livesLeft--;
        $this->emitEvent(GameEventType::PlayerLifeLost->value, new PlayerLifeLost($this->livesLeft));
        $this->emitEvent(GameEventType::EnemyFireCleared->value, new EnemyFireCleared());

        if ($this->livesLeft <= 0) {
            $this->gameObject->setActive(false);
            return;
        }

        $this->invulnerableTimeLeft = $this->invulnerableSeconds;
        $this->blinkTimeLeft = 0.0;
    }

    /**
     * Brings the ship back with full lives after the last one was lost, as
     * when the player takes a continue. The ship blinks and ignores hits for
     * a moment, as after any hit.
     */
    public function continuePlay(): void
    {
        $this->livesLeft = $this->fullLives();
        $this->gameObject->setActive(true);
        $this->invulnerableTimeLeft = $this->invulnerableSeconds;
        $this->blinkTimeLeft = 0.0;
        $this->emitEvent(GameEventType::PlayerContinued->value, new PlayerContinued($this->livesLeft));
    }
    private function setShipVisible(bool $visible): void
    {
        if ($this->sprite !== null) {
            $this->sprite->enabled = $visible;
        }
    }

    /** Starting lives plus any the difficulty adds. */
    private function fullLives(): int
    {
        return $this->startingLives + GameSettings::getDifficulty()->tier()->extraLives;
    }
}
