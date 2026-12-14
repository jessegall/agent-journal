<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The method an action visits its address with.
 */
#[TypeScript]
enum PageActionMethod: string
{
    use ComparesSelf;
    case Get = 'get';
    case Post = 'post';
}
