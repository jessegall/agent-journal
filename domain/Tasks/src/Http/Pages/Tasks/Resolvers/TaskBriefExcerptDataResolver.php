<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Shell\Enums\ReadView;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Dtos\TaskText;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Http\View\TaskBriefExcerpt;
use Illuminate\Container\Attributes\Scoped;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The part of a task's brief at the place the page's address names, read from the task's current brief.
 *
 * @extends PageDataResolver<TaskBriefExcerpt>
 */
#[Scoped]
final class TaskBriefExcerptDataResolver extends PageDataResolver
{
    public function __construct(
        private readonly TaskRequest $request,
        private readonly TaskRepository $tasks,
        private readonly TaskBriefLocationDataResolver $location,
    ) {}

    protected function resolveValue(): TaskBriefExcerpt
    {
        try {
            $details = $this->tasks->details($this->request->targetId(), ReadView::Context);
        } catch (TaskMissing $missing) {
            throw new NotFoundHttpException(previous: $missing);
        }

        $brief = $details->text instanceof TaskText ? $details->text->brief : '';
        $location = $this->location->resolve();

        return TaskBriefExcerpt::at($location, $brief, $details->revision);
    }
}
