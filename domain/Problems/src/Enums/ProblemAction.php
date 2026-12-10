<?php

declare(strict_types=1);

namespace Domain\Problems\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The action names the console sends; the request turns each into a row or a bulk action.
 *
 * @deprecated
 */
#[TypeScript]
enum ProblemAction: string
{
    case Ignore = 'ignore';
    case Show = 'show';
    case ShowAll = 'show-all';
}
