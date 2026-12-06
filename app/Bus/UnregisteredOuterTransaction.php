<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Contracts\OuterTransactionOwner;
use App\Bus\Enums\EffectOutcome;

final readonly class UnregisteredOuterTransaction implements OuterTransactionOwner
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
