<?php

declare(strict_types=1);

namespace Blasters\Game\Scripts\Menus;

use Lenga\Engine\Attributes\TextArea;
use Lenga\Engine\Attributes\Tooltip;

/**
 * One page of the credits: a heading and the lines beneath it.
 */
final class CreditsPage
{
    #[Tooltip("The page's heading, such as MUSIC.")]
    public string $heading = '';
    #[Tooltip("The lines beneath the heading.")]
    #[TextArea(4, 10)]
    public string $body = '';
}
