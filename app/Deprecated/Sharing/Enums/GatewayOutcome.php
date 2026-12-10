<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Enums;

/**
 * What became of one claimed gateway operation, as the supervisor reports it: done, or failed. Nothing else of the
 * program's output is kept.
 *
 * @deprecated
 */
enum GatewayOutcome: string
{
    case Succeeded = 'succeeded';
    case Failed = 'failed';
}
