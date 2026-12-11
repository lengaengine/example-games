<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Arcade;

use Lenga\Engine\Core\Vector3;

/**
 * Sent with {@see ShotLanded::EVENT} each time a shot hits something it can
 * damage.
 */
final readonly class ShotLanded
{
    public const string EVENT = 'blasters.shot.landed';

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
