<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How much a remark of a review matters.
 */
#[TypeScript]
enum RemarkWeight: string
{
    use ComparesSelf;

    case High = 'high';
    case Medium = 'medium';
    case Low = 'low';
}
