<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Enums;

/**
 * Which commands a middleware acts on: all of them, one command, or one owner's commands.
 *
 * @deprecated
 */
enum CommandScopeType: string
{
    case All = 'all';
    case Command = 'command';
    case Owner = 'owner';
}
