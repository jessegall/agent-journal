<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\View;

use App\Http\Pages\Attributes\Resolver;
use Domain\Tasks\Data\TaskFiltersData;
use Domain\Tasks\Resolvers\OpenTaskResolver;
use Domain\Tasks\Resolvers\TaskDraftOfferResolver;
use Domain\Tasks\Resolvers\TaskFiltersResolver;
use Domain\Tasks\Resolvers\TaskListResolver;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Tasks page: the filters it was asked with, the page of tasks they find, and the task open beside them when one is.
 */
#[TypeScript]
final class TasksPage extends Data
{
    public function __construct(
        #[Resolver(TaskFiltersResolver::class)]
        public readonly TaskFiltersData $filters,
        #[Resolver(TaskListResolver::class)]
        public readonly TaskListView $tasks,
        // Whether an agent can plan a new task after asking a few questions.
        #[Resolver(TaskDraftOfferResolver::class)]
        public readonly bool $canDraft,
        #[Resolver(OpenTaskResolver::class)]
        public readonly TaskReaderView|null $reader,
    ) {}
}
