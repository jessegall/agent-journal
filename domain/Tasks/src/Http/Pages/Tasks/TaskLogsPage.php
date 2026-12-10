<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Attributes\DataResolver;
use App\Http\Enums\PageData;
use Domain\Tasks\Data\SelectedTaskLogData;
use Domain\Tasks\Data\TaskLogsData;
use Domain\Tasks\Data\TaskStreamPageData;
use Domain\Tasks\Http\Layouts\Tasks\TaskShowPageLayout;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\FoundLogDataResolver;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\OlderLogsDataResolver;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskLogsDataResolver;
use Inertia\LiveProp;
use Inertia\ScrollProp;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task's Logs tab, and the same tab opened at one log line a search found.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskLogsPage extends TaskShowPageLayout
{
    public const string ROUTE = 'tasks.logs';

    #[DataResolver(TaskLogsDataResolver::class, invalidatedBy: [PageData::TasksList])]
    public LiveProp|TaskLogsData $logs;

    /**
     * @var ScrollProp<TaskStreamPageData>|TaskStreamPageData
     */
    #[DataResolver(OlderLogsDataResolver::class, scrollIdentity: 'id')]
    public ScrollProp|TaskStreamPageData $olderLogs;

    #[DataResolver(FoundLogDataResolver::class)]
    public ClosureLazy|SelectedTaskLogData|null $foundLog;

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
