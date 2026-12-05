<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Pages\Attributes\Resolver;
use Domain\Tasks\Data\TaskLogsData;
use Domain\Tasks\Http\Layouts\Tasks\TaskShowPageLayout;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskLogsResolver;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task's Logs tab, and the same tab opened at one log line a search found.
 */
#[TypeScript]
final class TaskLogsPage extends TaskShowPageLayout
{
    public const string ROUTE = 'tasks.logs';

    #[Resolver(TaskLogsResolver::class)]
    public ClosureLazy|TaskLogsData $logs;

    public static function key(): string
    {
        return 'logs';
    }

    public static function label(): string
    {
        return 'Logs';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 10;
    }

    protected static function tabComponentPath(): string
    {
        return 'pages/tasks/TaskLogsTab';
    }
}
