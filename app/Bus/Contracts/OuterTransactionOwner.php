<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

use App\Bus\Enums\EffectOutcome;

interface OuterTransactionOwner
{
    public function isRegistered(): bool;

    public function effectOutcome(): EffectOutcome|null;
}
