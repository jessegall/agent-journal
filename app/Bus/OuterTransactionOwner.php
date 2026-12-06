<?php

declare(strict_types=1);

namespace App\Bus;

use App\Bus\Enums\EffectOutcome;
use Closure;

/**
 * Marks an outer transaction no command opened as a known owner, so the first command joining it owns an event unit
 * as a commit would: the test wrapper's transaction only, which the test base registers; the application never does.
 */
final class OuterTransactionOwner
{
    private bool $isRegistered = false;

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

    public function register(): void
    {
        $this->isRegistered = true;
    }

    public function isRegistered(): bool
    {
        return $this->isRegistered;
    }
}
