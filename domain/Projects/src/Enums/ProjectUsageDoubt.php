<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Why it is not sure that a place means the name asked for.
 */
#[TypeScript]
enum ProjectUsageDoubt: string
{
    case AmbiguousImport = 'ambiguous_import';
    case DeclaredType = 'declared_type';
    case UnknownReceiver = 'unknown_receiver';
    case NoNamespace = 'no_namespace';
    case UnresolvedImport = 'unresolved_import';
}
