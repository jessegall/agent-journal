<?php

declare(strict_types=1);

namespace App\Engine\Updates\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How the host updater's last update went, as it writes it in the status file.
 */
enum UpdateResult: string
{
    use ComparesSelf;
    case Updated = 'updated';
    case Failed = 'failed';
    case Running = 'running';
}
