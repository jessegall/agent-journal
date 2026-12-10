<?php

declare(strict_types=1);

namespace App\Deprecated\States\Engine\Enums;

/**
 * The result of checking an effect's origin in the command transaction.
 *
 * @deprecated
 */
enum CommandOriginStatus: string
{
    case Eligible = 'eligible';
    case Stale = 'stale';
    case TargetUnavailable = 'target_unavailable';
}
