<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How a row of a terminal menu is marked: one option of a choice, a box that is ticked or not, or how a check stands.
 */
enum MenuItemMark: string
{
    use ComparesSelf;
    case Chosen = 'chosen';
    case Option = 'option';
    case Ticked = 'ticked';
    case Unticked = 'unticked';
    case Done = 'done';
    case Running = 'running';
    case Waiting = 'waiting';
    case Failed = 'failed';
}
