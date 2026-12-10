<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

/**
 * Sent with {@see BossHealthChanged::EVENT} when a boss arrives and whenever
 * its health changes.
 */
final readonly class BossHealthChanged
{
    public const string EVENT = 'blasters.boss.health-changed';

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
