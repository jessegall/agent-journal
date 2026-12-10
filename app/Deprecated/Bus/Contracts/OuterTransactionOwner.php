<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

/**
 * @deprecated
 */
interface OuterTransactionOwner
{
    /**
     * Whether a transaction opened outside the bus owns the work now, so a command joins it instead of opening its own.
     */
    public function isRegistered(): bool;
}
