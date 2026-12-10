<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Support;

use App\Deprecated\Assignments\AssignmentSet;
use App\Deprecated\Assignments\Contracts\AssigneeSource;
use App\Deprecated\Assignments\Contracts\AssignmentProviderRegistry;
use App\Deprecated\Assignments\Contracts\AssignmentSource;
use App\Deprecated\Assignments\CursorPage;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\Assign\AssigneeName;
use App\Deprecated\Support\Assign\Assignment;
use App\Deprecated\Support\Assign\AssignmentHolder;
use App\Deprecated\Support\AssignmentHolderReader;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdListPage;

/**
 * Reads actors' names and eligible actors through the owner of each actor type, one call per type.
 *
 * @deprecated
 */
final readonly class ActorNameReader implements AssigneeSource
{
    public function __construct(
        private AssignmentProviderRegistry $providers,
        private AssignmentSource $assignments,
    ) {}

    /**
     * @param  list<AssigneeIdentity>  $actors
     * @return list<AssigneeName>
     */
    public function names(array $actors): array
    {
        $names = [];

        $actorTypes = array_map(fn (AssigneeIdentity $actor) => $actor->type, $actors);
        $types = array_unique($actorTypes, SORT_REGULAR);

        foreach ($types as $type) {
            $matching = array_filter($actors, fn (AssigneeIdentity $actor) => $actor->type === $type);
            $typeActors = array_values($matching);
            array_push($names, ...$this->providers->assigneeProvider($type)->names($typeActors));
        }

        return $names;
    }

    /**
     * @return CursorPage<AssigneeName>
     */
    public function eligible(string $type, IdListPage $page): CursorPage
    {
        return $this->providers->assigneeProvider($type)->eligible($page);
    }

    /**
     * @param  list<RecordIdentity>  $records
     */
    public function holdersOfRecords(array $records): AssignmentHolderReader
    {
        return $this->holdersOf($this->assignments->assignmentsFor($records));
    }

    public function holdersOf(AssignmentSet $assignments): AssignmentHolderReader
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

        return new AssignmentHolderReader($holders);
    }
}
