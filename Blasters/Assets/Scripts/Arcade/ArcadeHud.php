<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Blasters\Game\Scripts\Player\PlayerLives;
use Blasters\Game\Scripts\Weapons\Gun;
use Lenga\Engine\Attributes\Header;
use Lenga\Engine\Attributes\Tooltip;
use Lenga\Engine\Core\Behaviour;
use Lenga\Engine\Core\Color;
use Lenga\Engine\Core\GameObject;
use Lenga\Engine\SceneManagement\Scene;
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
    public string $canvasName = 'HUD';
    public string $scoreLabelName = 'Score Label';
    public string $multiplierLabelName = 'Multiplier Label';

    #[Header("Lives")]
    #[Tooltip("Panel whose child images are the life icons, one per life.")]
    public string $livesPanelName = 'Lives Panel';

    #[Header("Blaster gauge")]
    #[Tooltip("Panel whose child images are the power pips, weakest first.")]
    public string $blasterPanelName = 'Blaster Panel';
    #[Tooltip("Colour of a pip at or below the current power level.")]
    public Color $litPipColor;
    #[Tooltip("Colour of a pip above the current power level.")]
    public Color $unlitPipColor;

    #[Header("Player")]
    #[Tooltip("Tag of the object that holds PlayerLives and the Gun.")]
    public string $playerTag = 'Player';

    private ?ScoreKeeper $scoreKeeper = null;
    private ?PlayerLives $playerLives = null;
    private ?Gun $gun = null;
    private ?Text $scoreLabel = null;
    private ?Text $multiplierLabel = null;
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
        $player = GameObject::findWithTag($this->playerTag);
        $this->playerLives = $player?->getComponent(PlayerLives::class);
        $this->gun = $player?->getComponent(Gun::class);

        $canvas = Scene::getActive()?->findCanvas($this->canvasName);
        $this->scoreLabel = $canvas?->findTextByName($this->scoreLabelName);
        $this->multiplierLabel = $canvas?->findTextByName($this->multiplierLabelName);
        $this->lifeIcons = $canvas?->findElementByName($this->livesPanelName)?->getChildren() ?? [];
        $this->blasterPips = array_values(array_filter(
            $canvas?->findElementByName($this->blasterPanelName)?->getChildren() ?? [],
            static fn (UIElement $element): bool => $element instanceof Image,
        ));

        $this->showLives($this->playerLives?->lives ?? 0);
    }

    public function onEnable(): void
    {
        $this->onEvent(PlayerLifeLost::EVENT, fn (PlayerLifeLost $loss) => $this->showLives($loss->livesLeft));
        $this->onEvent(PlayerContinued::EVENT, fn (PlayerContinued $continue) => $this->showLives($continue->lives));
    }

    public function update(): void
    {
        $this->showPowerLevel($this->gun?->level ?? 0);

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
