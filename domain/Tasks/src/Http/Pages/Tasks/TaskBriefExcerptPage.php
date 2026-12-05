<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Pages\Attributes\Resolver;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskBriefExcerptResolver;
use Domain\Tasks\Http\View\TaskBriefExcerpt;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task's Brief tab opened at the part of the brief a search found, or saying that part is gone.
 */
#[TypeScript]
final class TaskBriefExcerptPage extends TaskBriefPage
{
    public const string ROUTE = 'tasks.task-excerpt';

    /**
     * The part of the brief at the place the address names, read from the task the page is about.
     */
    #[Resolver(TaskBriefExcerptResolver::class)]
    public ClosureLazy|TaskBriefExcerpt $excerpt;
}
