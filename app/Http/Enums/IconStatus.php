<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The state an icon shows of its record by its own form; Testing and Waiting also carry a yellow ! on the corner, and
 * Failed a red cross.
 */
#[TypeScript]
enum IconStatus: string
{
    use ComparesSelf;

    case Open = 'open';
    case Working = 'working';
    case Testing = 'testing';
    case Waiting = 'waiting';
    case Done = 'done';
    case Cancelled = 'cancelled';
    case Failed = 'failed';
    case Faint = 'faint';
    case Loading = 'loading';
}
