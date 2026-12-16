<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Player;

use Blasters\Game\Scripts\Weapons\ChargeShot;
use Blasters\Game\Scripts\Weapons\Gun;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\RequireComponent;
use Lenga\Engine\Attributes\SerializeField;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\BoxCollider2D;
use Lenga\Engine\Core\Input;
use Lenga\Engine\Core\MathUtil;
use Lenga\Engine\Core\Rigidbody2D;
use Lenga\Engine\Core\SpriteAnimation;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\Core\Vector3;

#[RequireComponent(Rigidbody2D::class)]
final class PlayerController extends Behaviour
{
    /** How close to the back edge, in world units, the ship counts as pinned there. */
    private const float PINNED_TOLERANCE = 0.05;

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

    #[Header("Terrain")]
    #[Tooltip("Tag of the scenery that blocks the ship. Scenery that pins the ship against the back edge of the screen slides it out into open space, so the ship is never crushed.")]
    public string $terrainTag = 'Terrain';

    #[Header("Input")]
    public float $deadZone = 0.1;

    private ?Rigidbody2D $body = null;
    private ?BoxCollider2D $hitbox = null;
    private ?SpriteAnimation $animation = null;
    private ?Gun $gun = null;
    private ?ChargeShot $chargeShot = null;
    private bool $isBoosting = false;

    /** Whether the player is holding Boost this frame. */
    public bool $boosting {
        get => $this->isBoosting;
    }

    /** Whether the ship is flying in, with the player's input ignored until it arrives. */
    public bool $flyingIn {
        get => $this->flightTarget !== null;
    }

    private ?Vector3 $flightTarget = null;
    private float $flightTimeLeft = 0.0;

    public function awake(): void
    {
        $this->min ??= Vector2::zero();
        $this->max ??= Vector2::zero();
    }

    public function start(): void
    {
        $this->body = $this->gameObject->getComponent(Rigidbody2D::class);
        $this->hitbox = $this->gameObject->getComponent(BoxCollider2D::class);
        $this->animation = $this->gameObject->getComponent(SpriteAnimation::class);
        $this->gun = $this->gameObject->getComponent(Gun::class);
        $this->chargeShot = $this->gameObject->getComponent(ChargeShot::class);

        $this->minBoundary = new Vector3($this->min->x, $this->min->y, 0);
        $this->maxBoundary = new Vector3($this->max->x, $this->max->y, 0);
    }

    /**
     * Puts the ship at `$from` and flies it straight to `$to` over
     * `$seconds`, as when it enters a stage or comes back after a hit. The
     * player's input is ignored until it arrives. A new flight replaces one
     * under way.
     */
    public function flyIn(Vector3 $from, Vector3 $to, float $seconds): void
    {
        $this->transform->position = $from;
        $this->flightTarget = $to;
        $this->flightTimeLeft = max(0.0, $seconds);
        $this->direction = Vector2::zero();
        $this->isBoosting = false;
    }

    public function update(): void
    {
        // A pause menu or the continue countdown owns the controls while gameplay is
        // paused, and the ship flies itself while it flies in.
        if (Time::isGameplayPaused() || $this->flyingIn) {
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

        if ($this->flightTarget !== null) {
            $this->body->velocity = $this->flightVelocity($position, $step);

            return;
        }

        $speed = $this->speed * ($this->isBoosting ? $this->boostSpeedMultiplier : 1.0);

        // Scenery pinning the ship against the back edge takes over: the ship stops pressing
        // into it and slides out to the nearer open side.
        $escape = $this->escapeFromPinningTerrain($position);
        if ($escape !== 0.0) {
            $this->body->velocity = new Vector3(
                0,
                self::boundedSpeed($position->y, $escape * $speed, $this->minBoundary->y, $this->maxBoundary->y, $step),
                0
            );

            return;
        }

        $this->body->velocity = new Vector3(
            self::boundedSpeed($position->x, $this->direction->x * $speed, $this->minBoundary->x, $this->maxBoundary->x, $step),
            self::boundedSpeed($position->y, $this->direction->y * $speed, $this->minBoundary->y, $this->maxBoundary->y, $step),
            0
        );
    }

    /**
     * The velocity that brings the ship to the end of its flight in the time
     * left, arriving exactly on the last step. The player steers again from
     * the step after.
     */
    private function flightVelocity(Vector3 $position, float $step): Vector3
    {
        $target = $this->flightTarget;
        $span = max($this->flightTimeLeft, $step);
        $this->flightTimeLeft -= $step;
        if ($this->flightTimeLeft <= 0.0) {
            $this->flightTarget = null;
        }

        if ($span <= 0.0) {
            return Vector3::zero();
        }

        return new Vector3(($target->x - $position->x) / $span, ($target->y - $position->y) / $span, 0.0);
    }

    /**
     * The vertical direction (-1 or 1) that takes the ship out from scenery
     * pinning it against the back edge of its bounds, or 0 when nothing pins it.
     *
     * Scenery pins the ship when the ship is at the back edge and a terrain
     * piece it touches lies ahead of it. The ship leaves past whichever end of
     * that piece is nearer and still inside its bounds.
     */
    private function escapeFromPinningTerrain(Vector3 $position): float
    {
        if ($this->hitbox === null || $this->terrainTag === '' || $position->x > $this->minBoundary->x + self::PINNED_TOLERANCE) {
            return 0.0;
        }

        $shipHalfHeight = self::halfExtents($this->hitbox)->y;
        $nearest = null;

        foreach ($this->hitbox->getContacts(false) as $contact) {
            $piece = $contact->collider;
            if (!$piece instanceof BoxCollider2D || !$piece->gameObject->compareTag($this->terrainTag)) {
                continue;
            }

            $center = self::worldCenter($piece);
            $half = self::halfExtents($piece);
            if ($center->x - $half->x <= $position->x) {
                // Scenery beside or behind the ship, such as the floor under it, does not pin it.
                continue;
            }

            foreach ([$center->y - $half->y - $shipHalfHeight, $center->y + $half->y + $shipHalfHeight] as $exitY) {
                if ($exitY < $this->minBoundary->y || $exitY > $this->maxBoundary->y) {
                    continue;
                }

                if ($nearest === null || abs($exitY - $position->y) < abs($nearest - $position->y)) {
                    $nearest = $exitY;
                }
            }
        }

        if ($nearest === null) {
            return 0.0;
        }

        return $nearest < $position->y ? -1.0 : 1.0;
    }

    private static function worldCenter(BoxCollider2D $collider): Vector3
    {
        $scale = $collider->transform->lossyScale;
        $position = $collider->transform->position;

        return new Vector3(
            $position->x + ($collider->offset->x * $scale->x),
            $position->y + ($collider->offset->y * $scale->y),
            0
        );
    }

    private static function halfExtents(BoxCollider2D $collider): Vector3
    {
        $scale = $collider->transform->lossyScale;

        return new Vector3(
            abs($collider->size->x * $scale->x) / 2,
            abs($collider->size->y * $scale->y) / 2,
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
