<?php

declare(strict_types=1);

namespace App\Http\Menus\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * When a menu item shows: only while what the menu is open on is collapsed, or only while it is expanded.
 */
#[TypeScript]
enum MenuItemDisplay: string
{
    use ComparesSelf;
    case Collapsed = 'collapsed';
    case Expanded = 'expanded';
}
