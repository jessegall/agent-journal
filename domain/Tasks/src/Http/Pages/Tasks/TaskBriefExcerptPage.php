<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Pages\Attributes\Resolver;
use Domain\Tasks\Dtos\TaskBriefLocation;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskBriefLocationResolver;
use Domain\Tasks\Http\View\TaskBriefExcerpt;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task's Brief tab opened at the part of the brief a search found, or saying that part is gone.
 */
#[TypeScript]
final class TaskBriefExcerptPage extends TaskBriefPage
{
    public const string ROUTE = 'tasks.task-excerpt';

    #[Hidden, Resolver(TaskBriefLocationResolver::class)]
    public TaskBriefLocation $location;

    /**
     * The part of the brief at the location, read from the task the page is about.
     */
    #[Computed]
    public TaskBriefExcerpt $excerpt {
        get => $this->excerpt ??= TaskBriefExcerpt::at($this->location, $this->target->brief, $this->target->revision);
    }
}
