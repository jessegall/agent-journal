<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Attributes\DataResolver;
use Domain\Tasks\Data\TaskDependencyActionsData;
use Domain\Tasks\Http\Layouts\Tasks\TaskShowPageLayout;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskDependencyActionsDataResolver;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task's Waits tab: what it waits for and holds up, with what the caller may change about them.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskDependenciesPage extends TaskShowPageLayout
{
    public const string ROUTE = 'tasks.task';

    #[DataResolver(TaskDependencyActionsDataResolver::class)]
    public ClosureLazy|TaskDependencyActionsData $waitActions;

    public static function key(): string
    {
        return 'waits';
    }

    public static function label(): string
    {
        return 'Waits';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 0;
    }

    protected static function tabComponentPath(): string
    {
        return 'pages/tasks/TaskDependenciesTab';
    }
}
