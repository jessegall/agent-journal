<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\View;

use App\Http\Components\Layout\Contracts\ProjectRowLabel;
use App\Navigation\Contracts\DraftProducers;
use Domain\Tasks\Contracts\TaskResolver;
use Domain\Tasks\Data\TaskFiltersData;
use Domain\Tasks\Exceptions\TaskLocationUnavailable;
use Domain\Tasks\Exceptions\TaskMissing;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Http\Requests\TasksRequest;
use Domain\Tasks\Values\TaskCard;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The Tasks page: the filters it was asked with, the page of tasks they find, and the task open beside them when one is.
 */
#[TypeScript]
final class TasksPage extends Data
{
    private const int EXCERPT_CHARACTERS = 2000;

    public readonly TaskFiltersData $filters;

    public readonly Lazy|TaskListView $tasks;

    /** Whether an agent can plan a new task after asking a few questions. */
    public readonly bool $canDraft;

    public readonly Lazy|TaskReaderView|null $reader;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(TaskResolver::class)]
        public readonly TaskResolver $resolver,
        #[Hidden, FromContainer(ProjectRowLabel::class)]
        public readonly ProjectRowLabel $projectLabels,
        #[Hidden, FromContainer(DraftProducers::class)]
        public readonly DraftProducers $producers,
        #[Hidden, FromContainer(TasksRequest::class)]
        public readonly TasksRequest $request,
        #[Hidden, FromContainer(TaskReaderRead::class)]
        public readonly TaskReaderRead $readerRead,
        #[Hidden, FromContainer(TaskRequest::class)]
        public readonly TaskRequest $taskRequest,
        #[Hidden]
        public readonly string|null $taskId = null,
    ) {
        $this->filters = $this->request->filters();
        $this->canDraft = $this->producers->offersGuided('task');
        $this->tasks = Lazy::closure(fn () => $this->resolveTasks());
        $this->reader = Lazy::closure(fn () => $this->resolveReader());
    }

    // ----------[ Resolvers ]----------

    private function resolveTasks(): TaskListView
    {
        $page = $this->resolver->list($this->filters->toDomain());

        return new TaskListView(
            array_map(fn (TaskCard $card) => new TaskRow(
                $card->id,
                $card->number,
                $card->title,
                $card->status,
                $card->execution?->focusedBy->getOrElse(null),
                $this->projectLabels->labelFor($card->owner),
            ), $page->cards),
            $page->total,
            $page->page->number,
            max(1, (int) ceil($page->total / $page->page->size)),
        );
    }

    private function resolveReader(): TaskReaderView|null
    {
        if ($this->taskId === null) {
            return null;
        }

        try {
            $task = $this->readerRead->read($this->taskId, $this->taskRequest);

            return new TaskReaderView(
                $task,
                $this->taskRequest->chosenTab(),
                $this->excerptOf($task->brief, $task->revision),
            );
        } catch (TaskMissing|TaskLocationUnavailable $missing) {
            throw new NotFoundHttpException(previous: $missing);
        }
    }

    /**
     * @throws TaskLocationUnavailable
     */
    private function excerptOf(string $brief, int $revision): TaskBriefExcerpt|null
    {
        if (! $this->taskRequest->isAskingForExcerpt()) {
            return null;
        }

        $excerpt = $this->taskRequest->excerpt();

        if (! $excerpt->isOpenIn($brief, $revision)) {
            return new TaskBriefExcerpt('', true);
        }

        return new TaskBriefExcerpt($excerpt->excerptOf($brief, $revision, self::EXCERPT_CHARACTERS), false);
    }
}
