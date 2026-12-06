<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Tasks\Data\TaskLogsData;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Http\Support\TaskLogStream;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends Resolver<TaskLogsData>
 */
#[Scoped]
final class TaskLogsResolver extends Resolver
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
