<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How a loader call ended: answered, refused for its input with errors by field, or unavailable to this viewer, the
 * same whatever the reason.
 *
 * @deprecated
 */
#[TypeScript]
enum LoaderStatus: string
{
    case Ok = 'ok';
    case Invalid = 'invalid';
    case Unavailable = 'unavailable';
}
