<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

use App\Bus\Enums\EffectOutcome;

interface OuterTransactionOwner
{
    /**
     * Whether a transaction opened outside the bus owns the work now, so a command joins it instead of opening its own.
     */
    public function isRegistered(): bool;

    /**
     * How the outer transaction ended for the effects it holds; null while no outer transaction owns them.
     */
    public function effectOutcome(): EffectOutcome|null;
}
