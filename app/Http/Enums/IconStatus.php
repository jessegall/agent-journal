<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The state an icon shows of its record by its own form; Testing and Waiting also carry a yellow ! on the corner, as
 * somebody is needed, Failed a red cross, and Resting an open circle, as its wait needs nobody. Checking is Testing
 * with nobody needed.
 */
#[TypeScript]
enum IconStatus: string
{
    use ComparesSelf;

    case Open = 'open';
    case Working = 'working';
    case Testing = 'testing';
    case Checking = 'checking';
    case Waiting = 'waiting';
    case Resting = 'resting';
    case Done = 'done';
    case Cancelled = 'cancelled';
    case Failed = 'failed';
    case Faint = 'faint';
    case Loading = 'loading';
}
