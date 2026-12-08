<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\AdvisoryLock;
use App\Bus\Routines\Contracts\WaitRequest;
use App\Bus\Routines\Enums\OutcomeTag;
use App\Bus\Routines\Enums\RoutineStatus;
use App\Bus\Routines\Exceptions\RoutineHistoryMismatch;
use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\Exceptions\RoutineReceiptUncertain;
use App\Bus\Routines\Exceptions\RoutineResumeInTransaction;
use App\Bus\Routines\Exceptions\RoutineRunMissing;
use App\Bus\Routines\Exceptions\RoutineUpdateCannotWait;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\Models\RoutineUpdate;
use App\Support\Reflection\Contracts\ReflectorFactory;
use Closure;
use Illuminate\Contracts\Container\Container;
use Spatie\LaravelData\Data;

final readonly class RoutineRunner
{
    public function __construct(
        private Container $container,
        private ReflectorFactory $reflection,
        private AdvisoryLock $lock,
        private RoutineWriter $writer,
        private RoutineRegistry $registry,
        private RoutinePayload $payload,
        private RoutineHistory $history,
        private ActionDispatcher $actions,
        private WaitDispatcher $waits,
        private RoutineUpdateDelivery $updates,
        private RoutineUndo $undo,
        private AsyncActionDispatcher $async,
        private RoutineStream $stream,
    ) {}

    public function resume(string $id): void
    {
        if ($this->writer->isOpen()) {
            throw RoutineResumeInTransaction::forRun($id);
        }

        $key = RoutineLock::key($id);
        $this->lock->runIfFree($key, fn () => $this->resumeLocked(new RoutineRecordId($id)));
    }

    private function resumeLocked(RoutineRecordId $id): void
    {
        $claim = RoutineRecord::reader(ClaimRoutineRun::class, $id);
        $claimed = $this->writer->write($claim->claim(...));

        if ($claimed->isEmpty()) {
            return;
        }

        $run = $claimed->get();

        if ($run->status === RoutineStatus::Undoing) {
            $this->undo->finish($run);

            return;
        }

        $definition = $this->registry->definition($run->routine_type);
        $routine = $this->container->make($definition->routine);
        $input = $this->payload->routineInput($definition, $run->input);

        $declaration = $this->reflection->make($definition->routine);

        if (! $declaration->hasPublicInstanceMethod('run')) {
            throw RoutineRunMissing::forClass($definition->routine);
        }

        try {
            $method = $declaration->method('run');
            $start = $method->closureOn($routine);
            $this->advance($run, $definition, $routine, $start, $input);
        } catch (RoutineHistoryMismatch $failure) {
            $this->history->block($run, $failure);
        } catch (RoutineReceiptUncertain) {
            $run->block(['code' => 'receipt_uncertain']);
        }

        if ($run->status === RoutineStatus::Undoing) {
            $this->undo->finish($run);
        }
    }

    private function advance(
        RoutineRun $run,
        RoutineDefinition $definition,
        object $routine,
        Closure $start,
        Data $input,
    ): void {
        $position = new HistoryPosition($run->id, HistoryPosition::MAIN, 0);
        $version = $definition->type->version;

        $result = $this->stream->drive(
            $position,
            $start,
            $input,
            fn (HistoryPosition $cursor, mixed $request) => $this->advanceYield(
                $run, $routine, $version, $cursor, $request,
            ),
        );

        $outcome = $result->outcome;

        if ($outcome->isPending()) {
            $run->wait();

            return;
        }

        if ($outcome->tag === OutcomeTag::Thrown) {
            $this->history->fail($run, $result->position);

            return;
        }

        $encoded = $this->payload->freeze($definition->output, $version, $outcome->result);
        $this->history->finish($run, $result->position, $encoded);
    }

    private function advanceYield(
        RoutineRun $run,
        object $routine,
        int $version,
        HistoryPosition $position,
        mixed $request,
    ): YieldResult {
        $request = self::stepOf($request);

        if ($this->isAction($request)) {
            return $this->advanceAction($run, $position, $request);
        }

        if (! $this->isWaitRequest($request)) {
            throw RoutinePayloadInvalid::forType('routine yield');
        }

        $context = new WaitContext($this->payload, $this->actions, $version);
        $wait = $request->plan($context);
        $entry = $this->history->matchWait($position, $wait);

        $action = $this->timedAction($request);

        if ($action !== null) {
            $outcome = $this->async->advance($run, $entry, $action);

            return new YieldResult($entry->id, $outcome);
        }

        $hasEvidence = $this->updates->deliverAt(
            $run,
            $entry,
            fn (RoutineUpdate $update) => $this->apply($run, $routine, $update),
        );

        $outcome = $this->waits->advance($run, $entry, $wait, $hasEvidence);

        return new YieldResult($entry->id, $outcome);
    }

    private function advanceAction(RoutineRun $run, HistoryPosition $position, Action $action): YieldResult
    {
        $description = $this->actions->describe($action);
        $entry = $this->history->matchOrAppend($position, $description);
        $outcome = $this->actions->advance($run, $entry, $action);

        return new YieldResult($entry->id, $outcome);
    }

    private function apply(RoutineRun $run, object $routine, RoutineUpdate $update): void
    {
        $definition = $this->registry->updateDefinition($run->routine_type, $update->update_type);
        $version = $definition->type->version;
        $type = new RoutineType($definition->input, $version);
        $input = $this->payload->decodeInput($type, $update->input);
        $class = $this->registry->definition($run->routine_type)->routine;
        $method = $this->reflection->make($class)->method($definition->type->name);
        $start = $method->closureOn($routine);
        $position = new HistoryPosition($run->id, $update->id, 0);

        $result = $this->stream->drive(
            $position,
            $start,
            $input,
            fn (HistoryPosition $cursor, mixed $request) => $this->advanceUpdate($run, $cursor, $request),
        );

        $outcome = $result->outcome;

        if ($outcome->isPending()) {
            throw RoutineUpdateCannotWait::forMethod($update->method);
        }

        if ($outcome->tag === OutcomeTag::Thrown) {
            $this->history->finishUpdate($update, $result->position, OutcomeTag::Thrown);

            return;
        }

        $reply = $this->payload->freeze($definition->output, $version, $outcome->result);
        $this->history->finishUpdate($update, $result->position, OutcomeTag::Returned, $reply);
    }

    private function advanceUpdate(RoutineRun $run, HistoryPosition $position, mixed $request): YieldResult
    {
        $request = self::stepOf($request);

        if (! $this->isActionRequest($request)) {
            throw RoutinePayloadInvalid::forType('routine update yield');
        }

        return $this->advanceAction($run, $position, $request);
    }

    /**
     * The step a routine yielded: a wait as it is, and any other object as the action it asks to run.
     */
    private static function stepOf(mixed $request): mixed
    {
        $isBareAction = is_object($request) && ! $request instanceof Action && ! $request instanceof WaitRequest;

        if ($isBareAction) {
            return new Action($request);
        }

        return $request;
    }

    /** @phpstan-assert-if-true Action $request */
    private function isAction(mixed $request): bool
    {
        return $request instanceof Action;
    }

    /** @phpstan-assert-if-true WaitRequest $request */
    private function isWaitRequest(mixed $request): bool
    {
        return $request instanceof WaitRequest;
    }

    private function timedAction(WaitRequest $request): Action|null
    {
        $isTimedAction = $request instanceof Timeout && $request->request instanceof Action;

        if ($isTimedAction) {
            return $request->request;
        }

        return null;
    }

    /** @phpstan-assert-if-true Action $request */
    private function isActionRequest(mixed $request): bool
    {
        return $request instanceof Action;
    }
}
