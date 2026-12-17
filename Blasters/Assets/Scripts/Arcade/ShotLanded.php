<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Lenga\Engine\Core\Vector3;

/**
 * Payload of {@see GameEventType::ShotLanded}, sent each time a shot hits something it can
 * damage.
 */
final readonly class ShotLanded
{
    /**
     * @param Vector3 $position Where the shot was when it hit.
     * @param string $targetTag Tag of what it hit.
     */
    public function __construct(
        public Vector3 $position,
        public string $targetTag,
    ) {
    }
}
