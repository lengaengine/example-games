<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Player\PlayerLives;
use Blasters\Game\Scripts\Weapons\Gun;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Color;
use Lenga\Engine\UI\Image;
use Lenga\Engine\UI\Text;
use Lenga\Engine\UI\UIElement;

/**
 * Shows the score, the chain multiplier, the lives left and the Blaster's
 * power level on the HUD canvas.
 *
 * Put it on the object that holds the {@see ScoreKeeper}. Lives show as the
 * children of the lives panel: one ship icon per life, so give the panel as
 * many icons as a player can hold. The Blaster gauge lights the first pips of
 * its panel up to the Gun's power level. Everything is only redrawn when its value
 * changes.
 */
final class ArcadeHud extends Behaviour
{
    #[Header("Labels")]
    public ?Text $scoreLabel = null;
    public ?Text $multiplierLabel = null;

    #[Header("Lives")]
    #[Tooltip("Panel whose child images are the life icons, one per life.")]
    public ?UIElement $livesPanel = null;

    #[Header("Blaster gauge")]
    #[Tooltip("Panel whose child images are the power pips, weakest first.")]
    public ?UIElement $blasterPanel = null;
    #[Tooltip("Colour of a pip at or below the current power level.")]
    public Color $litPipColor;
    #[Tooltip("Colour of a pip above the current power level.")]
    public Color $unlitPipColor;

    #[Header("Player")]
    public ?PlayerLives $playerLives = null;
    public ?Gun $gun = null;

    private ?ScoreKeeper $scoreKeeper = null;
    /** @var list<UIElement> */
    private array $lifeIcons = [];
    /** @var list<Image> */
    private array $blasterPips = [];
    private ?int $shownScore = null;
    private ?int $shownMultiplier = null;
    private ?int $shownLives = null;
    private ?int $shownPowerLevel = null;

    public function start(): void
    {
        $this->scoreKeeper = $this->gameObject->getComponent(ScoreKeeper::class);
        $this->lifeIcons = $this->livesPanel?->getChildren() ?? [];
        $this->blasterPips = array_values(array_filter(
            $this->blasterPanel?->getChildren() ?? [],
            static fn (UIElement $element): bool => $element instanceof Image,
        ));

        $this->showLives($this->playerLives?->lives ?? 0);
    }

    public function update(): void
    {
        $this->showPowerLevel($this->gun?->level ?? 0);
        $this->showLives($this->playerLives?->lives ?? 0);

        if ($this->scoreKeeper === null) {
            return;
        }

        $score = $this->scoreKeeper->score;
        if ($score !== $this->shownScore && $this->scoreLabel !== null) {
            $this->scoreLabel->text = number_format($score);
            $this->shownScore = $score;
        }

        $multiplier = $this->scoreKeeper->multiplier;
        if ($multiplier !== $this->shownMultiplier && $this->multiplierLabel !== null) {
            $this->multiplierLabel->text = 'x' . $multiplier;
            $this->shownMultiplier = $multiplier;
        }
    }

    private function showLives(int $lives): void
    {
        if ($lives === $this->shownLives) {
            return;
        }

        foreach ($this->lifeIcons as $index => $icon) {
            $icon->visible = $index < $lives;
        }
        $this->shownLives = $lives;
    }

    private function showPowerLevel(int $level): void
    {
        if ($level === $this->shownPowerLevel) {
            return;
        }

        foreach ($this->blasterPips as $index => $pip) {
            $pip->color = $index < $level ? $this->litPipColor : $this->unlitPipColor;
        }
        $this->shownPowerLevel = $level;
    }
}
