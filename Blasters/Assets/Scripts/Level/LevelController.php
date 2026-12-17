<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Level;

use Blasters\Game\Scripts\Arcade\GameEventType;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\ListOf;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Camera;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Input;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\Transform;
use Lenga\Engine\Core\Vector3;

final class LevelController extends Behaviour
{
    /** World units per second, as seen on the play plane. */
    #[Header("Starfield")]
    #[Range(0.25, 4)]
    public float $scrollSpeed = 1.6667;

    #[Range(0, 1)]
    public float $reverseScrollMultiplier = 0.35;

    #[Range(1, 5)]
    public float $boostScrollMultiplier = 2.6;

    #[Tooltip("Seconds the starfield takes to reach a new speed the stage sets.")]
    #[Range(0, 5)]
    public float $stageScrollChangeSeconds = 1.5;

    #[Header("Layers")]
    #[Tooltip("The scenery layers that scroll with the starfield, each at its own speed.")]
    #[ListOf(ParallaxLayer::class)]
    public array $parallaxLayers = [];

    /**
     * Each layer's transform, and how far it moves in the world for every
     * unit the starfield scrolls.
     *
     * @var list<array{transform: Transform, worldUnitsPerUnit: float}>
     */
    private array $layers = [];

    /** The stage's scroll multiplier now, and the change it is easing through. */
    private float $stageScrollMultiplier = 1.0;
    private float $stageScrollFrom = 1.0;
    private float $stageScrollTarget = 1.0;
    private float $stageScrollElapsed = 0.0;

    public function start(): void
    {
        $camera = Camera::getMain();
        foreach ($this->parallaxLayers as $parallaxLayer) {
            if (!$parallaxLayer instanceof ParallaxLayer || $parallaxLayer->layer === null) {
                continue;
            }

            $this->layers[] = [
                "transform" => $parallaxLayer->layer->transform,
                "worldUnitsPerUnit" => $parallaxLayer->speed * self::worldUnitsPerPlaneUnit($parallaxLayer->layer, $camera),
            ];
        }
    }

    /**
     * Sets how fast the stage scrolls, as a multiple of the normal speed. The
     * starfield eases to it over the stage scroll change time. Boost never
     * scrolls slower than the stage, and it does not move a stage that has
     * stopped, as for a boss fight.
     */
    public function changeStageScroll(float $multiplier): void
    {
        $this->stageScrollFrom = $this->stageScrollMultiplier;
        $this->stageScrollTarget = max(0.0, $multiplier);
        $this->stageScrollElapsed = 0.0;
    }

    public function onEnable(): void
    {
        $this->onEvent(
            GameEventType::StageScrollRequested->value,
            fn (StageScrollRequested $request) => $this->changeStageScroll($request->multiplier)
        );
    }

    public function update(): void
    {
        $this->easeStageScroll();

        $horizontal = Input::getAxisRaw("Horizontal");
        $isBoosting = Input::getAxisRaw("Boost") > 0.0;

        $scrollMultiplier = $this->stageScrollMultiplier;
        if ($isBoosting) {
            // Boost speeds up a moving stage; a stage slowing to a stop takes Boost down with it.
            $scrollMultiplier = max($scrollMultiplier, $this->boostScrollMultiplier * min(1.0, $scrollMultiplier));
        } elseif ($horizontal < 0.0) {
            $scrollMultiplier *= $this->reverseScrollMultiplier;
        }

        $scrollDistance = $this->scrollSpeed * $scrollMultiplier * Time::deltaTime();
        if ($scrollDistance <= 0.0) {
            return;
        }

        foreach ($this->layers as $layer) {
            $position = $layer['transform']->localPosition;
            $layer['transform']->localPosition = new Vector3(
                $position->x - ($scrollDistance * $layer['worldUnitsPerUnit']),
                $position->y,
                $position->z,
            );
        }
    }

    private function easeStageScroll(): void
    {
        if ($this->stageScrollMultiplier === $this->stageScrollTarget) {
            return;
        }

        $this->stageScrollElapsed += Time::deltaTime();
        $progress = $this->stageScrollChangeSeconds > 0.0
            ? min(1.0, $this->stageScrollElapsed / $this->stageScrollChangeSeconds)
            : 1.0;
        $eased = $progress * $progress * (3.0 - 2.0 * $progress);
        $this->stageScrollMultiplier = $progress >= 1.0
            ? $this->stageScrollTarget
            : $this->stageScrollFrom + ($this->stageScrollTarget - $this->stageScrollFrom) * $eased;
    }

    /**
     * How far a layer moves in the world to look as if it moved one unit on
     * the play plane. Under a perspective 2D camera a layer at depth is
     * drawn smaller by eye / (eye + depth), where eye is the camera's
     * distance to the play plane, so it moves that much farther. A child of
     * the camera, and any layer under an orthographic camera, moves one unit.
     */
    private static function worldUnitsPerPlaneUnit(GameObject $layer, ?Camera $camera): float
    {
        if ($camera === null || $camera->projection !== 'Perspective') {
            return 1.0;
        }
        $cameraObject = $camera->gameObject;
        $parent = $layer->transform->parent;
        if ($parent !== null && $parent->gameObject->getInstanceId() === $cameraObject->getInstanceId()) {
            return 1.0;
        }

        $eye = $camera->orthographicSize / tan(deg2rad($camera->fieldOfView) / 2.0);
        // A camera at positive Z looks toward -Z, so depth grows toward -Z.
        $viewDirection = $cameraObject->transform->position->z > 0.0 ? -1.0 : 1.0;
        $depth = $layer->transform->position->z * $viewDirection;

        return ($eye + $depth) / $eye;
    }
}
