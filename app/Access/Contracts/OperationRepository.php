<?php

declare(strict_types=1);

namespace App\Access\Contracts;

use App\Access\Exceptions\OperationUnavailable;
use App\Support\ReceiptedWrite;

/**
 * The caller's receipted writes, read by their request key: an agent's of its session.
 */
interface OperationRepository
{
    /**
     * @throws OperationUnavailable when the caller has no write under the key
     */
    public function operation(string $requestKey): ReceiptedWrite;
}
