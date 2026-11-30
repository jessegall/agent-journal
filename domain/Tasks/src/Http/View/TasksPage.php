<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\View;

use App\Http\Components\Layout\Contracts\ProjectRowLabel;
use App\Navigation\Contracts\DraftProducers;
use Domain\Tasks\Contracts\TaskResolver;
use Domain\Tasks\Data\TaskFiltersData;
use Domain\Tasks\Http\Requests\TasksRequest;
use Domain\Tasks\Values\TaskCard;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Tasks page: the filters it was asked with and the page of tasks they find.
 */
#[TypeScript]
final class TasksPage extends Data
{
    public readonly TaskFiltersData $filters;

    public readonly Lazy|TaskListView $tasks;

    /** Whether an agent can plan a new task after asking a few questions. */
    public readonly bool $canDraft;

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
    ) {
        $this->filters = $this->request->filters();
        $this->canDraft = $this->producers->offersGuided('task');
        $this->tasks = Lazy::closure(fn () => $this->resolveTasks());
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
}
