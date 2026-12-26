<?php

declare(strict_types=1);

namespace Domain\Plugins\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a plugin's latest update check stands.
 */
enum PluginUpdateStatus: string
{
    use ComparesSelf;

    case Checking = 'checking';
    case UpToDate = 'up_to_date';
    case Ready = 'ready';
    case Unreachable = 'unreachable';
    case Refused = 'refused';
}
