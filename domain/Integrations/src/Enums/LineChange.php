<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whether a line about an action stands in both versions of it, or only in the older or the newer one.
 */
#[TypeScript]
enum LineChange: string
{
    use ComparesSelf;

    case Added = 'added';
    case Removed = 'removed';
    case Kept = 'kept';
}
