<?php

declare(strict_types=1);

namespace App\Problems\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The action names the console sends; the request turns each into a row or a bulk action.
 */
#[TypeScript]
enum ProblemAction: string
{
    case Fix = 'fix';
    case FixAll = 'fix-all';
    case AutoFix = 'auto-fix';
    case Ignore = 'ignore';
    case Show = 'show';
    case ShowAll = 'show-all';
}
