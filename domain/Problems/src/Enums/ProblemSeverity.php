<?php

declare(strict_types=1);

namespace Domain\Problems\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How bad a problem is: the pill and the console colour and count each severity apart.
 *
 * @deprecated
 */
#[TypeScript]
enum ProblemSeverity: string
{
    case Error = 'error';
    case Warning = 'warning';
}
