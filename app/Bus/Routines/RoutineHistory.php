<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Contracts\GuardedAction;
use App\Bus\Routines\Enums\OutcomeTag;
use App\Bus\Routines\Enums\SendStatus;
use App\Bus\Routines\Enums\UpdateStatus;
use App\Bus\Routines\Exceptions\RoutineHistoryMismatch;
use App\Bus\Routines\Exceptions\RoutinePayloadInvalid;
use App\Bus\Routines\Models\RoutineEntry;
use App\Bus\Routines\Models\RoutineRun;
use App\Bus\Routines\Models\RoutineUpdate;
use DateTimeImmutable;
use PhpOption\Option;

final readonly class RoutineHistory
{
    public function __construct(private RoutineWriter $writer) {}

    public function matchOrAppend(HistoryPosition $position, RequestDescription $request): RoutineEntry
    {
        return $this->matchRequest($position, $request);
    }

    public function matchWait(HistoryPosition $position, WaitDefinition $wait): RoutineEntry
    {
        return $this->matchRequest($position, $wait->request, $wait->dueAt);
    }

    private function matchRequest(
        HistoryPosition $position,
        RequestDescription $request,
        DateTimeImmutable|null $deadline = null,
    ): RoutineEntry {
        return $this->writer->write(fn () => $this->match($position, $request, $deadline));
    }

    /**
     * @param  array<string, mixed>  $result
     */
    public function complete(
        RoutineRun $run,
        RoutineEntry $entry,
        array $result,
        RequestDescription|null $inverse = null,
        ActionIdentity|null $discharge = null,
    ): void {
        $this->writer->write(function () use ($run, $entry, $result, $inverse, $discharge): void {
            $sequence = $run->takeSequence();
            $entry->complete($result, $sequence, $inverse);

            if ($discharge !== null) {
                $this->discharge($entry, $discharge);
            }
        });
    }

    private function discharge(RoutineEntry $cleanup, ActionIdentity $discharge): void
    {
        $reader = RoutineRecord::readerForId(ReadRoutineEntryId::class, $discharge->entryId);
        $owned = $reader->read()->getOrElse(null);

        if ($this->hasNoOwnedCleanup($owned, $cleanup)) {
            throw RoutinePayloadInvalid::forType('routine discharge');
        }

        $owned->dischargeBy($cleanup);
    }

    /**
     * @param  array<string, mixed>  $result
     */
    public function finish(RoutineRun $run, HistoryPosition $position, array $result): void
    {
        $this->writer->write(function () use ($run, $position, $result): void {
            $this->assertTailMatches($position);
            $run->complete($result);
        });
    }

    public function fail(RoutineRun $run, HistoryPosition $position): void
    {
        $this->writer->write(function () use ($run, $position): void {
            $this->assertTailMatches($position);
            $run->beginUndo('routine_failed');
        });
    }

    /**
     * @param  array<string, mixed>|null  $reply
     */
    public function finishUpdate(
        RoutineUpdate $update,
        HistoryPosition $position,
        OutcomeTag $tag,
        array|null $reply = null,
    ): void {
        $this->writer->write(fn () => $this->settleUpdate($update, $position, $tag, $reply));
    }

    /**
     * @param  array<string, mixed>|null  $reply
     */
    private function settleUpdate(
        RoutineUpdate $update,
        HistoryPosition $position,
        OutcomeTag $tag,
        array|null $reply = null,
    ): void {
        $this->assertTailMatches($position);
        $code = $tag === OutcomeTag::Thrown ? 'update_failed' : null;

        if ($update->status === UpdateStatus::Settled) {
            if ($this->hasDifferentUpdate($update, $tag, $reply, $code)) {
                $expected = new RequestDescription($update->update_type, ['tag' => $update->outcome_tag?->value]);
                $actual = new RequestDescription($update->update_type, ['tag' => $tag->value]);

                throw RoutineHistoryMismatch::at($position, $expected, $actual);
            }

            return;
        }

        $update->settle($tag, $reply, $code);
    }

    public function expire(RoutineRun $run, RoutineEntry $entry): void
    {
        $this->recordFailure($run, $entry, 'timeout');
    }

    public function recordFailure(RoutineRun $run, RoutineEntry $entry, string $code): void
    {
        $this->writer->write(function () use ($run, $entry, $code): void {
            $sequence = $run->takeSequence();
            $entry->recordFailure($code, $sequence);
        });
    }

    public function block(RoutineRun $run, RoutineHistoryMismatch $failure): void
    {
        $run->block($failure->fields());
    }

    public function canSend(Action $action): bool
    {
        if (! $this->hasGuardedInput($action)) {
            return true;
        }

        $selection = new AttemptSelection($action->input->dependsOn(), 1);
        $attempt = RoutineRecord::reader(ReadRoutineAttempt::class, $selection)->read()->getOrElse(null);

        return $attempt === null || $attempt->send_state !== SendStatus::Sending;
    }

    private function match(
        HistoryPosition $position,
        RequestDescription $request,
        DateTimeImmutable|null $deadline = null,
    ): RoutineEntry {
        $found = $this->read($position);

        if ($found->isEmpty()) {
            return RoutineEntry::intend($position, $request, $deadline);
        }

        $entry = $found->get();
        $expected = $entry->request;

        if ($this->hasChangedRecordedRequest($entry, $position, $expected, $request)) {
            throw RoutineHistoryMismatch::at($position, $expected, $request);
        }

        return $entry;
    }

    private function assertTailMatches(HistoryPosition $position): void
    {
        $tail = $this->read($position);

        if ($tail->isDefined()) {
            throw RoutineHistoryMismatch::at($position, $tail->get()->request);
        }
    }

    /**
     * @return Option<RoutineEntry>
     */
    private function read(HistoryPosition $position): Option
    {
        return RoutineRecord::reader(ReadRoutineEntry::class, $position)->read();
    }

    /** @phpstan-assert-if-false !=null $owned */
    private function hasNoOwnedCleanup(
        \App\Bus\Routines\Models\RoutineEntry|null $owned,
        \App\Bus\Routines\Models\RoutineEntry $cleanup,
    ): bool
    {
        return $owned === null || $owned->workflow_id !== $cleanup->workflow_id;
    }

    private function hasDifferentUpdate(
        \App\Bus\Routines\Models\RoutineUpdate $update,
        mixed $tag,
        array|null $reply = null,
        string|null $code = null,
    ): bool
    {
        return $update->outcome_tag !== $tag || $update->reply !== $reply || $update->failure_code !== $code;
    }

    private function hasGuardedInput(\App\Bus\Routines\Action $action): bool
    {
        return $action->input instanceof GuardedAction;
    }

    private function hasChangedRecordedRequest(
        \App\Bus\Routines\Models\RoutineEntry $entry,
        \App\Bus\Routines\HistoryPosition $position,
        \App\Bus\Routines\RequestDescription $expected,
        \App\Bus\Routines\RequestDescription $request,
    ): bool
    {
        return $entry->position !== $position->position || $expected->fields() !== $request->fields();
    }
}
