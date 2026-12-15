<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where the volume of one try of an import stands: being made, waiting for its files, or given up.
 */
enum ImportDestinationStatus: string
{
    use ComparesSelf;
    case Preparing = 'preparing';
    case WaitingForFiles = 'waiting-for-files';
    case Failed = 'failed';
}
