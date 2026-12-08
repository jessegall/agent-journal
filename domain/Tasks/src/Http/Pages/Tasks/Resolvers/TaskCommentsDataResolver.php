<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Contracts\ScrollPageResolver;
use App\Http\Pages\PageDataResolver;
use App\Support\Data\RecordIdentity;
use App\Support\IdListPage;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Data\CommentList;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Models\Task;
use Illuminate\Container\Attributes\Scoped;
use Inertia\ScrollMetadata;

/**
 * A page of the comments on a task's Comments tab, the first with the tab and each later one added below it.
 *
 * @extends PageDataResolver<CommentList>
 *
 * @implements ScrollPageResolver<CommentList>
 */
#[Scoped]
final class TaskCommentsDataResolver extends PageDataResolver implements ScrollPageResolver
{
    public function __construct(
        private readonly TaskRequest $request,
        private readonly CommentRepository $comments,
    ) {}

    protected function resolveValue(): CommentList
    {
        return $this->comments->list($this->record(), $this->page());
    }

    public function itemsField(): string
    {
        return 'items';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        return $page->scrollPages();
    }

    private function record(): RecordIdentity
    {
        return new RecordIdentity(Task::linkType(), $this->request->targetId());
    }

    private function page(): IdListPage
    {
        return $this->request->commentsPage();
    }
}
