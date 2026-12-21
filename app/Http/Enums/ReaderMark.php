<?php

declare(strict_types=1);

namespace App\Http\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The small drawing that shows how high a value stands: chevrons for a priority, rising bars for a complexity.
 */
#[TypeScript]
enum ReaderMark: string
{
    case Priority = 'priority';
    case Complexity = 'complexity';
}
