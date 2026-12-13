<?php

declare(strict_types=1);

namespace App\Http\Menus\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whether a menu that was asked for can be shown.
 */
#[TypeScript]
enum MenuReplyStatus: string
{
    case Ready = 'ready';
    case Unavailable = 'unavailable';
}
