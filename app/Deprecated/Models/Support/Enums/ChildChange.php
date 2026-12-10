<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support\Enums;

/**
 * What happens to a child row that only its parent model may cause.
 *
 * @deprecated
 */
enum ChildChange: string
{
    case Create = 'creates';
    case Update = 'updates';
    case Delete = 'deletes';
}
