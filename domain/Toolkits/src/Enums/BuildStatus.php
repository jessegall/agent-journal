<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a build of a profile's programs stands: waiting for a worker, installing, checking its programs, or ended
 * ready, ready with some optional tools withheld, failed or interrupted.
 */
enum BuildStatus: string
{
    use ComparesSelf;

    case Queued = 'queued';
    case Building = 'building';
    case Checking = 'checking';
    case Ready = 'ready';
    case Partial = 'partial';
    case Failed = 'failed';
    case Interrupted = 'interrupted';
}
