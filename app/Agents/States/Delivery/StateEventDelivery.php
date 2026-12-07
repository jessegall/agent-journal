<?php

declare(strict_types=1);

namespace App\Agents\States\Delivery;

use App\Access\StateEvents\StateEventDispatch;
use App\Access\StateEvents\StateEventScope;
use App\Agents\Contracts\Events\PushesWork;
use App\Agents\Exceptions\FrameNotHeld;
use App\Agents\Exceptions\StateEventAfterCommitFailed;
use App\Agents\Exceptions\StateEventCommandRefused;
use App\Agents\Exceptions\StateEventMethodUnregistered;
use App\Agents\References\Exceptions\ActivationRefused;
use App\Agents\States\EventDelivery\RecoveredWork;
use App\Agents\States\EventDelivery\StateEventEffectRunner;
use App\Agents\States\EventDelivery\StateEventResult;
use App\Agents\States\EventDelivery\StateEventResultList;
use App\Agents\States\EventDelivery\StateEventStackRestorer;
use App\Bus\Contracts\Command;
use App\Bus\Dtos\ListenerRun;
use App\Bus\Exceptions\CommandNotRegistered;
use App\Bus\Exceptions\CommittedFactListenerFailed;
use App\Bus\Exceptions\HandlerResultRefused;
use App\Bus\Publication;
use App\Drivers\Hooks\StateEvents\StateEventActivity;
use App\States\AgentStack;
use App\States\AgentState;
use App\States\Behaviors\Behaviour;
use App\States\Contracts\Events\Event;
use App\States\Contracts\ScriptedMomentRunner;
use App\States\Contracts\Work\RecordsWorkAcceptance;
use App\States\Contracts\Work\StackWork;
use App\States\Data\StackTarget;
use App\States\Decisions\RecoveryOffer;
use App\States\Decisions\RecoveryOfferList;
use App\States\Decisions\WorkPush;
use App\States\Declarations\StateEventRegistry;
use App\States\Engine\Enums\StackMoment;
use App\States\Engine\Enums\StateEventStage;
use App\States\EngineStackPusher;
use App\States\Enums\PushMode;
use App\States\Exceptions\StackTargetRefused;
use App\States\Exceptions\StateReplyRefused;
use App\States\FrameMoment;
use App\States\KeptReplyOrigin;
use App\States\SelectedStateMethod;
use App\States\StackTransaction;
use App\States\StateMethodSelector;
use App\Support\CommandRegistry;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Collects state event results on live snapshots and retains context after collection succeeds.
 */
