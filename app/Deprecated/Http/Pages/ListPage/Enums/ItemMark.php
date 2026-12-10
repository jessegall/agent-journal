<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The state a row's icon carries on its corner: a spinner while busy, a check when done, an alert when it failed.
 *
 * @deprecated
 */
#[TypeScript]
enum ItemMark: string
{
    case Locked = 'locked';

    case Busy = 'busy';
    case Done = 'done';
    case Failed = 'failed';
}
