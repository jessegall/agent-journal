<?php

declare(strict_types=1);

namespace Domain\Profiles\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The mark of a shipped profile's origin.
 */
#[TypeScript]
enum ProfileOrigin: string
{
    case BuiltIn = 'built-in';
    case Changed = 'changed';
    case Plugin = 'plugin';
}
