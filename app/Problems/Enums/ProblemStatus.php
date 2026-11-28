<?php

declare(strict_types=1);

namespace App\Problems\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an occurrence stands: open, waiting for its repair claim, being repaired, fixed by the journal or cleared by
 * itself.
 */
#[TypeScript]
enum ProblemStatus: string
{
    case Open = 'open';
    case Queued = 'queued';
    case Fixing = 'fixing';
    case Fixed = 'fixed';
    case Cleared = 'cleared';
}
