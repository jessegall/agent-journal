<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

/**
 * Where a piece of work on storage stands.
 */
enum StorageOperationStatus: string
{
    case Running = 'running';
    case Done = 'done';
    case Failed = 'failed';
}
