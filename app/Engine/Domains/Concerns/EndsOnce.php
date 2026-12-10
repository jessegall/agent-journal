<?php

declare(strict_types=1);

namespace App\Engine\Domains\Concerns;

use Closure;
use Throwable;

/**
 * A status a record leaves until it ends: once ended, the record keeps it.
 */
trait EndsOnce
{
    /**
     * Whether a record in this status has ended.
     */
    abstract public function isEnded(): bool;

    /**
     * Refuses a move to the next status once this one has ended, with the model's own refusal of it.
     *
     * @param  Closure(): Throwable  $refusal
     */
    public function assertMayMoveTo(self $next, Closure $refusal): void
    {
        if ($this->isEnded() && $next !== $this) {
            throw $refusal();
        }
    }
}
