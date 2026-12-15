<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Weapons;

/**
 * What dealt a hit. Scoring rewards some kinds of kill more than others.
 */
enum DamageKind: string
{
    case Shot = 'shot';
    case ChargeShot = 'charge-shot';
    case Contact = 'contact';
    /** Scenery that strikes, such as a lightning lane. */
    case Hazard = 'hazard';
}
