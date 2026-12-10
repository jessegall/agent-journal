<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a turn's thinking stands: still coming, ended with its turn, or cut off when the turn failed.
 *
 * @deprecated
 */
#[TypeScript]
enum TurnThinkingStatus: string
{
    case Active = 'active';
    case Completed = 'completed';
    case Interrupted = 'interrupted';
}
