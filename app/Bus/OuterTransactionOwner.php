<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\OuterTransactionOwner as OuterTransactionOwnerContract;
use App\Bus\Enums\EffectOutcome;

final readonly class OuterTransactionOwner implements OuterTransactionOwnerContract
{
    public function isRegistered(): bool
    {
        return false;
    }

    public function effectOutcome(): EffectOutcome|null
    {
        return null;
    }
}
