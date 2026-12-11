<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Menus;

use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Vector2;
use Lenga\Engine\SceneManagement\Scene;
use Lenga\Engine\Tweening\EasingFunction;
use Lenga\Engine\Tweening\LoopMode;
use Lenga\Engine\Tweening\Tween;
use Lenga\Engine\Tweening\TweenOptions;
use Lenga\Engine\UI\UIElement;

/**
 * The title screen's motion: the Wordmark fades in when the title opens, the
 * Start Button pulses gently while Press Start shows, and the Background
 * drifts slowly behind everything. The Wordmark also glides between its Press
 * Start placement and its smaller menu placement.
 *
 * Add it to the same object as {@see TitleMenu}, which tells it which screen
 * shows. Everything else stays still. Make the Background larger than the
 * canvas by at least the drift on each side, so its edges never show.
 */
final class TitleMotion extends Behaviour
{
    private const string GROUP = 'title-motion';
    private const string PULSE_GROUP = 'title-motion-pulse';

    #[Header("Elements")]
    public string $canvasName = 'Menu';
    public string $wordmarkName = 'Wordmark';
    public string $startButtonName = 'Start Button';
    public string $backgroundName = 'Background';

    #[Header("Wordmark")]
    #[Tooltip("Seconds the Wordmark takes to fade in when the title opens.")]
    public float $wordmarkFadeSeconds = 0.8;
    #[Tooltip("Where the Wordmark sits on the menu screens. Leave empty to keep the scene's placement.")]
    public ?Vector2 $menuWordmarkPosition = null;
    #[Tooltip("The Wordmark's size on the menu screens. Leave empty to keep the scene's size.")]
    public ?Vector2 $menuWordmarkSize = null;
    #[Tooltip("Seconds the Wordmark takes to move between placements.")]
    public float $wordmarkMoveSeconds = 0.25;

    #[Header("Press Start pulse")]
    #[Tooltip("Seconds from full to faint, and the same back.")]
    public float $pulseSeconds = 1.2;
    #[Tooltip("The Start Button's faintest alpha, from 0 to 1.")]
    public float $pulseLowAlpha = 0.45;

    #[Header("Background drift")]
    #[Tooltip("How far the Background drifts each way, in canvas pixels.")]
    public float $driftX = 14.0;
    public float $driftY = 6.0;
    #[Tooltip("Seconds for one drift from one side to the other.")]
    public float $driftSeconds = 22.0;

    private ?UIElement $wordmark = null;
    private ?UIElement $startButton = null;
    private ?Vector2 $startWordmarkPosition = null;
    private ?Vector2 $startWordmarkSize = null;
    private ?TitleView $view = null;

    public function awake(): void
    {
        $canvas = Scene::getActive()?->findCanvas($this->canvasName);
        $this->wordmark = $canvas?->findElementByName($this->wordmarkName);
        $this->startButton = $canvas?->findElementByName($this->startButtonName);
        $this->startWordmarkPosition = $this->wordmark?->rectTransform->anchoredPosition;
        $this->startWordmarkSize = $this->wordmark?->rectTransform->sizeDelta;

        if ($this->wordmark !== null) {
            Tween::uiGroupAlphaTo($this->wordmark, 1.0, $this->wordmarkFadeSeconds, $this->options(), 0.0);
        }

        $background = $canvas?->findElementByName($this->backgroundName);
        if ($background !== null && $this->driftSeconds > 0.0) {
            $centre = $background->rectTransform->anchoredPosition;
            Tween::uiMoveTo(
                $background,
                new Vector2($centre->x + $this->driftX, $centre->y + $this->driftY),
                $this->driftSeconds,
                $this->options()->ease(EasingFunction::EaseInOutSine)->loop(-1, LoopMode::PingPong),
                new Vector2($centre->x - $this->driftX, $centre->y - $this->driftY),
            );
        }
    }

    /** Called by {@see TitleMenu} each time another screen shows. */
    public function showView(TitleView $view): void
    {
        if ($view === $this->view) {
            return;
        }

        $this->view = $view;
        $this->placeWordmark($view);
        $this->pulse($view === TitleView::Start);
    }

    public function onDestroy(): void
    {
        Tween::cancelGroup(self::PULSE_GROUP);
        Tween::cancelGroup(self::GROUP);
    }

    private function placeWordmark(TitleView $view): void
    {
        if ($this->wordmark === null) {
            return;
        }

        $menu = $view->hasMenuControls();
        $position = $menu ? $this->menuWordmarkPosition : $this->startWordmarkPosition;
        $size = $menu ? $this->menuWordmarkSize : $this->startWordmarkSize;
        if ($position !== null) {
            Tween::uiMoveTo($this->wordmark, $position, $this->wordmarkMoveSeconds, $this->options()->replace());
        }
        if ($size !== null) {
            Tween::uiSizeTo($this->wordmark, $size, $this->wordmarkMoveSeconds, $this->options()->replace());
        }
    }

    private function pulse(bool $on): void
    {
        Tween::cancelGroup(self::PULSE_GROUP);
        if ($this->startButton === null) {
            return;
        }

        $this->startButton->group->alpha = 1.0;
        if ($on && $this->pulseSeconds > 0.0) {
            Tween::uiGroupAlphaTo(
                $this->startButton,
                $this->pulseLowAlpha,
                $this->pulseSeconds,
                $this->options()->group(self::PULSE_GROUP)->ease(EasingFunction::EaseInOutSine)->loop(-1, LoopMode::PingPong),
            );
        }
    }

    private function options(): TweenOptions
    {
        return TweenOptions::make()->unscaled()->group(self::GROUP);
    }
}
