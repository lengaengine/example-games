<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Player;

use Blasters\Game\Scripts\Weapons\ChargeShot;
use Blasters\Game\Scripts\Weapons\Gun;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\SerializeField;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Input;
use Lenga\Engine\Core\MathUtil;
use Lenga\Engine\Core\Rigidbody2D;
use Lenga\Engine\Core\SpriteAnimation;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;

final class PlayerController extends Behaviour
{
    #[Header("Movement")]
    #[Range(5, 20)]
    public float $speed = 5.0;
    #[Tooltip("Speed multiplier while Boost is held.")]
    #[Range(1, 2)]
    public float $boostSpeedMultiplier = 1.35;
    #[SerializeField] private ?Vector2 $direction = null;

    #[Header("Bounds")]
    public ?Vector2 $min = null;
    public ?Vector2 $max = null;

    private ?Vector3 $minBoundary = null;
    private ?Vector3 $maxBoundary = null;

    #[Header("Input")]
    public float $deadZone = 0.1;

    private ?Rigidbody2D $body = null;
    private ?SpriteAnimation $animation = null;
    private ?Gun $gun = null;
    private ?ChargeShot $chargeShot = null;
    private bool $isBoosting = false;

    /** Whether the player is holding Boost this frame. */
    public bool $boosting {
        get => $this->isBoosting;
    }

    public function awake(): void
    {
        $this->min ??= Vector2::zero();
        $this->max ??= Vector2::zero();
    }

    public function start(): void
    {
        $this->body = $this->gameObject->getComponent(Rigidbody2D::class);
        $this->animation = $this->gameObject->getComponent(SpriteAnimation::class);
        $this->gun = $this->gameObject->getComponent(Gun::class);
        $this->chargeShot = $this->gameObject->getComponent(ChargeShot::class);

        $this->minBoundary = new Vector3($this->min->x, $this->min->y, 0);
        $this->maxBoundary = new Vector3($this->max->x, $this->max->y, 0);
    }

    public function update(): void
    {
        // A pause menu or the continue countdown owns the controls while gameplay is paused.
        if (Time::isGameplayPaused()) {
            return;
        }

        $h = Input::getAxisRaw("Horizontal");
        $v = Input::getAxisRaw("Vertical");
        $this->isBoosting = Input::getAxisRaw("Boost") > 0.0;
        $input = new Vector2($h, $v);
        $this->direction = $input->magnitude < $this->deadZone ? Vector2::zero() : $input->normalized;

        // Holding Fire keeps the Blaster firing and charges a bolt. The bolt goes once Fire is
        // no longer held, including when it was let go during a pause.
        if (Input::getButton("Fire")) {
            $this->gun?->fire();
            $this->chargeShot?->hold();
        } elseif ($this->chargeShot?->holding) {
            $this->chargeShot->release();
        }

        if ($this->animation) {
            $this->animation->setFloat("HorizontalDirection", $h);
            $this->animation->setFloat("VerticalDirection", $v);
            $this->animation->setBool("IsBoosting", $this->isBoosting);
        }
    }

    public function fixedUpdate(): void
    {
        $step = Time::fixedDeltaTime();
        $position = $this->transform->position;
        $speed = $this->speed * ($this->isBoosting ? $this->boostSpeedMultiplier : 1.0);

        $this->body->velocity = new Vector3(
            self::boundedSpeed($position->x, $this->direction->x * $speed, $this->minBoundary->x, $this->maxBoundary->x, $step),
            self::boundedSpeed($position->y, $this->direction->y * $speed, $this->minBoundary->y, $this->maxBoundary->y, $step),
            0
        );
    }

    /**
     * The speed along one axis that keeps the ship inside its bounds: the
     * requested speed, slowed so this physics step ends exactly on the
     * boundary it would otherwise cross.
     */
    private static function boundedSpeed(float $position, float $speed, float $min, float $max, float $step): float
    {
        if ($step <= 0.0) {
            return 0.0;
        }

        $target = MathUtil::clamp($position + ($speed * $step), $min, $max);

        return ($target - $position) / $step;
    }
}
