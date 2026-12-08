<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\OuterTransactionOwner as OuterTransactionOwnerContract;

final readonly class OuterTransactionOwner implements OuterTransactionOwnerContract
{
    public function isRegistered(): bool
    {
        return false;
    }
}
