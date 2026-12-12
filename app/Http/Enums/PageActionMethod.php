<?php

declare(strict_types=1);

namespace App\Http\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The method an action visits its address with.
 */
#[TypeScript]
enum PageActionMethod: string
{
    case Get = 'get';
    case Post = 'post';
    case Delete = 'delete';
}
