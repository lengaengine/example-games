<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * The game-wide events Blasters sends through the engine's event bus.
 *
 * Send one with `$this->emitEvent(GameEventType::BossDefeated->value)` and
 * listen with `$this->onEvent(GameEventType::BossDefeated->value, ...)`.
 * Events that carry data send a payload object, named on each case.
 */
enum GameEventType: string
{
    /**
     * Sent to change how fast the stage scrolls, as when a boss carried in by the scenery
     * reaches its position and the stage stops for the fight. The {@see LevelController} eases
     * to it. Payload: {@see \Blasters\Game\Scripts\Level\StageScrollRequested}.
     */
    case StageScrollRequested = 'blasters.stage.scroll-requested';

    /**
     * Sent when a stage is over: it is cleared and its tally has shown, or GAME OVER has shown.
     * Payload: {@see StageEnded}.
     */
    case StageEnded = 'blasters.stage.ended';

    /**
     * Sent each time the player loses a life. Payload: {@see PlayerLifeLost}.
     */
    case PlayerLifeLost = 'blasters.player.life-lost';

    /**
     * Sent when the player takes a continue after losing the last life. Payload: {@see PlayerContinued}.
     */
    case PlayerContinued = 'blasters.player.continued';

    /**
     * Sent when the score passes an extra life threshold.
     */
    case ExtraLifeEarned = 'blasters.extraLife.earned';

    /**
     * Sent each time a shot hits something it can damage. Payload: {@see ShotLanded}.
     */
    case ShotLanded = 'blasters.shot.landed';

    /**
     * Sent when the player's fire damages an enemy without destroying it.
     */
    case EnemyHit = 'blasters.enemy.hit';

    /**
     * Sent when the player destroys an enemy. Payload: {@see EnemyDestroyed}.
     */
    case EnemyDestroyed = 'blasters.enemy.destroyed';

    /**
     * Sent when every enemy bullet on screen should vanish: when the player loses a life, at
     * boss phase changes and when a boss is destroyed. Projectiles marked clearable remove
     * themselves. Payload: {@see EnemyFireCleared}.
     */
    case EnemyFireCleared = 'blasters.enemy-fire.cleared';

    /**
     * Sent when the ship picks up a power capsule.
     */
    case PowerUpCollected = 'blasters.power-up.collected';

    /**
     * Sent when the ship picks up a score item. Payload: {@see ScoreItemCollected}.
     */
    case ScoreItemCollected = 'blasters.score-item.collected';

    /**
     * Sent when an announced boss comes into view, before it reaches its station and starts to
     * fight.
     */
    case BossApproaching = 'blasters.boss.approaching';

    /**
     * Sent when a boss arrives and whenever its health changes. Payload: {@see BossHealthChanged}.
     */
    case BossHealthChanged = 'blasters.boss.health-changed';

    /**
     * Sent when a boss that breaks between phases starts a new phase, so the screen can flash
     * and shake.
     */
    case BossPhaseBroken = 'blasters.boss.phase-broken';

    /**
     * Sent when a stage's boss runs out of health and starts to break up. Every other enemy
     * still in play is destroyed with it, so nothing is left to hit the ship once the boss is
     * beaten. {@see GameEventType::BossDefeated} follows when the break-up has finished.
     */
    case BossBreakingUp = 'blasters.boss.breaking-up';

    /**
     * Sent when a boss's destruction has finished playing and the stage can end.
     */
    case BossDefeated = 'blasters.boss.defeated';

    /**
     * Sent when the player moves a volume slider, so the sound already playing follows it at
     * once.
     */
    case VolumeChanged = 'blasters.settings.volume-changed';
}
