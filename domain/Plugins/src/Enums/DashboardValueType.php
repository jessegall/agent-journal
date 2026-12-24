<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a column of a table or a fact holds, which decides how it is written and sorted.
 */
#[TypeScript]
enum DashboardValueType: string
{
    use ComparesSelf;

    case Text = 'text';
    case Number = 'number';
    case Date = 'date';
    case Path = 'path';
}
