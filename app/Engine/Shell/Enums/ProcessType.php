<?php

declare(strict_types=1);

namespace App\Engine\Shell\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a background process is started for.
 */
enum ProcessType: string
{
    use ComparesSelf;
    case Test = 'test';
    case Build = 'build';
    case Server = 'server';
    case Wait = 'wait';
    case Command = 'command';
}
