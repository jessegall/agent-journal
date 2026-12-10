<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

/**
 * How strongly a button stands out among the parts beside it.
 *
 * @deprecated
 */
enum Emphasis: string
{
    case Primary = 'primary';
    case Secondary = 'secondary';
    case Quiet = 'quiet';
}
