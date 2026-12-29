<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What the next command of the line waits for.
 */
#[TypeScript]
enum LineShortageCause: string
{
    use ComparesSelf;
    case ContainerMemory = 'container-memory';
    case TerminalMemory = 'terminal-memory';
    case Processor = 'processor';
}
