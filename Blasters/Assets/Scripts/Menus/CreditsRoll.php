<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Menus;

use Generator;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\ListOf;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Input;
use Lenga\Engine\Core\Signal;
use Lenga\Engine\Core\Time;
use Lenga\Engine\Core\WaitForSecondsRealtime;
use Lenga\Engine\SceneManagement\SceneManager;
use Lenga\Engine\Tweening\Tween;
use Lenga\Engine\UI\Text;
use Lenga\Engine\UI\UIElement;

/**
 * Shows the credits one page at a time inside a frame, fading each page in
 * and out. A page moves on by itself after Page Seconds, or sooner when the
 * player presses Fire; every page stays at least Minimum Page Seconds, so a
 * press carried over from play cannot skip them all.
 *
 * The ending plays it on start and then loads the high score screen; the
 * Title plays it from Options with {@see CreditsRoll::play()} and listens to
 * {@see CreditsRoll::$onFinished}.
 */
final class CreditsRoll extends Behaviour
{
    #[Header("Frame")]
    #[Tooltip("Holds the page; shown while the credits play.")]
    public ?UIElement $frame = null;
    #[Tooltip("Holds the heading and the lines, and fades between pages.")]
    public ?UIElement $page = null;
    public ?Text $headingLabel = null;
    public ?Text $bodyLabel = null;

    #[Header("Pages")]
    /** @var array<int, CreditsPage> */
    #[ListOf(CreditsPage::class)]
    public array $pages = [];
    #[Tooltip("Seconds a page shows before the next one, unless the player moves on sooner.")]
    public float $pageSeconds = 4.0;
    #[Tooltip("Seconds every page shows before Fire can move on.")]
    public float $minimumPageSeconds = 0.35;
    #[Tooltip("Seconds each page takes to fade in and out.")]
    public float $fadeSeconds = 0.25;

    #[Header("Input")]
    #[Tooltip("Input that moves to the next page.")]
    public string $fireInput = 'Fire';
    #[Tooltip("Input that ends the credits at once. Empty lets nothing end them early.")]
    public string $cancelInput = '';

    #[Header("Playing")]
    #[Tooltip("Plays the credits as the scene starts, as the ending does.")]
    public bool $playOnStart = false;
    #[Tooltip("Scene loaded when the credits end. Empty stays in this scene.")]
    public string $nextScene = '';

    /** Dispatched when the credits end, whether they ran out or were ended early. */
    public Signal $onFinished;

    private int $pageIndex = -1;
    private float $pageShownAt = 0.0;

    /** Whether the credits are showing. */
    public bool $isPlaying {
        get => $this->pageIndex >= 0;
    }

    public function awake(): void
    {
        $this->onFinished = $this->createSignal();
    }

    public function start(): void
    {
        $this->setFrameVisible(false);
        if ($this->playOnStart) {
            $this->play();
        }
    }

    /** Starts the credits from the first page. */
    public function play(): void
    {
        if ($this->pages === []) {
            $this->finish();

            return;
        }

        $this->setFrameVisible(true);
        $this->showPage(0);
    }

    /** Ends the credits at once. */
    public function stop(): void
    {
        if ($this->isPlaying) {
            $this->finish();
        }
    }

    public function update(): void
    {
        if (!$this->isPlaying) {
            return;
        }

        if ($this->cancelInput !== '' && Input::getButtonDown($this->cancelInput)) {
            $this->finish();

            return;
        }

        $shownFor = Time::unscaledTime() - $this->pageShownAt;
        $moveOn = $shownFor >= $this->pageSeconds
            || ($shownFor >= $this->minimumPageSeconds && Input::getButtonDown($this->fireInput));
        if (!$moveOn) {
            return;
        }

        if ($this->pageIndex + 1 < count($this->pages)) {
            $this->showPage($this->pageIndex + 1);
        } else {
            $this->finish();
        }
    }

    private function showPage(int $index): void
    {
        $first = $this->pageIndex < 0;
        $this->pageIndex = $index;
        $this->pageShownAt = Time::unscaledTime();
        $this->startCoroutine($this->turnTo($index, $first));
    }

    /** Fades the shown page out, unless it is the first, then fades the new page in. */
    private function turnTo(int $index, bool $first): Generator
    {
        if (!$first && $this->page !== null && $this->fadeSeconds > 0.0) {
            Tween::uiGroupAlphaTo($this->page, 0.0, $this->fadeSeconds);
            yield new WaitForSecondsRealtime($this->fadeSeconds);
        }

        if ($this->pageIndex !== $index) {
            return;
        }

        $page = $this->pages[$index];
        if ($this->headingLabel !== null) {
            $this->headingLabel->text = $page->heading;
        }
        if ($this->bodyLabel !== null) {
            $this->bodyLabel->text = $page->body;
        }
        if ($this->page !== null) {
            Tween::uiGroupAlphaTo($this->page, 1.0, $this->fadeSeconds, from: 0.0);
        }
    }

    private function finish(): void
    {
        $this->pageIndex = -1;
        $this->setFrameVisible(false);
        $this->onFinished->dispatch();
        if ($this->nextScene !== '') {
            SceneManager::loadScene($this->nextScene);
        }
    }

    private function setFrameVisible(bool $visible): void
    {
        if ($this->frame !== null) {
            $this->frame->visible = $visible;
        }
    }
}
