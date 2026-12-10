<?php

declare(strict_types=1);

namespace Domain\Problems\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A group of the problems console: the open problems, and the collapsed Cleared, Fixed for you and Ignored history.
 *
 * @deprecated
 */
#[TypeScript]
enum ProblemSection: string
{
    case Open = 'open';
    case Cleared = 'cleared';
    case Fixed = 'fixed';
    case Ignored = 'ignored';
}
