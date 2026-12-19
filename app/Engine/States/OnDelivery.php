<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;

/**
 * An effect a state yields that holds only when the agent is shown its answer: it runs once the walk chose the answer it
 * belongs to, and is dropped otherwise.
 */
final readonly class OnDelivery
{
    /**
     * @param  Closure(): iterable<mixed>  $commit  the effect, which yields the child states and messages it makes
     * @param  Option<StateResponse>  $reason  the answer it belongs to; none for any answer that lets the call through
     */
    public function __construct(public Closure $commit, public Option $reason = new None()) {}

    /**
     * Whether the walk chose the answer the effect belongs to.
     */
    public function isSelectedBy(WalkResult $walk): bool
    {
        return $this->reason
            ->map(static fn (StateResponse $response): bool => $walk->winner->select($response)->isDefined())
            ->getOrElse(! $walk->decision->isRefusal());
    }
}
