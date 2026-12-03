<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Tasks\Exceptions\TaskLocationUnavailable;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Http\View\TaskBriefExcerpt;
use Domain\Tasks\Http\View\TaskReaderRead;
use Domain\Tasks\Http\View\TaskReaderView;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The task the Tasks page's address opens beside the list, at the tab it asks for with the excerpt of its brief it
 * asks for; none on the list alone, and a task that is gone is not found.
 *
 * @extends Resolver<TaskReaderView|null>
 */
final class OpenTaskResolver extends Resolver
{
    private const int EXCERPT_CHARACTERS = 2000;

    public function __construct(private readonly TaskReaderRead $reader, private readonly TaskRequest $request) {}

    public function resolve(): TaskReaderView|null
    {
        if (! $this->request->isForTask()) {
            return null;
        }

        try {
            $task = $this->reader->read($this->request->taskId(), $this->request);

            return new TaskReaderView($task, $this->request->chosenTab(), $this->excerptOf($task->brief, $task->revision));
        } catch (TaskMissing|TaskLocationUnavailable $missing) {
            throw new NotFoundHttpException(previous: $missing);
        }
    }

    /**
     * @throws TaskLocationUnavailable
     */
    private function excerptOf(string $brief, int $revision): TaskBriefExcerpt|null
    {
        if (! $this->request->isAskingForExcerpt()) {
            return null;
        }

        $excerpt = $this->request->excerpt();

        if (! $excerpt->isOpenIn($brief, $revision)) {
            return new TaskBriefExcerpt('', true);
        }

        return new TaskBriefExcerpt($excerpt->excerptOf($brief, $revision, self::EXCERPT_CHARACTERS), false);
    }
}
