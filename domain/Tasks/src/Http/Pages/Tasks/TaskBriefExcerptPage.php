<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Attributes\DataResolver;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskBriefExcerptDataResolver;
use Domain\Tasks\Http\View\TaskBriefExcerpt;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task's Brief tab opened at the part of the brief a search found, or saying that part is gone.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskBriefExcerptPage extends TaskBriefPage
{
    public const string ROUTE = 'tasks.task-excerpt';

    /**
     * The part of the brief at the place the address names, read from the task the page is about.
     */
    #[DataResolver(TaskBriefExcerptDataResolver::class)]
    public ClosureLazy|TaskBriefExcerpt $excerpt;
}
