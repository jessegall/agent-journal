<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Tasks\Exceptions\TaskLocationUnavailable;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Http\View\TaskBriefExcerpt;
use Domain\Tasks\Http\View\TaskReaderRead;
use Domain\Tasks\Http\View\TaskReaderView;
use Spatie\LaravelData\Optional;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The task the Tasks page's address opens beside the list, at the tab it asks for with the excerpt of its brief it
 * asks for; none on the list alone, and a task that is gone is not found.
 *
 * @extends Resolver<TaskReaderView|Optional>
 */
final class TaskReaderResolver extends Resolver
{
    private const int EXCERPT_CHARACTERS = 2000;

    public function __construct(private readonly TaskReaderRead $reader, private readonly TaskRequest $request) {}

    public function resolve(): TaskReaderView|Optional
    {
        if (! $this->request->isForTask()) {
            return Optional::create();
        }

        try {
            $task = $this->reader->read($this->request->taskId(), $this->request);

            $excerpt = $this->excerptOf($task->brief, $task->revision);

            return new TaskReaderView($task, $this->request->chosenTab(), $excerpt);
        } catch (TaskMissing|TaskLocationUnavailable $missing) {
            throw new NotFoundHttpException(previous: $missing);
        }
    }

    /**
     * @throws TaskLocationUnavailable
     */
    private function excerptOf(string $brief, int $revision): TaskBriefExcerpt|Optional
    {
        if (! $this->request->isAskingForExcerpt()) {
            return Optional::create();
        }

        $excerpt = $this->request->excerpt();

        if (! $excerpt->isOpenIn($brief, $revision)) {
            return TaskBriefExcerpt::gone();
        }

        $text = $excerpt->excerptOf($brief, $revision, self::EXCERPT_CHARACTERS);

        return TaskBriefExcerpt::of($text);
    }
}
