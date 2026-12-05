<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Pages\Attributes\Resolver;
use Domain\Tasks\Data\TaskWaitActionsData;
use Domain\Tasks\Http\Layouts\Tasks\TaskShowPageLayout;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskWaitActionsResolver;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task's Waits tab: what it waits for and holds up, with what the caller may change about them.
 */
#[TypeScript]
final class TaskWaitsPage extends TaskShowPageLayout
{
    public const string ROUTE = 'tasks.task';

    #[Resolver(TaskWaitActionsResolver::class)]
    public ClosureLazy|TaskWaitActionsData $waitActions;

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
        return 'pages/tasks/TaskWaitsTab';
    }
}
