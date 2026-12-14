<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a colour on a terminal screen means; the shell picks the colour of the role for a dark or light terminal.
 */
enum MenuRole: string
{
    use ComparesSelf;

    case Text = 'text';
    case Muted = 'muted';
    case Accent = 'accent';
    case CursorLine = 'cursor_line';
    case Disabled = 'disabled';
    case Good = 'good';
    case Warning = 'warning';
    case Danger = 'danger';
    case Line = 'line';
}
