<?php

declare(strict_types=1);

namespace App\Actors\Repositories\Support;

use App\Assignments\AssignmentSet;
use App\Assignments\Contracts\AssigneeRepository as AssigneeResolverContract;
use App\Assignments\Contracts\AssignmentProviders;
use App\Assignments\Contracts\AssignmentRepository;
use App\Assignments\CursorPage;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssigneeName;
use App\Support\Assign\Assignment;
use App\Support\Assign\AssignmentHolder;
use App\Support\AssignmentHolders;
use App\Support\IdListPaging;
use App\Support\RecordIdentity;

/**
 * Reads actors' names and eligible actors through the owner of each actor type, one call per type.
 */
final readonly class ActorNameReader implements AssigneeResolverContract
{
    public function __construct(private AssignmentProviders $providers, private AssignmentRepository $assignments) {}

    /**
     * @param  list<AssigneeIdentity>  $actors
     * @return list<AssigneeName>
     */
    public function names(array $actors): array
    {
        $names = [];

        foreach (array_unique(
            array_map(fn (AssigneeIdentity $actor) => $actor->type, $actors),
            SORT_REGULAR,
        ) as $type) {
            array_push(
                $names,
                ...$this->providers->assigneeProvider($type)->names(
                    array_values(array_filter($actors, fn (AssigneeIdentity $actor) => $actor->type === $type)),
                ),
            );
        }

        return $names;
    }

    /**
     * @return CursorPage<AssigneeName>
     */
    public function eligible(string $type, IdListPaging $page): CursorPage
    {
        return $this->providers->assigneeProvider($type)->eligible($page);
    }

    /**
     * @param  list<RecordIdentity>  $records
     */
    public function holdersOfRecords(array $records): AssignmentHolders
    {
        return $this->holdersOf($this->assignments->assignmentsFor($records));
    }

    public function holdersOf(AssignmentSet $assignments): AssignmentHolders
    {
        $names = $this->names(
            array_map(fn (Assignment $assignment) => $assignment->holder(), $assignments->assignments),
        );

        $holders = [];

        foreach ($assignments->assignments as $assignment) {
            foreach ($names as $name) {
                if ($name->assignee->isSameAs($assignment->holder())) {
                    $holders[] = new AssignmentHolder($assignment, $name->name);
                }
            }
        }

        return new AssignmentHolders($holders);
    }
}
