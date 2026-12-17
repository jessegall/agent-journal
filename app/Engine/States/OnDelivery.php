<?php

declare(strict_types=1);

namespace App\Engine\States;

use Closure;

/**
 * An effect a state yields that holds only when the agent is shown its answer: it runs once the walk chose the answer it
 * belongs to, and is dropped otherwise.
 */
final readonly class OnDelivery
{
    /**
     * @param  Closure(): iterable<mixed>  $commit  the effect, which yields the child states and messages it makes
     * @param  StateResponse|null  $reason  the answer it belongs to; null for any answer that lets the call through
     */
    public function __construct(public Closure $commit, public StateResponse|null $reason = null) {}

    /**
     * Whether the walk chose the answer the effect belongs to.
     */
    public function isSelectedBy(WalkResult $walk): bool
    {
        if ($this->reason !== null) {
            return $walk->winner === $this->reason;
        }

        return ! $walk->decision->isRefusal();
    }
}
