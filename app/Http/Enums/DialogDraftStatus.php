<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an agent's draft of a dialog stands: waiting for its answer, filled, or refused.
 */
#[TypeScript]
enum DialogDraftStatus: string
{
    use ComparesSelf;
    case Waiting = 'waiting';
    case Filled = 'filled';
    case Refused = 'refused';
}
