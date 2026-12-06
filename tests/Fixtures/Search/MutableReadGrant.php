<?php

declare(strict_types=1);

namespace Tests\Fixtures\Search;

use App\Access\Contracts\ReadGrant;
use App\Access\Exceptions\ReadGrantRefused;
use App\Shell\Dtos\AllowedNameList;
use App\Support\Reads\Data\ReadRequest;

/**
 * An agent's tasks_read grant scoped to the task ids it holds now, allowing every other read; a test revokes a
 * task between two calls.
 */
final class MutableReadGrant implements ReadGrant
{
    /**
     * @param  list<string>  $taskIds
     */
    public function __construct(private array $taskIds) {}

    public function revoke(string $taskId): void
    {
        $this->taskIds = array_values(array_diff($this->taskIds, [$taskId]));
    }

    public function allows(ReadRequest $request): bool
    {
        if ($request->name !== 'tasks_read') {
            return true;
        }

        if ($request->isDiscovery) {
            return $this->taskIds !== [];
        }

        return $request->target !== null && in_array($request->target, $this->taskIds, true);
    }

    public function assertAllowed(ReadRequest $request): void
    {
        if (! $this->allows($request)) {
            throw ReadGrantRefused::because('not granted');
        }
    }

    public function allowedTargets(string $name): AllowedNameList
    {
        return $name === 'tasks_read' ? AllowedNameList::only($this->taskIds) : AllowedNameList::all();
    }
}
