<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Enums;

/**
 * What happened to a file in an agent's working folder.
 */
enum FileChangeType: string
{
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Move = 'move';
}
