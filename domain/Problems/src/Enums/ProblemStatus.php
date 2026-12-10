<?php

declare(strict_types=1);

namespace Domain\Problems\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an occurrence stands: open, fixed, or cleared by itself.
 *
 * @deprecated
 */
#[TypeScript]
enum ProblemStatus: string
{
    case Open = 'open';
    case Fixed = 'fixed';
    case Cleared = 'cleared';
}
