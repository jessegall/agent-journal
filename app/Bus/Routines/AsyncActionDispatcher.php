<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\AdvisoryLock;
use App\Bus\Routines\Contracts\DurableAction;
use App\Bus\Routines\Enums\ActionDirection;
use App\Bus\Routines\Enums\AttemptStatus;
use App\Bus\Routines\Enums\EntryStatus;
use App\Bus\Routines\Enums\SendStatus;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\Models\RoutineAttempt;
use App\Bus\Routines\Models\RoutineEntry;
use App\Bus\Routines\Models\RoutineRun;
use Carbon\CarbonImmutable;
use PhpOption\Option;

final readonly class AsyncActionDispatcher
{
    public function __construct(
        private AdvisoryLock $lock,
        private RoutineWriter $writer,
        private RoutineRegistry $registry,
        private RoutinePayload $payload,
        private RoutineHistory $history,
        private ActionDispatcher $actions,
        private RoutineQueue $queue,
    ) {}

    public function advance(RoutineRun $run, RoutineEntry $entry, Action $action): RoutineOutcome
    {
        if ($entry->isCompleted()) {
            return $this->actions->advance($run, $entry, $action);
        }

        return $this->waitForAttempt($run, $entry, $action);
    }

    private function waitForAttempt(RoutineRun $run, RoutineEntry $entry, Action $action): RoutineOutcome
    {
        $selection = $this->selection($entry->id);

        $attempt = $this->writer->write(
            fn () => $this->inspect($run, $entry, $action, $selection),
        );

        if ($attempt === null) {
            return RoutineOutcome::failed('timeout');
        }

        if ($attempt->dispatch_state === AttemptStatus::Ready) {
            $this->queue->attempt($run->id, $selection);
        }

        return RoutineOutcome::pending();
    }

    public function work(string $runId, string $entryId, int $generation): void
    {
        $selection = $this->selection($entryId, $generation);
        $key = RoutineLock::key($runId);
        $send = $this->lock->lock($key, fn () => $this->claim($runId, $selection));

        if ($send === null) {
            return;
        }

        $result = $this->send($send);
        $this->lock->lock($key, fn () => $this->settle($send, $result));
        $this->queue->resume($runId);
    }

    private function send(LateAction $send): ActionResult|RoutineActionFailed
    {
        try {
            return $this->actions->execute($send->definition, $send->action, $send->identity);
        } catch (RoutineActionFailed $failure) {
            return $failure;
        }
    }

    private function inspect(
        RoutineRun $run,
        RoutineEntry $entry,
        Action $action,
        AttemptSelection $selection,
    ): RoutineAttempt|null {
        $found = $this->read($selection);
        $attempt = $found->getOrCall(fn () => $this->create($selection, $action));

        if ($this->hasExpired($entry)) {
            if ($attempt->dispatch_state === AttemptStatus::Ready) {
                $attempt->revoke();
            }

            $this->history->expire($run, $entry);

            return null;
        }

        return $attempt;
    }

    private function create(AttemptSelection $selection, Action $action): RoutineAttempt
    {
        if (! $this->hasDurableInput($action)) {
            throw RoutinePayloadInvalid::forType($action->input::class);
        }

        $key = $action->input->resourceKey($selection->identity);

        return RoutineAttempt::ready($selection, $key);
    }

    private function claim(string $runId, AttemptSelection $selection): LateAction|null
    {
        return $this->writer->write(fn () => $this->claimOnWriter($runId, $selection));
    }

    private function claimOnWriter(string $runId, AttemptSelection $selection): LateAction|null
    {
        $run = RoutineRecord::readerForId(ReadRoutineRun::class, $runId)->read()->getOrElse(null);
        $entryReader = RoutineRecord::readerForId(ReadRoutineEntryId::class, $selection->identity->entryId);
        $entry = $entryReader->read()->getOrElse(null);
        $attempt = $this->read($selection)->getOrElse(null);

        if ($this->hasNoReadyDispatch($run, $entry, $runId, $attempt)) {
            return null;
        }

        if ($this->hasExpired($entry)) {
            $attempt->revoke();
            $this->history->expire($run, $entry);

            return null;
        }

        $request = $entry->request;
        $stored = $request->input['action'] ?? null;

        if ($this->hasInvalidDispatchPayload($stored)) {
            throw RoutinePayloadInvalid::forType($request->type->key());
        }

        $type = new RoutineType($stored['type'], $stored['version']);
        $definition = $this->registry->actionDefinition($type);
        $description = new RequestDescription($type, $stored['input']);
        $action = $this->payload->storedAction($definition, $description);
        $attempt->claim();

        return new LateAction($run, $entry, $attempt, $definition, $action, $selection->identity);
    }

    private function settle(LateAction $sent, ActionResult|RoutineActionFailed $result): void
    {
        $this->writer->write(fn () => $this->record($sent, $result));
    }

    private function record(LateAction $sent, ActionResult|RoutineActionFailed $result): void
    {
        $entryReader = RoutineRecord::readerForId(ReadRoutineEntryId::class, $sent->entry->id);
        $runReader = RoutineRecord::readerForId(ReadRoutineRun::class, $sent->run->id);
        $entry = $entryReader->read()->getOrElse(null);
        $run = $runReader->read()->getOrElse(null);
        $selection = new AttemptSelection($sent->identity, $sent->attempt->generation);
        $attempt = $this->read($selection)->getOrElse(null);

        if ($this->hasNoSendingAttempt($entry, $run, $attempt)) {
            return;
        }

        if ($this->hasExpiredPendingEntry($entry)) {
            $this->history->expire($run, $entry);
        }

        if ($entry->isCompleted()) {
            $this->recordLateEffect($entry, $result);
        } elseif ($this->isRoutineActionFailed($result)) {
            $this->history->recordFailure($run, $entry, $result->failureCode);
        } else {
            $this->actions->settle($run, $entry, $sent->definition, $result);
        }

        $attempt->reconcile();
    }

    private function recordLateEffect(RoutineEntry $entry, ActionResult|RoutineActionFailed $result): void
    {
        if ($this->hasInverseAction($result)) {
            $entry->rememberInverse($this->actions->describe($result->inverse));
        }
    }

    private function selection(string $entryId, int $generation = 1): AttemptSelection
    {
        $identity = new ActionIdentity($entryId, ActionDirection::Forward);

        return new AttemptSelection($identity, $generation);
    }

    private function hasExpired(RoutineEntry $entry): bool
    {
        $deadline = $entry->deadline_at;

        return $deadline !== null && $deadline->lessThanOrEqualTo(CarbonImmutable::now());
    }

    /**
     * @return Option<RoutineAttempt>
     */
    private function read(AttemptSelection $selection): Option
    {
        return RoutineRecord::reader(ReadRoutineAttempt::class, $selection)->read();
    }

    /** @phpstan-assert-if-true RoutineActionFailed $result */
    private function isRoutineActionFailed(
        ActionResult|RoutineActionFailed $result,
    ): bool {
        return $result instanceof RoutineActionFailed;
    }

    private function hasDurableInput(\App\Bus\Routines\Action $action): bool
    {
        return $action->input instanceof DurableAction;
    }

    /**
     * @phpstan-assert-if-false !=null $run
     * @phpstan-assert-if-false !=null $entry
     * @phpstan-assert-if-false !=null $attempt
     */
    private function hasNoReadyDispatch(
        \App\Bus\Routines\Models\RoutineRun|null $run,
        \App\Bus\Routines\Models\RoutineEntry|null $entry,
        string $runId,
        \App\Bus\Routines\Models\RoutineAttempt|null $attempt = null,
    ): bool
    {
        return $run === null || $entry === null || $entry->workflow_id !== $runId || $attempt === null
            || $attempt->dispatch_state !== AttemptStatus::Ready || $entry->status !== EntryStatus::Pending
            || ! $run->status->isRunnable();
    }

    /** @phpstan-assert-if-false =array<array-key, mixed> $stored */
    private function hasInvalidDispatchPayload(mixed $stored): bool
    {
        return ! is_array($stored) || ! is_string($stored['type'] ?? null) || ! is_int($stored['version'] ?? null)
            || ! is_array($stored['input'] ?? null);
    }

    /**
     * @phpstan-assert-if-false !=null $entry
     * @phpstan-assert-if-false !=null $run
     * @phpstan-assert-if-false !=null $attempt
     */
    private function hasNoSendingAttempt(
        \App\Bus\Routines\Models\RoutineEntry|null $entry = null,
        \App\Bus\Routines\Models\RoutineRun|null $run = null,
        \App\Bus\Routines\Models\RoutineAttempt|null $attempt = null,
    ): bool
    {
        return $entry === null || $run === null || $attempt === null || $attempt->send_state !== SendStatus::Sending;
    }

    private function hasExpiredPendingEntry(\App\Bus\Routines\Models\RoutineEntry $entry): bool
    {
        return $entry->status === EntryStatus::Pending && $this->hasExpired($entry);
    }

    /** @phpstan-assert-if-true =\App\Bus\Routines\ActionResult $result */
    private function hasInverseAction(
        \App\Bus\Routines\ActionResult|\App\Bus\Routines\Exceptions\RoutineActionFailed $result,
    ): bool
    {
        return $result instanceof ActionResult && $result->inverse !== null;
    }
}
