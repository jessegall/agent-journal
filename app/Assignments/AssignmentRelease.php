<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Assignments\Contracts\AssignmentProviders;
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

    public function __construct(private AssignmentStorage $storage, private AssignmentProviders $providers) {}

    public function releaseWhoCannotJoin(AssigneeIdentity $holder, ProjectOwner $owner): AssignmentResult
    {
        return $this->storage->releaseWhere($holder, fn (array $rows) => $this->whoCannotJoin($rows, $owner));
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
     * @param  list<Assignment>  $rows
     * @return list<Assignment>
     */
    private function whoCannotJoin(array $rows, ProjectOwner $owner): array
    {
        $groups = [];

        foreach ($rows as $row) {
            $groups[$row->record->type][] = $row;
        }

        $released = [];

        foreach ($groups as $type => $group) {
            $provider = $this->providers->recordProvider($type);

            foreach (array_chunk($group, self::OWNER_READ_LIMIT) as $slice) {
                $owners = $provider->ownersOf(array_map(fn (Assignment $row) => $row->record, $slice));

                foreach ($slice as $row) {
                    $recordOwner = $owners[$row->record->id] ?? null;

                    if ($recordOwner === null || ! $owner->canJoin($recordOwner)) {
                        $released[] = $row;
                    }
                }
            }
        }

        return $released;
    }
}
