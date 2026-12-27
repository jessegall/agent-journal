<?php

declare(strict_types=1);

namespace App\Http\AppContext\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Whether who looks at a page manages the users of the journal.
 */
#[TypeScript]
enum ViewerType: string
{
    use ComparesSelf;

    case Owner = 'owner';
    case Member = 'member';
}
