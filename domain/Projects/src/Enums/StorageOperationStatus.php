<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a piece of work on storage stands.
 */
enum StorageOperationStatus: string
{
    use ComparesSelf;
    case Running = 'running';
    case Done = 'done';
    case Failed = 'failed';
}
