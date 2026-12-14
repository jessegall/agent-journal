<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What happened to a file in an agent's working folder.
 */
enum FileChangeType: string
{
    use ComparesSelf;
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Move = 'move';
}
