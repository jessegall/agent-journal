<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the review of a check stands; the last three are ends it never leaves.
 */
#[TypeScript]
enum ReviewStatus: string
{
    use ComparesSelf;

    case Running = 'running';
    case Given = 'given';
    case Cancelled = 'cancelled';
    case Late = 'late';
}
