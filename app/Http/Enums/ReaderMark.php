<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The small drawing that shows how high a value stands: chevrons for a priority, rising bars for a complexity.
 */
#[TypeScript]
enum ReaderMark: string
{
    use ComparesSelf;
    case Priority = 'priority';
    case Complexity = 'complexity';
}
