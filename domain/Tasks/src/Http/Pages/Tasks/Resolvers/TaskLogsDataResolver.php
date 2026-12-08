<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Tasks\Data\TaskLogsData;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Http\Support\TaskLogStream;
use Illuminate\Container\Attributes\Scoped;

/**
 * The latest logs shown on the task's Logs tab.
 *
 * @extends PageDataResolver<TaskLogsData>
 */
#[Scoped]
final class TaskLogsDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly TaskRequest $request,
        private readonly TaskLogStream $stream,
    ) {}

    protected function resolveValue(): TaskLogsData
    {
        return TaskLogsData::from(['newest' => $this->stream->page($this->request->targetId(), '')]);
    }
}
