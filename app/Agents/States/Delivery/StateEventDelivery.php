<?php

declare(strict_types=1);

namespace App\Agents\States\Delivery;

use App\Access\StateEvents\StateEventDispatch;
use App\Access\StateEvents\StateEventScope;
use App\Agents\Exceptions\StateEventAfterCommitFailed;
use App\Agents\Exceptions\StateEventCommandRefused;
use App\Agents\Exceptions\StateEventMethodUnregistered;
use App\Agents\States\EventDelivery\StateEventEffects;
use App\Agents\States\EventDelivery\StateEventResult;
use App\Agents\States\EventDelivery\StateEventResults;
use App\Agents\States\EventDelivery\StateEventStacks;
use App\Bus\Contracts\Command;
use App\Bus\Dtos\ListenerRun;
use App\Bus\Enums\CommandEntry;
use App\Bus\Exceptions\CommandNotRegistered;
use App\Bus\Exceptions\CommittedFactListenerFailed;
use App\Bus\Exceptions\HandlerAnswerRefused;
use App\Bus\Publication;
use App\Drivers\Hooks\StateEvents\StateEventActivity;
use App\States\AgentState;
use App\States\Contracts\Events\Event;
use App\States\Data\StackTarget;
use App\States\Declarations\StateEvents;
use App\States\Declarations\StateMethod;
use App\States\Engine\Enums\StateEventStage;
use App\States\EngineStacks;
use App\States\Exceptions\StateAnswerRefused;
use App\States\KeptAnswerOrigin;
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

    public const array LISTENER = [
        self::class,
        'receive',
    ];

    public function __construct(
        private StackTransaction $transaction,
        private StateEventStacks $stacks,
        private EngineStacks $engineStacks,
        private StateMethodSelector $selector,
        private StateEvents $declarations,
        private CommandRegistry $commands,
        private StateEventEffects $effects,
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
        $dispatch = $admitted->withListening($this->stacks->listeningTo($admitted->event));

        if ($dispatch->targets() === []) {
            return;
        }

        $progress = new DeliveryProgress();

        try {
            $this->activity->delivering(fn () => $this->deliverToAudience($dispatch, $progress));
        } catch (Throwable $failure) {
            $this->notifyFailure($dispatch, $progress->stage, $failure);
        }
    }

    private function deliverToAudience(StateEventDispatch $dispatch, DeliveryProgress $progress): void
    {
        $targets = $dispatch->targets();
        $this->activity->prepareFor($targets);

        $collected = $this->transaction->runForTargets($targets, fn () => $this->collectedForTargets($dispatch, $targets));

        $progress->reach(StateEventStage::Effects);

        foreach ($collected as $targetEffects) {
            $this->effects->apply($dispatch, $targetEffects);
        }
    }

    private function collect(StateEventDispatch $dispatch, StackTarget $target): StateEventResults
    {
        $this->activity->assertNotReentered($target);

        return $this->activity->evaluate($target, fn () => $this->evaluate($dispatch, $target));
    }

    private function evaluate(StateEventDispatch $dispatch, StackTarget $target): StateEventResults
    {
        $stack = $this->stacks->restoreActive($dispatch, $target);

        if ($stack->isEmpty()) {
            return new StateEventResults($target, []);
        }

        $listenerResults = [];

        $stackAfter = $stack->get();
        $before = $stackAfter->snapshot();

        foreach ($this->selector->forEvent($stackAfter, $dispatch->event) as $selection) {
            $result = $this->invoke($dispatch, $target, $selection);
            $listenerResults[] = $result;

            foreach ($result->pushes as $push) {
                $stackAfter = $stackAfter->withStateOnTop($push);
            }
        }

        $this->engineStacks->keepValues($target, $stackAfter);

        foreach ($before->momentsOf($stackAfter) as $moment) {
            $listenerResults[] = StateEventResult::fromMoment($moment);
        }

        return new StateEventResults($target, $listenerResults);
    }

    private function invoke(
        StateEventDispatch $dispatch,
        StackTarget $target,
        SelectedStateMethod $selection,
    ): StateEventResult {
        $event = $dispatch->event;
        $method = $selection->method;

        if (! $this->declarations->contains($event, $method)) {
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

        $answered = $this->effectsOf($selection->answerEvent($event), $method);
        $result = StateEventResult::fromSelection($selection, $answered);

        foreach (array_filter($result->effects, fn (Command|Event $effect) => $effect instanceof Command) as $command) {
            if (! $this->commands->has($command::class)) {
                throw CommandNotRegistered::for($command::class);
            }

            if ($this->commands->entryOf($command::class) !== CommandEntry::Application) {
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
     * @throws StateAnswerRefused
     * @throws HandlerAnswerRefused when it answered an array
     */
    private function effectsOf(mixed $answer, StateMethod $method): array
    {
        return KeptAnswerOrigin::answering($answer, "{$method->stateClass}::{$method->name}", self::EFFECT_LIMIT)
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
        if (! $dispatch->isAfterCommit) {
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
     * @return list<StateEventResults>
     */
    private function collectedForTargets(StateEventDispatch $dispatch, array $targets): array
    {
        return array_map(
            fn (StackTarget $target) => $this->collect($dispatch, $target),
            $targets,
        );
    }
}
