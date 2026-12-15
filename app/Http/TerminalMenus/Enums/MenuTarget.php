<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a screen the journal answers with is shown: above the open one, in its place, or in place of the first screen,
 * closing every screen above it.
 */
enum MenuTarget: string
{
    use ComparesSelf;

    case Above = 'above';
    case Open = 'open';
    case First = 'first';
}
