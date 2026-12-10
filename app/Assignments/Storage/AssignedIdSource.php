<?php

declare(strict_types=1);

namespace App\Assignments\Storage;

use App\Assignments\Contracts\AssignedIdSource as AssignedIdSourceContract;
use App\Assignments\Contracts\SharedHolderQuery;
use App\Records\Models\AssignmentRecord;
use App\Support\Assign\AssigneeIdentity;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * The assigned record ids as fresh subqueries on the assignments model, each selecting record_id only, for a domain
 * query on the same connection to filter by. Nothing here runs them.
 *
 * @deprecated
 */
final readonly class AssignedIdSource implements AssignedIdSourceContract
{
    public function __construct(private SharedHolderQuery $shared) {}

    public function heldIds(string $type, AssigneeIdentity $holder): Builder
    {
        return AssignmentRecord::query()
            ->acrossSignIns()
            ->recordIds()
            ->withRecordType($type)
            ->heldOrShared($holder, $this->shared->sharedWith($holder));
    }

    public function assignedIds(string $type): Builder
    {
        return AssignmentRecord::query()->assignedRecordIds($type);
    }
}
