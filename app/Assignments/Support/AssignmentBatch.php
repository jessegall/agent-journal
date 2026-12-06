<?php

declare(strict_types=1);

namespace App\Assignments\Support;

use App\Assignments\AssignmentGroup;
use App\Assignments\AssignmentOutcome;
use App\Assignments\Contracts\AssignmentProviderRegistry;
use App\Assignments\Enums\AssignmentOutcomeType;
use App\Assignments\Storage\AssignmentStorage;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;

/**
 * The steps of a batch command over a group its owner collected: check every record with its owner, learn which are
 * finished with one call per owner, and give, clear or skip each record. The writer decides the root's rule.
 */
final readonly class AssignmentBatch
{
    public function __construct(
        private AssignmentProviderRegistry $providers,
        private AssignmentStorage $store,
    ) {}

    /**
     * Checks every record of the owner's group under a key-share lock and returns the group with the records whose
     * work is finished.
     *
     * @return array{AssignmentGroup, list<RecordIdentity>}
     */
    public function checkedGroup(AssignmentGroup $group): array
    {
        $byType = [];

        foreach ($group->records as $record) {
            $this->providers->assertRegistered($record->type);
        }

        foreach ($group->records as $record) {
            $byType[$record->type][] = $this->providers->recordProvider($record->type)->requireAssignable($record);
        }

        $finished = [];

        foreach ($byType as $type => $assignable) {
            array_push($finished, ...$this->providers->recordProvider($type)->finishedRecords($assignable));
        }

        return [
            $group,
            $finished,
        ];
    }

    /**
     * @param  list<RecordIdentity>  $finished
     */
    public function isFinished(RecordIdentity $record, array $finished): bool
    {
        return array_any($finished, fn (RecordIdentity $over) => $over->isSameAs($record));
    }

    /**
     * Gives the record to the recipient: fills it when unheld, replaces another holder, leaves the same holder.
     */
    public function giveTo(RecordIdentity $record, AssigneeIdentity $recipient): AssignmentResult
    {
        $current = $this->store->lockCurrent($record);

        if ($current->isEmpty()) {
            $after = $this->store->assignIfUnassigned($record, $recipient);

            return AssignmentResult::changed($record, null, $after);
        }

        if ($current->get()->holder()->isSameAs($recipient)) {
            return AssignmentResult::unchanged($record, $current->get());
        }

        $after = $this->store->replace($current->get(), $recipient);

        return AssignmentResult::changed($record, $current->get(), $after);
    }

    public function clear(RecordIdentity $record): AssignmentResult
    {
        $current = $this->store->lockCurrent($record);

        if ($current->isEmpty()) {
            return AssignmentResult::unchanged($record, null);
        }

        $this->store->remove($current->get());

        return AssignmentResult::changed($record, $current->get(), null);
    }

    public function skip(RecordIdentity $record): AssignmentResult
    {
        $current = $this->store->lockCurrent($record)->getOrElse(null);

        return new AssignmentResult(
            [
                new AssignmentOutcome(
                    $record,
                    $current,
                    AssignmentOutcomeType::SkippedFinished,
                ),
            ],
            [],
        );
    }
}
