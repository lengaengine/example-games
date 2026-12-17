<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Audio\AudioSource;
use Lenga\Engine\Core\Behaviour;

/**
 * Plays the stage's sounds for hits, pickups, extra lives, the boss warning
 * and the boss and ship explosions when the matching game events happen.
 *
 * An enemy's explosion sound belongs to the explosion prefab it leaves, so
 * several explosions can sound at once.
 *
 * Give each sound its own Audio Source, for example on child objects, routed
 * through the mixer's sound effect channel. A sound left empty stays silent.
 */
final class ArcadeSounds extends Behaviour
{
    #[Header("Enemies")]
    #[Tooltip("The player's fire damages an enemy without destroying it.")]
    public ?AudioSource $enemyHit = null;

    #[Header("Boss")]
    #[Tooltip("An announced boss enters the stage.")]
    public ?AudioSource $bossWarning = null;
    #[Tooltip("A boss's destruction finishes.")]
    public ?AudioSource $bossExplosion = null;

    #[Header("Player")]
    #[Tooltip("The ship is destroyed.")]
    public ?AudioSource $playerExplosion = null;
    #[Tooltip("The ship picks up a power capsule or a score medal.")]
    public ?AudioSource $pickup = null;
    #[Tooltip("The score earns an extra life.")]
    public ?AudioSource $extraLife = null;

    public function onEnable(): void
    {
        $this->onEvent(GameEventType::EnemyHit->value, fn () => $this->enemyHit?->play());
        $this->onEvent(GameEventType::BossApproaching->value, fn () => $this->bossWarning?->play());
        $this->onEvent(GameEventType::BossDefeated->value, fn () => $this->bossExplosion?->play());
        $this->onEvent(GameEventType::PlayerLifeLost->value, fn (PlayerLifeLost $loss) => $this->playerExplosion?->play());
        $this->onEvent(GameEventType::PowerUpCollected->value, fn () => $this->pickup?->play());
        $this->onEvent(GameEventType::ScoreItemCollected->value, fn (ScoreItemCollected $item) => $this->pickup?->play());
        $this->onEvent(GameEventType::ExtraLifeEarned->value, fn () => $this->extraLife?->play());
    }
}
