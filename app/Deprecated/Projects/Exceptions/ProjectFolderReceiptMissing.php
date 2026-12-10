<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Exceptions;

use RuntimeException;

/**
 * The project manager ended without a receipt: the folder's preparation stays pending until a read-back answers it.
 *
 * @deprecated
 */
final class ProjectFolderReceiptMissing extends RuntimeException
{
    public static function forOperation(string $operationId): self
    {
        return new self("The project manager gave no receipt for operation {$operationId}; read the folder back to settle it.");
    }
}
