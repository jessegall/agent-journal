<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\AdvisoryLock;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\Models\RoutineAttempt;
use App\Bus\Routines\Models\RoutineEntry;
use App\Bus\Routines\Models\RoutineRun;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Carbon\CarbonImmutable;
use Illuminate\Database\DatabaseManager;
use PhpOption\Option;

final readonly class AsyncActionDispatcher
{
    public function __construct(
        private AdvisoryLock $lock,
        private DatabaseManager $databases,
        private RoutineRegistry $registry,
        private RoutinePayload $payload,
        private RoutineHistory $history,
        private ActionDispatcher $actions,
        private RoutineQueue $queue,
    ) {}

    public function advance(RoutineRun $run, RoutineEntry $entry, Action $action): RoutineOutcome
    {
        if ($entry->status === EntryStatus::Completed) {
            return $this->actions->advance($run, $entry, $action);
        }

        $selection = $this->selection($entry->id);
        $attempt = $this->databases->connection()->transaction(
            fn () => $this->inspect($run, $entry, $action, $selection),
        );

        if ($entry->status === EntryStatus::Completed) {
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
        $key = 'routine/'.$runId;
        $send = $this->lock->lock($key, fn () => $this->claim($runId, $selection));

        if ($send === null) {
            return;
        }

        try {
            $result = $this->actions->execute($send->definition, $send->action, $send->identity);
        } catch (RoutineActionFailed $failure) {
            $this->lock->lock($key, fn () => $this->refuse($send, $failure->failureCode));

            return;
        }

        $this->lock->lock($key, fn () => $this->settle($send, $result));
        $this->queue->resume($runId);
    }

    private function inspect(
        RoutineRun $run,
        RoutineEntry $entry,
        Action $action,
        AttemptSelection $selection,
    ): RoutineAttempt {
        $found = $this->read($selection);
        $attempt = $found->getOrCall(fn () => $this->create($selection, $action));

        if ($this->expired($entry)) {
            if ($attempt->dispatch_state === AttemptStatus::Ready) {
                $attempt->revoke();
            }

            $this->history->expire($run, $entry);
        }

        return $attempt;
    }

    private function create(AttemptSelection $selection, Action $action): RoutineAttempt
    {
        if (! $action->input instanceof DurableAction) {
            throw RoutinePayloadInvalid::forType($action->input::class);
        }

        $key = $action->input->resourceKey($selection->identity);

        return RoutineAttempt::ready($selection, $key);
    }

    private function claim(string $runId, AttemptSelection $selection): LateAction|null
    {
        return $this->databases->connection()->transaction(fn () => $this->claimOnWriter($runId, $selection));
    }

    private function claimOnWriter(string $runId, AttemptSelection $selection): LateAction|null
    {
        $run = $this->run($runId);
        $entry = $this->entry($selection->identity->entryId);
        $attempt = $this->read($selection)->getOrElse(null);

        if ($run === null || $entry === null || $entry->workflow_id !== $runId || $attempt === null
            || $attempt->dispatch_state !== AttemptStatus::Ready || $entry->status !== EntryStatus::Pending
            || ! $run->status->isRunnable()) {
            return null;
        }

        if ($this->expired($entry)) {
            $attempt->revoke();
            $this->history->expire($run, $entry);

            return null;
        }

        $request = $entry->request();
        $stored = $request->input['action'] ?? null;

        if (! is_array($stored) || ! is_string($stored['type'] ?? null) || ! is_int($stored['version'] ?? null)
            || ! is_array($stored['input'] ?? null)) {
            throw RoutinePayloadInvalid::forType($request->type->key());
        }

        $type = new RoutineType($stored['type'], $stored['version']);
        $definition = $this->registry->actionDefinition($type);
        $description = new RequestDescription($type, $stored['input']);
        $action = $this->payload->storedAction($definition, $description);
        $attempt->claim();

        return new LateAction($run, $entry, $attempt, $definition, $action, $selection->identity);
    }

    private function settle(LateAction $sent, ActionResult $result): void
    {
        $this->databases->connection()->transaction(fn () => $this->record($sent, $result));
    }

    private function record(LateAction $sent, ActionResult $result): void
    {
        $entry = $this->entry($sent->entry->id);
        $run = $this->run($sent->run->id);
        $selection = new AttemptSelection($sent->identity, $sent->attempt->generation);
        $attempt = $this->read($selection)->getOrElse(null);

        if ($entry === null || $run === null || $attempt === null || $attempt->send_state !== SendStatus::Sending) {
            return;
        }

        if ($entry->status === EntryStatus::Pending && $this->expired($entry)) {
            $this->history->expire($run, $entry);
        }

        if ($entry->status === EntryStatus::Pending) {
            $this->actions->settle($run, $entry, $sent->definition, $result);
        } elseif ($result->inverse !== null) {
            $entry->rememberInverse($this->actions->describe($result->inverse));
        }

        $attempt->reconcile();
    }

    private function refuse(LateAction $sent, string $code): void
    {
        $this->databases->connection()->transaction(function () use ($sent, $code): void {
            $entry = $this->entry($sent->entry->id);
            $run = $this->run($sent->run->id);
            $selection = new AttemptSelection($sent->identity, $sent->attempt->generation);
            $attempt = $this->read($selection)->getOrElse(null);

            if ($entry === null || $run === null || $attempt === null || $attempt->send_state !== SendStatus::Sending) {
                return;
            }

            if ($entry->status === EntryStatus::Pending) {
                $failure = $this->expired($entry) ? 'timeout' : $code;
                $this->history->recordFailure($run, $entry, $failure);
            }

            $attempt->reconcile();
        });

        $this->queue->resume($sent->run->id);
    }

    private function selection(string $entryId, int $generation = 1): AttemptSelection
    {
        $identity = new ActionIdentity($entryId, ActionDirection::Forward);

        return new AttemptSelection($identity, $generation);
    }

    private function expired(RoutineEntry $entry): bool
    {
        $deadline = $entry->deadline_at;

        return $deadline !== null && $deadline->lessThanOrEqualTo(CarbonImmutable::now());
    }

    /**
     * @return Option<RoutineAttempt>
     */
    private function read(AttemptSelection $selection): Option
    {
        $context = ResolverContext::of(['attempt' => $selection]);
        $reader = ResolverFactory::build(ReadRoutineAttempt::class, $context);

        return $reader->read();
    }

    private function entry(string $id): RoutineEntry|null
    {
        $entry = new RunId($id);
        $context = ResolverContext::of(['entry' => $entry]);
        $reader = ResolverFactory::build(ReadRoutineEntryId::class, $context);

        return $reader->read()->getOrElse(null);
    }

    private function run(string $id): RoutineRun|null
    {
        $run = new RunId($id);
        $context = ResolverContext::of(['run' => $run]);
        $reader = ResolverFactory::build(ReadRoutineRun::class, $context);

        return $reader->read()->getOrElse(null);
    }
}
