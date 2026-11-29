<?php

declare(strict_types=1);

namespace App\Projects\Enums;

/**
 * Where an import of a repository stands: reserved, being cloned, published as a project, or failed with a reason.
 */
enum ProjectImportStatus: string
{
    case Pending = 'pending';
    case Cloning = 'cloning';
    case Ready = 'ready';
    case Failed = 'failed';

    /**
     * Whether the import ended, as a published project or a failure; a failed one may be tried again.
     */
    public function isTerminal(): bool
    {
        return $this === self::Ready || $this === self::Failed;
    }
}
