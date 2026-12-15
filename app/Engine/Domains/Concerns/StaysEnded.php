<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use Closure;
use Throwable;

/**
 * A status a record cannot leave once it has ended.
 */
trait StaysEnded
{
    /**
     * Whether a record in this status has ended.
     */
    abstract public function isEnded(): bool;

    /**
     * Refuses a move to the next status once this one has ended, with the model's own refusal of it.
     *
     * @param  self  $next
     * @param  Closure(self): Throwable  $refusal
     */
    public function assertCanChangeTo(self $next, Closure $refusal): void
    {
        if ($this->isMoveAfterEnd($next)) {
            throw $refusal($next);
        }
    }

    /**
     * Refuses a given value that is a status of this kind and moves on after the end, as the values of a record are
     * filled in; any other value passes.
     *
     * @param  mixed  $value
     * @param  Closure(self): Throwable  $refusal
     */
    public function assertGiven(mixed $value, Closure $refusal): void
    {
        if ($value instanceof self) {
            $this->assertCanChangeTo($value, $refusal);
        }
    }

    /**
     * Whether the record has ended and the move is to a different state.
     */
    private function isMoveAfterEnd(self $next): bool
    {
        return $this->isEnded() && $next !== $this;
    }
}
