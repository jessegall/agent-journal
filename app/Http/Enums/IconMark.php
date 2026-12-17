<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The small mark on the corner of a record's icon that says where it stands: locked, busy, waiting for somebody, done,
 * failed or ended.
 */
#[TypeScript]
enum IconMark: string
{
    use ComparesSelf;
    case Locked = 'locked';
    case Busy = 'busy';
    case Waiting = 'waiting';
    case Done = 'done';
    case Failed = 'failed';
    case Ended = 'ended';
}
