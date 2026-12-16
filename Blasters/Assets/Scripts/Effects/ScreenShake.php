<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Effects;

use Blasters\Game\Scripts\Arcade\BossDefeated;
use Blasters\Game\Scripts\Arcade\BossPhaseBroken;
use Blasters\Game\Scripts\Arcade\PlayerLifeLost;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\CameraRig;
use Lenga\Engine\Core\Vector2;

/**
 * Shakes the camera when the player loses a life, when a boss breaks between
 * phases and when a boss blows up.
 * Ordinary hits and kills do not shake it, so bullets stay easy to read.
 *
 * Put it on the camera with a Camera Rig.
 */
final class ScreenShake extends Behaviour
{
    #[Header("Life lost")]
    #[Tooltip("Furthest the view moves, in world units. 0 turns this shake off.")]
    public float $lifeLostStrength = 0.15;
    #[Tooltip("Seconds it takes to settle.")]
    public float $lifeLostDuration = 0.35;

    #[Header("Boss destroyed")]
    #[Tooltip("Furthest the view moves, in world units. 0 turns this shake off.")]
    public float $bossStrength = 0.35;
    #[Tooltip("Seconds it takes to settle.")]
    public float $bossDuration = 0.9;

    #[Header("Boss phase break")]
    #[Tooltip("Furthest the view moves when a boss breaks into a new phase, in world units. 0 turns this shake off.")]
    public float $phaseStrength = 0.25;
    #[Tooltip("Seconds it takes to settle.")]
    public float $phaseDuration = 0.5;

    private ?CameraRig $rig = null;

    public function awake(): void
    {
        $this->rig = $this->gameObject->getComponent(CameraRig::class);
    }

    public function onEnable(): void
    {
        $this->onEvent(PlayerLifeLost::EVENT, fn () => $this->shake($this->lifeLostStrength, $this->lifeLostDuration));
        $this->onEvent(BossPhaseBroken::EVENT, fn () => $this->shake($this->phaseStrength, $this->phaseDuration));
        $this->onEvent(BossDefeated::EVENT, fn () => $this->shake($this->bossStrength, $this->bossDuration));
    }

    private function shake(float $strength, float $duration): void
    {
        if ($strength > 0.0 && $duration > 0.0) {
            $this->rig?->shake(new Vector2($strength, $strength), $duration);
        }
    }
}
