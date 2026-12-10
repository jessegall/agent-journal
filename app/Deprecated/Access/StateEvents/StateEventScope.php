<?php

declare(strict_types=1);

namespace App\Deprecated\Access\StateEvents;

use App\Deprecated\Access\Dtos\FrameGrant;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Agents\AgentContext;
use App\Deprecated\Sessions\Contracts\AgentCallContext;
use App\Deprecated\States\Contracts\Events\Event;
use App\Deprecated\States\Data\StackTarget;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\Access\StateEvents\StateEventDispatch;
use App\Deprecated\Access\StateEvents\StateEventAudience;

/**
 * Holds the admitted audience and the active event dispatch for this request.
 *
 * @deprecated
 */
#[Scoped]
final class StateEventScope
{
    /**
     * @var list<StateEventAudience>
     */
    private array $audiences = [];

    /**
     * @var list<StateEventDispatch>
     */
    private array $dispatches = [];

    public function __construct(
        private readonly CurrentActor $actors,
        private readonly AgentCallContext $session,
    ) {}

    /**
     * @template TResult
     *
     * @param  list<StackTarget>  $targets
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function admit(array $targets, Closure $work): mixed
    {
        return $this->withinAudience($this->audienceFor($targets, None::create()), $work);
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function admitFrame(FrameGrant $grant, Closure $work): mixed
    {
        return $this->withinAudience($this->audienceFor([$grant->target], new Some($grant)), $work);
    }

    /**
     * @template TResult
     *
     * @param  list<StateEventAudience>  $audiences
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function withinAudience(array $audiences, Closure $work): mixed
    {
        $before = $this->audiences;
        $this->audiences = $audiences;

        try {
            return $work();
        } finally {
            $this->audiences = $before;
        }
    }

    public function capture(Event $event): StateEventDispatch
    {
        $audience = $this->audiences[0] ?? null;
        $current = None::create();

        if ($this->hasCurrentAudience($audience)) {
            $current = new Some($audience);
        }

        return new StateEventDispatch($event, $current, scriptAudience: $this->scriptAudience());
    }

    /**
     * @return Option<StateEventAudience>
     */
    private function scriptAudience(): Option
    {
        if (! $this->actors->hasActor()) {
            return None::create();
        }

        $actor = $this->actors->actor();
        $context = $this->session->context();

        if ($this->hasNoMatchingAgent($context, $actor)) {
            return None::create();
        }

        $start = $context->get();
        $target = new StackTarget($start->agentId, $start->sessionId);

        return new Some(new StateEventAudience($actor, $this->actors->authority(), [$target], $context, None::create()));
    }

    /**
     * @return Option<StateEventDispatch>
     */
    public function currentDispatch(): Option
    {
        return Option::fromValue($this->dispatches[0] ?? null);
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $listeners
     * @return TResult
     */
    public function deliver(StateEventDispatch $dispatch, Closure $listeners): mixed
    {
        return $this->during([$dispatch], $listeners);
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $listeners
     * @return TResult
     */
    public function deliverWithoutScope(Closure $listeners): mixed
    {
        return $this->during([], $listeners);
    }

    /**
     * @template TResult
     *
     * @param  list<StateEventDispatch>  $dispatches
     * @param  Closure(): TResult  $listeners
     * @return TResult
     */
    private function during(array $dispatches, Closure $listeners): mixed
    {
        $before = $this->dispatches;
        $this->dispatches = $dispatches;

        try {
            return $listeners();
        } finally {
            $this->dispatches = $before;
        }
    }

    /**
     * @param  list<StackTarget>  $targets
     * @param  Option<FrameGrant>  $grant
     * @return list<StateEventAudience>
     */
    private function audienceFor(array $targets, Option $grant): array
    {
        if ($this->hasNoDeliveryAudience($targets)) {
            return [];
        }

        $actor = $this->actors->actor();

        $session = $this->session->context()->filter(
            fn (AgentContext $context) => $actor->isAgentOf($context->actorId()),
        );

        return [new StateEventAudience($actor, $this->actors->authority(), $targets, $session, $grant)];
    }

    private function isCurrent(StateEventAudience $audience): bool
    {
        return $this->actors->hasActor()
            && $this->actors->actor() == $audience->actor
            && $this->actors->authority() === $audience->authority;
    }

    /** @phpstan-assert-if-true !=null $audience */
    private function hasCurrentAudience(StateEventAudience|null $audience = null): bool
    {
        return $audience !== null && $this->isCurrent($audience);
    }

    /** @param  \PhpOption\Option<*>  $context */
    private function hasNoMatchingAgent(Option $context, ActorReference $actor): bool
    {
        return $context->isEmpty() || ! $actor->isAgentOf($context->get()->agentId);
    }

    /**
     * @param  array<array-key, mixed>  $targets
     *
     * @phpstan-assert-if-false !=array{} $targets
     */
    private function hasNoDeliveryAudience(array $targets): bool
    {
        return $targets === [] || ! $this->actors->hasActor();
    }
}
