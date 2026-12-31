<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The kinds of stream-json event the run reads.
 */
enum StreamJsonEventType: string
{
    use ComparesSelf;
    case Assistant = 'assistant';
    case User = 'user';
    case System = 'system';
    case Result = 'result';
    case ControlResponse = 'control_response';

    case Stream = 'stream_event';

    case RateLimit = 'rate_limit_event';
}
