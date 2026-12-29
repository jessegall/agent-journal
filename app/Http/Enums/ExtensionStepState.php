<?php

declare(strict_types=1);

namespace App\Http\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a step of an install stands.
 */
#[TypeScript]
enum ExtensionStepState: string
{
    case Done = 'done';
    case Now = 'now';
    case Waiting = 'waiting';
    case Failed = 'failed';
}
