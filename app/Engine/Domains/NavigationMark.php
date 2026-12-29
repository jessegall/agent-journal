<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign a row of the side navigation shows: something of it runs, or something waits in a queue.
 */
#[TypeScript]
enum NavigationMark: string
{
    case Running = 'running';
    case Queued = 'queued';
}
