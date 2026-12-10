<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Bus;

use App\Deprecated\Bus\Contracts\OuterTransactionOwner;

final class RegisteredOuterTransaction implements OuterTransactionOwner
{
    public function isRegistered(): bool
    {
        return true;
    }
}
