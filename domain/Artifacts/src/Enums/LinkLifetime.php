<?php

declare(strict_types=1);

namespace Domain\Artifacts\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How long a link opens, in days.
 */
#[TypeScript]
enum LinkLifetime: int
{
    case Never = 0;
    case Day = 1;
    case Week = 7;
    case Month = 30;
    case Quarter = 90;
}
