<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Payload of {@see GameEventType::BossHealthChanged}, sent when a boss arrives and whenever
 * its health changes.
 */
final readonly class BossHealthChanged
{
    /**
     * @param float $share Health left, from 0 to 1.
     * @param list<float> $phaseShares The health shares where later phases begin, for the bar's dividers.
     */
    public function __construct(
        public float $share,
        public array $phaseShares,
    ) {
    }
}
