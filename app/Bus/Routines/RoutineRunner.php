<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\AdvisoryLock;
use App\Bus\Routines\Exceptions\RoutineHistoryMismatch;
use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\Exceptions\RoutineReceiptUncertain;
use App\Bus\Routines\Exceptions\RoutineRunMissing;
use App\Bus\Routines\Exceptions\RoutineResumeInTransaction;
use App\Bus\Routines\Exceptions\RoutineUpdateCannotWait;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\Models\RoutineUpdate;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\DatabaseManager;
use Spatie\LaravelData\Data;

final readonly class RoutineRunner
{
    public function __construct(
        private Container $container,
        private AdvisoryLock $lock,
        private DatabaseManager $databases,
        private RoutineRegistry $registry,
        private RoutinePayload $payload,
        private RoutineHistory $history,
        private ActionDispatcher $actions,
        private WaitDispatcher $waits,
        private RoutineUpdates $updates,
        private RoutineUndo $undo,
        private AsyncActionDispatcher $async,
        private RoutineStream $stream,
    ) {}

    public function resume(string $id): void
    {
        if ($this->databases->connection()->transactionLevel() > 0) {
            throw RoutineResumeInTransaction::forRun($id);
        }

        $key = 'routine/'.$id;
        $this->lock->runIfFree($key, fn () => $this->resumeLocked(new RunId($id)));
    }

    private function resumeLocked(RunId $id): void
    {
        $context = ResolverContext::of(['run' => $id]);
        $claim = ResolverFactory::build(ClaimRoutineRun::class, $context);
        $claimed = $this->databases->connection()->transaction($claim->claim(...));

        if ($claimed->isEmpty()) {
            return;
        }

        $run = $claimed->get();

        if ($run->status === RoutineStatus::Undoing) {
            $this->undo->finish($run);

            return;
        }

        $definition = $this->registry->definition($run->routineType());
        $routine = $this->container->make($definition->routine);
        $input = $this->payload->routineInput($definition, $run->input);

        $declaration = Reflector::of($definition->routine);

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
        $advance = fn (HistoryPosition $cursor, mixed $request) => $this->advanceYield(
            $run, $routine, $version, $cursor, $request,
        );
        $result = $this->stream->drive($position, $start, $input, $advance);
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
        if ($request instanceof Action) {
            return $this->advanceAction($run, $position, $request);
        }

        if ($request instanceof Timeout && $request->request instanceof Action) {
            $timed = new TimedAction($request->request, $request->seconds);
            $description = $this->actions->describe($timed->action);
            $wait = $timed->waitFor($description);
            $entry = $this->history->matchWait($position, $wait);
            $outcome = $this->async->advance($run, $entry, $timed->action);

            return new YieldResult($entry->id, $outcome);
        }

        if (! $request instanceof Await && ! $request instanceof Timer && ! $request instanceof Until
            && ! $request instanceof Timeout && ! $request instanceof TimeoutAt) {
            throw RoutinePayloadInvalid::forType('routine yield');
        }

        $wait = $this->waits->describe($request, $version);
        $entry = $this->history->matchWait($position, $wait);
        $this->updates->deliverAt($run, $entry, fn (RoutineUpdate $update) => $this->apply($run, $routine, $update));
        $outcome = $this->waits->advance($run, $entry, $wait);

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
        $definition = $this->registry->updateDefinition($run->routineType(), $update->updateType());
        $version = $definition->type->version;
        $type = new RoutineType($definition->input, $version);
        $input = $this->payload->decodeInput($type, $update->input);
        $class = $this->registry->definition($run->routineType())->routine;
        $method = Reflector::of($class)->method($definition->type->name);
        $start = $method->closureOn($routine);
        $position = new HistoryPosition($run->id, $update->id, 0);
        $advance = fn (HistoryPosition $cursor, mixed $request) => $this->advanceUpdate($run, $cursor, $request);
        $result = $this->stream->drive($position, $start, $input, $advance);
        $outcome = $result->outcome;

        if ($outcome->isPending()) {
            throw RoutineUpdateCannotWait::forMethod($update->method);
        }

        if ($outcome->tag === OutcomeTag::Thrown) {
            $this->history->finishUpdate($update, $result->position, OutcomeTag::Thrown, null);

            return;
        }

        $reply = $this->payload->freeze($definition->output, $version, $outcome->result);
        $this->history->finishUpdate($update, $result->position, OutcomeTag::Returned, $reply);
    }

    private function advanceUpdate(RoutineRun $run, HistoryPosition $position, mixed $request): YieldResult
    {
        if (! $request instanceof Action) {
            throw RoutinePayloadInvalid::forType('routine update yield');
        }

        return $this->advanceAction($run, $position, $request);
    }
}
