<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Pages\Resolver;
use App\Support\Data\RecordIdentity;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\CommentList;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Models\Task;

/**
 * A page of the comments on a task's Comments tab.
 *
 * @extends Resolver<CommentList>
 */
final class TaskCommentsResolver extends Resolver
{
    public function __construct(
        private readonly TaskRequest $request,
        private readonly CommentRepository $comments,
    ) {}

    public function resolve(): CommentList
    {
        $record = new RecordIdentity(Task::linkType(), $this->request->targetId());

        return $this->comments->list($record, $this->request->commentsPage());
    }
}
