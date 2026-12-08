<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Attributes\ResolvedBy;
use App\Http\LiveEventList;
use Domain\Tasks\Data\SelectedTaskLogData;
use Domain\Tasks\Data\TaskLogsData;
use Domain\Tasks\Data\TaskStreamPageData;
use Domain\Tasks\Http\Layouts\Tasks\TaskShowPageLayout;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\FoundLogResolver;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\OlderLogsResolver;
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

    #[ResolvedBy(TaskLogsResolver::class, invalidatedBy: LiveEventList::PAGE_CHANGES)]
    public LiveProp|TaskLogsData $logs;

    /**
     * @var ScrollProp<TaskStreamPageData>|TaskStreamPageData
     */
    #[ResolvedBy(OlderLogsResolver::class, scrollIdentity: 'id')]
    public ScrollProp|TaskStreamPageData $olderLogs;

    #[ResolvedBy(FoundLogResolver::class)]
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
