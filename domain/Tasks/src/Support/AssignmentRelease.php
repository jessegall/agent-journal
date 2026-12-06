<?php

declare(strict_types=1);

namespace Domain\Tasks\Support;

use App\Assignments\Contracts\AssignmentProviderRegistry;
use App\Assignments\Contracts\AssignmentStorage;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Exceptions\CrossProjectEdge;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\Assignment;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;

final readonly class AssignmentRelease
{
    private const int OWNER_READ_LIMIT = 100;

    public function __construct(private AssignmentStorage $storage, private AssignmentProviderRegistry $providers) {}

    public function releaseWhoCannotJoin(AssigneeIdentity $holder, ProjectOwner $owner): AssignmentResult
    {
        return $this->storage->releaseWhere($holder, fn (array $held) => $this->whoCannotJoin($held, $owner));
    }

    public function assertJoinable(ProjectOwner $owner, RecordIdentity $record): void
    {
        $recordOwner = $this->providers->recordProvider($record->type)->ownersOf([$record])[$record->id]
            ?? throw RecordUnavailable::for($record);

        if (! $owner->canJoin($recordOwner)) {
            throw CrossProjectEdge::forRecord("{$record->type} {$record->id}");
        }
    }

    /**
     * @param  list<Assignment>  $assignments
     * @return list<Assignment>
     */
    private function whoCannotJoin(array $assignments, ProjectOwner $owner): array
    {
        $groups = [];

        foreach ($assignments as $assignment) {
            $groups[$assignment->record->type][] = $assignment;
        }

        $released = [];

        foreach ($groups as $type => $group) {
            $provider = $this->providers->recordProvider($type);

            foreach (array_chunk($group, self::OWNER_READ_LIMIT) as $slice) {
                $owners = $provider->ownersOf(array_map(fn (Assignment $assignment) => $assignment->record, $slice));

                foreach ($slice as $assignment) {
                    $recordOwner = $owners[$assignment->record->id] ?? null;

                    if ($recordOwner === null || ! $owner->canJoin($recordOwner)) {
                        $released[] = $assignment;
                    }
                }
            }
        }

        return $released;
    }
}
