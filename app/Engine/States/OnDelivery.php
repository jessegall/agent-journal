<?php

declare(strict_types=1);

namespace App\Engine\States;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\States\Contracts\WalkEffect;
use Closure;
use Override;

/**
 * An effect a state yields that holds only when the agent is shown its answer: it runs once the walk chose the answer it
 * belongs to, and is dropped otherwise.
 */
final readonly class OnDelivery implements WalkEffect
{
    /**
     * @param  Closure(): iterable<mixed>  $commit  the effect, which yields the child states and messages it makes
     * @param  Option<StateResponse>  $reason  the answer it belongs to; none for any answer that lets the call through
     * @param  Option<Closure(): iterable<mixed>>  $otherwise  the effect when the walk chose another answer
     */
    public function __construct(
        public Closure $commit,
        public Option $reason = new None(),
        public Option $otherwise = new None(),
    ) {}

    /**
     * What the effect yields after the walk: the states and messages of the answer it chose.
     *
     * @param  WalkResult  $walk
     * @return iterable<mixed>
     */
    public function yieldsAfter(WalkResult $walk): iterable
    {
        if ($this->isSelectedBy($walk)) {
            return ($this->commit)();
        }

        return $this->otherwise->map(static fn (Closure $effect): iterable => $effect())->getOrElse([]);
    }

    /**
     * Whether the walk chose the answer the effect belongs to.
     */
    private function isSelectedBy(WalkResult $walk): bool
    {
        return $this->reason
            ->map(static fn (StateResponse $response): bool => $walk->winner->select($response)->isDefined())
            ->getOrElse(! $walk->decision->isRefusal());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function addTo(WalkResult $result, StateReceiver $receiver): void
    {
        $result->addDelivery($receiver, $this);
    }
}
