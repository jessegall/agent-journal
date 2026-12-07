<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Enums;

/**
 * What happens to a child row that only its parent model may cause.
 */
enum ChildChange: string
{
    case Create = 'creates';
    case Update = 'updates';
    case Delete = 'deletes';
}
