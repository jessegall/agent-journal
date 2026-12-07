<?php

declare(strict_types=1);

namespace App\Agents\States\EventDelivery;

use App\Access\Contracts\EngineTargetAccess;
use App\Access\Contracts\StackAdmission;
use App\Access\StateEvents\StateEventAudience;
use App\Access\StateEvents\StateEventDispatch;
use App\Actors\Contracts\ActorRunner;
use App\Bus\CommandEntrance;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\GuardedCommandBus;
use App\Bus\Enums\CommandEntry;
use App\Bus\RequestKey;
use App\Sessions\Contracts\AgentCallContext;
use App\States\Contracts\Events\Event;
use App\States\Engine\Enums\CommandOriginStatus;
use App\Support\CommandRegistry;
use App\Support\StackOperationDeadline;
use Closure;
use Illuminate\Contracts\Events\Dispatcher;
use Psr\Log\LoggerInterface;

/**
 * Runs the commands and dispatches the events listeners answered with, in order, under the original caller's
 * authority: commands through the normal command bus, events once their origin is still live.
 */
final readonly class StateEventEffectRunner
{
    public function __construct(
        private GuardedCommandBus $bus,
        private StateEventOriginGuard $guard,
        private StackAdmission $admission,
        private StackOperationDeadline $deadline,
        private ActorRunner $actors,
        private AgentCallContext $session,
        private EngineTargetAccess $engine,
        private CommandEntrance $entrance,
        private LoggerInterface $log,
        private Dispatcher $events,
        private CommandRegistry $commands,
        private RequestKey $requestKey,
    ) {}

    public function apply(StateEventDispatch $dispatch, StateEventResultList $results): void
    {
        foreach ($results->listenerResults as $listenerResult) {
            $origin = new StateEventOrigin($dispatch, $results->target, $listenerResult);
            $status = $this->applyOrigin($origin);

            if ($status === CommandOriginStatus::TargetUnavailable) {
                return;
            }
        }
    }

    private function applyOrigin(StateEventOrigin $origin): CommandOriginStatus
    {
        $audience = $this->audience($origin);

        foreach ($origin->effects() as $position => $replied) {
            $effect = $replied instanceof Event
                ? function () use ($replied, $origin): CommandOriginStatus {
                    $status = $this->guard->check($origin);

                    if ($status === CommandOriginStatus::Eligible) {
                        $this->events->dispatch($replied);
                    }

                    return $status;
                }
            : fn () => $this->guardedRun($replied, $origin, $position);

            $status = $this->admission->admit(
                $origin->target->sessionId,
                $this->deadline,
                fn () => $this->withCaller($audience, $effect),
            );

            if ($status === CommandOriginStatus::Eligible) {
                continue;
            }

            $origin->logDrop($this->log, $status);

            return $status;
        }

        return CommandOriginStatus::Eligible;
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function withCaller(StateEventAudience $audience, Closure $work): mixed
    {
        if ($audience->engineFrame->isEmpty()) {
            return $this->inCallerSession($audience, $work);
        }

        $frame = $audience->engineFrame->get();

        return $this->engine->withinFrameGrant($frame, fn () => $this->asApplicationCaller($audience, $work));
    }

    private function audience(StateEventOrigin $origin): StateEventAudience
    {
        if ($this->wasHandledAsFact($origin)) {
            return $origin->dispatch->scriptAudienceFor($origin->target)->get();
        }

        if ($origin->dispatch->admits($origin->target)) {
            return $origin->dispatch->audience->get();
        }

        return StateEventAudience::listening($origin->target, $origin->frameId());
    }

    /**
     * @param  Command<mixed>  $replied
     */
    private function guardedRun(Command $replied, StateEventOrigin $origin, int $position): CommandOriginStatus
    {
        if ($this->needsFactRequestKey($origin, $replied)) {
            $key = "script-{$origin->dispatch->id}-{$position}";

            return $this->requestKey->within($key, fn () => $this->runGuarded($replied, $origin));
        }

        // A state's effect is a part of the request of its own, so it never takes the receipt of the request's command.
        $piece = "state-{$origin->dispatch->id}-{$position}";

        return $this->requestKey->forChild($piece, fn () => $this->runGuarded($replied, $origin));
    }

    /**
     * @param  Command<mixed>  $replied
     */
    private function runGuarded(Command $replied, StateEventOrigin $origin): CommandOriginStatus
    {
        return $this->bus->runGuarded($replied, fn () => $this->guard->check($origin));
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function inCallerSession(StateEventAudience $audience, Closure $work): mixed
    {
        return $this->actors->within(
            $audience->actor,
            $audience->authority,
            fn () => $this->session->within($audience->session, $work),
        );
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function asApplicationCaller(StateEventAudience $audience, Closure $work): mixed
    {
        return $this->entrance->through(CommandEntry::Application, fn () => $this->inCallerSession($audience, $work));
    }

    private function wasHandledAsFact(\App\Agents\States\EventDelivery\StateEventOrigin $origin): bool
    {
        return $origin->listenerResult->method->name === 'handleFact';
    }

    /** @param  \App\Bus\Contracts\Command<*>  $replied */
    private function needsFactRequestKey(
        \App\Agents\States\EventDelivery\StateEventOrigin $origin,
        \App\Bus\Contracts\Command $replied,
    ): bool
    {
        return $origin->listenerResult->method->name === 'handleFact' && $this->commands->requiresRequestKey($replied::class);
    }
}
