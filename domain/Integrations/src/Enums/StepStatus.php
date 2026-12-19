<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where one step of a piece of work stands: still to come, in hand, done, or failed.
 */
#[TypeScript]
enum StepStatus: string
{
    use ComparesSelf;
    case Waiting = 'waiting';
    case Current = 'current';
    case Done = 'done';
    case Failed = 'failed';
}
