<?php

declare(strict_types=1);

namespace App\Support\Delivery;

use App\Access\StateEvents\StateEventDispatch;
use App\Access\StateEvents\StateEventScope;
use App\Accounts\Enums\CommandEntry;
use App\Bus\Contracts\Command;
use App\Bus\Exceptions\CommandNotRegistered;
use App\Bus\Exceptions\CommittedFactListenerFailed;
use App\Bus\Publication;
use App\Bus\Values\ListenerRun;
use App\Contracts\Events\Event;
use App\Declarations\Exceptions\StateEventMethodUnregistered;
use App\Engine\Enums\StateEventStage;
use App\Exceptions\StateEventCommandRefused;
use App\Hooks\Enums\AnswerType;
use App\Hooks\StateEvents\StateEventActivity;
use App\Stacks\Declarations\StateEvents;
use App\Stacks\Declarations\StateMethod;
use App\Stacks\EngineStacks;
use App\Stacks\Exceptions\StateAnswerRefused;
use App\Stacks\References\StateReference;
use App\Stacks\SelectedStateMethod;
use App\Stacks\StateMethodSelector;
use App\Stacks\Support\StateReturnedParts;
use App\Support\CommandRegistry;
use App\Support\Decisions\Decision;
use App\Support\StackTransaction;
use App\Support\StateEvents\Exceptions\StateEventAfterCommitFailed;
use App\Support\StateEvents\StateEventEffects;
use App\Support\StateEvents\StateEventResult;
use App\Support\StateEvents\StateEventResults;
use App\Support\StateEvents\StateEventStacks;
use App\Values\StackTarget;
use Closure;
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

        $stage = StateEventStage::Collection;

        $advance = static function (StateEventStage $next) use (&$stage): void {
            $stage = $next;
        };

        try {
            $this->activity->delivering(fn () => $this->deliverToAudience($dispatch, $advance));
        } catch (Throwable $failure) {
            $this->notifyFailure($dispatch, $stage, $failure);
        }
    }

    /**
     * @param  Closure(StateEventStage): void  $advance
     */
    private function deliverToAudience(StateEventDispatch $dispatch, Closure $advance): void
    {
        $targets = $dispatch->targets();

        $collect = fn () => array_map(
            fn (StackTarget $target) => $this->collect($dispatch, $target),
            $targets,
        );

        $collected = $this->transaction->runForTargets($targets, $collect);

        $advance(StateEventStage::Effects);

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
     * What a listener returned, as the commands, events and states to push it asks for: nothing (void, or a delegate
     * decision), one of them, or several from a generator, at most EFFECT_LIMIT; anything else is refused.
     *
     * @return list<Command<mixed>|Event|StateReference>
     *
     * @throws StateAnswerRefused
     */
    private function effectsOf(mixed $answer, StateMethod $method): array
    {
        $listener = "{$method->stateClass}::{$method->name}";

        $effects = self::isDelegated($answer) ? [] : StateReturnedParts::of($answer, $listener);

        foreach ($effects as $effect) {
            if (! $effect instanceof Command && ! $effect instanceof Event && ! $effect instanceof StateReference) {
                throw StateAnswerRefused::notAnEffect($listener, $effect);
            }
        }

        if (count($effects) > self::EFFECT_LIMIT) {
            throw StateAnswerRefused::tooMany($listener, count($effects), self::EFFECT_LIMIT);
        }

        return $effects;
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

        // A failure after the commit is the bridge's own listener failure: reported, never thrown to the producer.
        // One heard at once, with no transaction around it, belongs to whoever dispatched the fact.
        file_put_contents(base_path('storage/debug-close.txt'), 'after='.var_export($dispatch->isAfterCommit, true).' '.$failure::class.' '.$failure->getMessage()."\n".(new \Exception())->getTraceAsString()."\n----\n", FILE_APPEND); // DEBUG
        if (! $dispatch->isAfterCommit) {
            throw $failure;
        }

        $listener = implode('@', self::LISTENER);

        $this->publication->fail(CommittedFactListenerFailed::of(
            $dispatch->event::class,
            $listener,
            StateEventAfterCommitFailed::during($dispatch->event::class, $stage, $failure),
            new ListenerRun($listener, $dispatch->event),
        ));
    }

    /**
     * Whether the answer is a delegate decision, the event method's way of saying the fact asks nothing of it.
     */
    private static function isDelegated(mixed $answer): bool
    {
        return $answer instanceof Decision && $answer->answerType() === AnswerType::Delegate;
    }
}
