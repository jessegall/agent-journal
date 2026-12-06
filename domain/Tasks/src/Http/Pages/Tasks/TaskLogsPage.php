<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Attributes\Resolver;
use App\Http\LiveEvents;
use Domain\Tasks\Data\SelectedTaskLogData;
use Domain\Tasks\Data\TaskLogsData;
use Domain\Tasks\Data\TaskStreamPageData;
use Domain\Tasks\Http\Layouts\Tasks\TaskShowPageLayout;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\OlderTaskLogsResolver;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\SelectedTaskLogResolver;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskLogsResolver;
use Inertia\LiveProp;
use Inertia\ScrollProp;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task's Logs tab, and the same tab opened at one log line a search found.
 */
#[TypeScript]
final class TaskLogsPage extends TaskShowPageLayout
{
    public const string ROUTE = 'tasks.logs';

    #[Resolver(TaskLogsResolver::class, live: LiveEvents::PAGE_CHANGES)]
    public LiveProp|TaskLogsData $logs;

    /** @var ScrollProp<TaskStreamPageData>|TaskStreamPageData */
    #[Resolver(OlderTaskLogsResolver::class, scrollIdentity: 'id')]
    public ScrollProp|TaskStreamPageData $olderLogs;

    #[Resolver(SelectedTaskLogResolver::class)]
    public ClosureLazy|SelectedTaskLogData|null $selectedLog;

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
