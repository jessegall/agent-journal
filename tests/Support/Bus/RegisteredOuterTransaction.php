<?php

declare(strict_types=1);

namespace Tests\Support\Bus;

use App\Bus\Contracts\OuterTransactionOwner;
use App\Bus\Enums\EffectOutcome;
use Closure;

final class RegisteredOuterTransaction implements OuterTransactionOwner
{
    private EffectOutcome|null $outcome = null;

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function withEffectOutcome(EffectOutcome $outcome, Closure $work): mixed
    {
        $previous = $this->outcome;
        $this->outcome = $outcome;

        try {
            return $work();
        } finally {
            $this->outcome = $previous;
        }
    }

    public function effectOutcome(): EffectOutcome|null
    {
        return $this->outcome;
    }

    public function isRegistered(): bool
    {
        return true;
    }
}
