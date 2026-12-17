<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a native child stands: running, finished with a reported stop, or interrupted when its run ended first.
 */
enum NativeStatus: string
{
    use ComparesSelf;

    case Running = 'running';
    case Finished = 'finished';
    case Interrupted = 'interrupted';
}
