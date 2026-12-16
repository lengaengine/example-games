<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Level;

use Blasters\Game\Scripts\Player\PlayerController;
use Generator;
use LogicException;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Range;
use Lenga\Engine\Attributes\RequireComponent;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\Core\Rigidbody2D;
use Lenga\Engine\Core\Vector3;
use Lenga\Engine\Core\WaitForSeconds;
use Lenga\Engine\Tweening\Tween;
use Lenga\Engine\UI\UIElement;

/**
 * Opens a stage: the ship flies in from the left while the stage's name
 * shows, then the player takes the controls.
 *
 * The name is "STAGE" and the stage number set on the {@see StageDirector}
 * on the same object. Assign the ship and the Text that shows the name in the
 * Inspector.
 */
#[RequireComponent(StageDirector::class)]
final class StageIntro extends Behaviour
{
    #[Header("Ship")]
    #[Tooltip("The player's ship, which flies in.")]
    public ?GameObject $ship = null;
    #[Tooltip("World units left of its place in the scene where the ship starts.")]
    public float $entryDistance = 5.0;
    #[Tooltip("Seconds the ship takes to fly in.")]
    #[Range(0.2, 4)]
    public float $flightSeconds = 1.2;

    #[Header("Stage name")]
    #[Tooltip("Text that shows the stage's name, filled in from the stage number on the Stage Director.")]
    public ?UIElement $label = null;
    #[Tooltip("Seconds the name shows before it fades.")]
    #[Range(0.5, 5)]
    public float $labelSeconds = 2.0;
    #[Tooltip("Seconds the name takes to fade in, and again to fade out.")]
    #[Range(0.1, 2)]
    public float $fadeSeconds = 0.35;

    public function start(): void
    {
        if ($this->label !== null) {
            $this->startCoroutine($this->showLabel($this->label));
        }

        $body = $this->ship?->getComponent(Rigidbody2D::class);
        if ($this->ship !== null && $body !== null) {
            $this->startCoroutine($this->flyIn($this->ship, $body));
        }
    }

    private function showLabel(UIElement $label): Generator
    {
        $director = $this->gameObject->getComponent(StageDirector::class)
            ?? throw new LogicException('StageIntro needs a StageDirector on the same object.');
        $label->text = sprintf('STAGE %d', $director->stageNumber);
        $label->visible = true;
        Tween::uiGroupAlphaTo($label, 1.0, $this->fadeSeconds, from: 0.0);
        yield new WaitForSeconds($this->fadeSeconds + $this->labelSeconds);
        Tween::uiGroupAlphaTo($label, 0.0, $this->fadeSeconds);
        yield new WaitForSeconds($this->fadeSeconds);
        $label->visible = false;
    }

    private function flyIn(GameObject $ship, Rigidbody2D $body): Generator
    {
        $controller = $ship->getComponent(PlayerController::class);
        $place = $ship->transform->position;
        if ($controller !== null) {
            $controller->enabled = false;
        }

        $ship->transform->position = new Vector3($place->x - $this->entryDistance, $place->y, $place->z);
        $body->velocity = new Vector3($this->entryDistance / $this->flightSeconds, 0.0, 0.0);
        yield new WaitForSeconds($this->flightSeconds);

        $body->velocity = Vector3::zero();
        if ($controller !== null) {
            $controller->enabled = true;
        }
    }
}