final readonly class StateEventDelivery
{
    /**
     * The most commands and events one listener may return for one fact.
     */
    public const int EFFECT_LIMIT = 10;

    private const int RECOVERY_STEP_LIMIT = 40;

    public const array LISTENER = [
        self::class,
        'receive',
    ];

    public function __construct(
        private StackTransaction $transaction,
        private StateEventStackRestorer $stacks,
        private EngineStackPusher $engineStacks,
        private StateMethodSelector $selector,
        private StateEventRegistry $declarations,
        private CommandRegistry $commands,
        private StateEventEffectRunner $effects,
        private StateEventActivity $activity,
        private LoggerInterface $log,
        private StateEventScope $scope,
        private Publication $publication,
    ) {}

    public function receive(Event $event): void
    {
        $dispatch = $this->scope->currentDispatch()->filter(
            fn (StateEventDispatch $current) => $current->event === $event,
        );

        if ($dispatch->isDefined()) {
            $this->deliver($dispatch->get());
        }
    }

    public function deliver(StateEventDispatch $admitted): void
    {
        $event = $admitted->event;

        $this->assertAdmittedTarget($admitted);

        $targets = $this->targetsFor($admitted);

        if (! $this->hasDeliveryTargets($targets)) {
            $this->assertTargetAvailable($event);

            return;
        }

        $this->deliverToTargets($admitted, $targets);
    }

    /**
     * @return list<StackTarget>
     */
    private function targetsFor(StateEventDispatch $dispatch): array
    {
        $event = $dispatch->event;

        if ($this->isPushesWork($event)) {
            $listening = $this->stacks->listeningTo($event);

            if ($this->hasTarget($listening, $event->target)) {
                return [$event->target];
            }

            return [];
        }

        $targets = [];

        if ($this->declarations->hasNativeListener($event)) {
            $targets = $dispatch->withListening($this->stacks->listeningTo($event))->targets();
        }

        if ($this->declarations->hasScriptListener($event)) {
            foreach ($dispatch->scriptAudience as $audience) {
                foreach ($audience->targets as $target) {
                    if ($this->isNewScriptTarget($target, $targets)) {
                        $targets[] = $target;
                    }
                }
            }
        }

        return $targets;
    }

    /**
     * @param  list<StackTarget>  $targets
     */
    private function hasTarget(array $targets, StackTarget $target): bool
    {
        return array_any($targets, fn (StackTarget $already) => $already->isSameAs($target));
    }

    /**
     * @param  list<StackTarget>  $targets
     */
    private function deliverToAudience(StateEventDispatch $dispatch, array $targets, DeliveryProgress $progress): void
    {
        $this->activity->prepareFor($targets);

        $collected = $this->transaction->runForTargets($targets, fn () => $this->collectedForTargets($dispatch, $targets));

        $progress->reach(StateEventStage::Effects);

        foreach ($collected as $targetEffects) {
            $this->effects->apply($dispatch, $targetEffects);
        }
    }

    private function collect(StateEventDispatch $dispatch, StackTarget $target): StateEventResultList
    {
        $this->activity->assertNotReentered($target);

        return $this->activity->evaluate($target, fn () => $this->evaluate($dispatch, $target));
    }

    private function evaluate(StateEventDispatch $dispatch, StackTarget $target): StateEventResultList
    {
        $stack = $this->stacks->restoreActive($dispatch, $target);

        $event = $dispatch->event;

        if ($stack->isEmpty()) {
            if ($this->isPushesWork($event)) {
                throw StackTargetRefused::forTarget($target->description());
            }

            return new StateEventResultList($target, []);
        }

        $listenerResults = [];
        $workPush = null;

        $stackAfter = $stack->get();
        $before = $stackAfter->snapshot();

        foreach ($this->selector->forEvent($stackAfter, $dispatch->event) as $selection) {
            if ($this->isScriptListenerExcluded($dispatch, $target, $selection)) {
                continue;
            }

            $result = $this->invoke($dispatch, $target, $selection);
            $listenerResults[] = $result;

            foreach ($result->pushes as $push) {
                $stackAfter = $stackAfter->withoutExposedInactive()->withStateOnTop($push);

                $receipt = $this->receiptFor($stackAfter, $push);

                if ($receipt !== null) {
                    $listenerResults[] = $receipt;
                }
            }

            if ($this->hasRecoveryOffers($result)) {
                $recovered = $this->recover($stackAfter, $result->work, $selection);
                $stackAfter = $recovered->stack;

                $listenerResults = [
                    ...$listenerResults,
                    ...$recovered->receipts,
                ];
            }

            if ($this->hasNoWorkPush($event, $result)) {
                continue;
            }

            if ($result->work->matches($event->requiredSubject())) {
                $workPush = $result->work;
            }
        }

        if ($this->isPushesWork($event)) {
            if ($workPush === null) {
                throw StackTargetRefused::forTarget($target->description());
            }

            $stackAfter = $this->pushWork($stackAfter, $workPush, $target);
        }

        foreach ($before->momentsOf($stackAfter) as $moment) {
            foreach ($moment->selections() as $selection) {
                $listenerResults[] = StateEventResult::fromMoment($selection);
            }
        }

        $this->engineStacks->keepValues($target, $stackAfter);

        return new StateEventResultList($target, $listenerResults);
    }

    private function canScriptHear(
        StateEventDispatch $dispatch,
        StackTarget $target,
        SelectedStateMethod $selection,
    ): bool {
        $stateType = $selection->frame->typeKey;

        return $dispatch->scriptAudienceFor($target)->isDefined()
            && $this->declarations->contains($dispatch->event, $stateType, $selection->method);
    }

    private function recover(
        AgentStack $stack,
        RecoveryOfferList $offers,
        SelectedStateMethod $selection,
    ): RecoveredWork {
        $candidate = $offers->steps;
        $recovered = $stack;
        $receipts = [];

        for ($step = 0; $step < self::RECOVERY_STEP_LIMIT && $candidate->valid(); $step++) {
            $offer = $candidate->current();
            $state = $offer instanceof RecoveryOffer ? $offer->state : $offer;
            $ready = $recovered->withoutExposedInactive();

            if ($this->canAcceptState($ready, $state)) {
                $recovered = $ready->withStateOnTop($state);
            }

            $accepted = $recovered->holdsLive($state);
            $candidate->send($accepted);

            if ($this->acceptedRecoveryOffer($accepted, $offer)) {
                $receipts[] = StateEventResult::fromSelection($selection, [$offer->whenAccepted]);
            }

            $receipt = $this->receiptFor($recovered, $state);

            if ($receipt !== null) {
                $receipts[] = $receipt;
            }
        }

        return new RecoveredWork($recovered, $receipts);
    }

    private function receiptFor(AgentStack $stack, AgentState $state): StateEventResult|null
    {
        if (! $this->isRecordsWorkAcceptance($state)) {
            return null;
        }

        $frame = $stack->liveFrameFor($state);

        if ($frame === null) {
            return null;
        }

        $moment = new FrameMoment($frame, StackMoment::Accepted);

        return StateEventResult::fromMoment($moment->ownerSelection());
    }

    private function pushWork(AgentStack $stack, WorkPush $push, StackTarget $target): AgentStack
    {
        $state = $push->state;
        $held = $stack->holdsLive($state);

        if ($this->needsFocusedWork($push, $held)) {
            throw FrameNotHeld::for($state, $target);
        }

        if ($this->shouldReuseWork($held, $push)) {
            return $stack->withLiveFrameLifted($state);
        }

        $pushed = $stack->withoutExposedInactive()->withStateOnTop($state);

        if (! $pushed->holdsLive($state)) {
            throw ActivationRefused::for($state, $target);
        }

        return $pushed;
    }

    private function invoke(
        StateEventDispatch $dispatch,
        StackTarget $target,
        SelectedStateMethod $selection,
    ): StateEventResult {
        $event = $dispatch->event;
        $method = $selection->method;

        if (! $this->declarations->contains($event, $selection->frame->typeKey, $method)) {
            throw StateEventMethodUnregistered::for($event::class, $method);
        }

        $this->activity->trackOrigin($target, $selection->frame->id, $event::class);

        $this->log->debug('Calling a state event method.', [
            'dispatch' => $dispatch->id,
            'event' => $event::class,
            'state' => $method->stateClass,
            'method' => $method->name,
            'frame' => $selection->frame->id,
            'target' => $target->description(),
        ]);

        $reply = $selection->replyEvent($event);

        if ($this->isStackWork($reply)) {
            if ($this->isBehaviourListener($selection)) {
                throw StateReplyRefused::notAnEffect($selection->method->name, $reply);
            }

            return StateEventResult::forWork($selection, $reply);
        }

        $replied = $this->effectsOf($reply, $selection);
        $result = StateEventResult::fromSelection($selection, $replied);

        foreach (array_filter($result->effects, fn (Command|Event $effect) => $effect instanceof Command) as $command) {
            if (! $this->commands->has($command::class)) {
                throw CommandNotRegistered::for($command::class);
            }

            if (! $this->commands->isApplicationCommand($command::class)) {
                throw StateEventCommandRefused::for($command::class);
            }
        }

        return $result;
    }

    /**
     * What a listener answered, driven through the answer frame: the commands, events and states to push, in order,
     * nothing for void or a delegate, at most EFFECT_LIMIT before its terminal value; anything else is refused.
     *
     * @return list<Command<mixed>|Event|AgentState>
     *
     * @throws StateReplyRefused
     * @throws HandlerResultRefused when it answered an array
     */
    private function effectsOf(mixed $reply, SelectedStateMethod $selection): array
    {
        $method = $selection->method->name;

        return KeptReplyOrigin::replying($reply, $selection->receiver, $method, self::EFFECT_LIMIT)
            ->effects();
    }

    private function notifyFailure(StateEventDispatch $dispatch, StateEventStage $stage, Throwable $failure): void
    {
        $this->log->error('State event delivery failed.', [
            'dispatch' => $dispatch->id,
            'event' => $dispatch->event::class,
            'stage' => $stage->value,
            'after_commit' => $dispatch->isAfterCommit,
            'failure' => $failure::class,
        ]);

        // A failure after the commit is the state delivery's own listener failure: reported, never thrown to the producer.
        // One received at once, with no transaction around it, belongs to whoever dispatched the fact.
        if (! $this->isAfterCommit($dispatch)) {
            throw $failure;
        }

        $listener = implode('@', self::LISTENER);

        $during = StateEventAfterCommitFailed::during($dispatch->event::class, $stage, $failure);

        $committedFactListenerFailed = CommittedFactListenerFailed::of(
            $dispatch->event::class,
            $listener,
            $during,
            new ListenerRun($listener, $dispatch->event),
        );

        $this->publication->fail($committedFactListenerFailed);
    }

    /**
     * @param  list<StackTarget>  $targets
     * @return list<StateEventResultList>
     */
    private function collectedForTargets(StateEventDispatch $dispatch, array $targets): array
    {
        return array_map(
            fn (StackTarget $target) => $this->collect($dispatch, $target),
            $targets,
        );
    }

    private function assertAdmittedTarget(StateEventDispatch $admitted): void
    {
        $event = $admitted->event;

        if ($this->refusesWorkTarget($admitted, $event)) {
            throw StackTargetRefused::forTarget($event->target->description());
        }
    }

    private function assertTargetAvailable(Event $event): void
    {
        if ($this->isPushesWork($event)) {
            $this->stacks->assertOpen($event->target);

            throw StackTargetRefused::forTarget($event->target->description());
        }
    }

    /** @param list<StackTarget> $targets */
    private function deliverToTargets(StateEventDispatch $admitted, array $targets): void
    {
        $dispatch = $admitted->withListening($targets);

        $progress = new DeliveryProgress();

        try {
            $this->activity->delivering(fn () => $this->deliverToAudience($dispatch, $targets, $progress));
        } catch (Throwable $failure) {
            $this->notifyFailure($dispatch, $progress->stage, $failure);
        }
    }

    /** @phpstan-assert-if-true PushesWork $event */
    private function isPushesWork(mixed $event): bool
    {
        return $event instanceof PushesWork;
    }

    private function isScriptListenerExcluded(
        StateEventDispatch $dispatch,
        StackTarget $target,
        SelectedStateMethod $selection,
    ): bool {
        return $selection->receiver instanceof ScriptedMomentRunner
            && ! $this->canScriptHear($dispatch, $target, $selection);
    }

    /** @phpstan-assert-if-true =PushesWork $event */
    private function refusesWorkTarget(StateEventDispatch $admitted, Event $event): bool
    {
        return $event instanceof PushesWork && ! $admitted->admits($event->target);
    }

    /** @phpstan-assert-if-true RecordsWorkAcceptance $state */
    private function isRecordsWorkAcceptance(AgentState $state): bool
    {
        return $state instanceof RecordsWorkAcceptance;
    }

    /** @phpstan-assert-if-true StackWork $reply */
    private function isStackWork(mixed $reply): bool
    {
        return $reply instanceof StackWork;
    }

    /**
     * @param  array<array-key, mixed>  $targets
     *
     * @phpstan-assert-if-true !array{} $targets
     */
    private function hasDeliveryTargets(array $targets): bool
    {
        return ! ($targets === []);
    }

    /** @param  array<array-key, mixed>  $targets */
    private function isNewScriptTarget(\App\States\Data\StackTarget $target, array $targets): bool
    {
        return $this->stacks->holdsScript($target)
            && ! $this->hasTarget($targets, $target);
    }

    private function hasRecoveryOffers(\App\Agents\States\EventDelivery\StateEventResult $result): bool
    {
        return $result->work instanceof RecoveryOfferList;
    }

    /** @phpstan-assert-if-false =\App\Agents\Contracts\Events\PushesWork $event */
    private function hasNoWorkPush(
        \App\States\Contracts\Events\Event $event,
        \App\Agents\States\EventDelivery\StateEventResult $result,
    ): bool
    {
        return ! $event instanceof PushesWork || ! $result->work instanceof WorkPush;
    }

    private function canAcceptState(\App\States\AgentStack $ready, \App\States\AgentState $state): bool
    {
        return $ready->hasCapacity() || $ready->holdsLive($state);
    }

    /** @phpstan-assert-if-true =\App\States\Decisions\RecoveryOffer $offer */
    private function acceptedRecoveryOffer(
        bool $accepted,
        \App\States\AgentState|\App\States\Decisions\RecoveryOffer $offer,
    ): bool
    {
        return $accepted && $offer instanceof RecoveryOffer;
    }

    private function needsFocusedWork(\App\States\Decisions\WorkPush $push, bool $held): bool
    {
        return $push->mode === PushMode::Focus && ! $held;
    }

    private function shouldReuseWork(bool $held, \App\States\Decisions\WorkPush $push): bool
    {
        return $held && $push->mode !== PushMode::Activate;
    }

    private function isBehaviourListener(\App\States\SelectedStateMethod $selection): bool
    {
        return $selection->receiver instanceof Behaviour;
    }

    private function isAfterCommit(\App\Access\StateEvents\StateEventDispatch $dispatch): bool
    {
        return (bool) ($dispatch->isAfterCommit);
    }
}
