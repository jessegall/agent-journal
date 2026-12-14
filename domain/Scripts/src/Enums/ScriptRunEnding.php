<?php

declare(strict_types=1);

namespace Domain\Scripts\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a run of a script stands: still running, or finished.
 */
#[TypeScript]
enum ScriptRunEnding: string
{
    use ComparesSelf;
    case Running = 'running';
    case Finished = 'finished';
}
