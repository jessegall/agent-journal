<?php

declare(strict_types=1);

namespace App\Agents\Enums;

/**
 * @deprecated
 */
enum StackStatus: string
{
    case Active = 'active';
    case Closed = 'closed';
}
