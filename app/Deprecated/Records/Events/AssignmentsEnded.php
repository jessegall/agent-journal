<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Events;

use App\Deprecated\Assignments\Events\AssignmentEvent;
use App\Deprecated\Support\IdList;

/**
 * These assignments ended: released, replaced by a new one, or removed. Raised once the change has committed, so a
 * reader holding any of them knows it no longer stands.
 *
 * @deprecated
 */
final readonly class AssignmentsEnded implements AssignmentEvent
{
    /**
     * @param  list<string>  $assignmentIds
     */
    public function __construct(public array $assignmentIds) {}

    /**
     * Whether any of these assignments ended.
     *
     * @param  string|list<string>  ...$ids
     */
    public function endsAnyOf(array|string ...$ids): bool
    {
        $flatIds = IdList::flatten($ids);

        return array_intersect($this->assignmentIds, $flatIds) !== [];
    }
}
