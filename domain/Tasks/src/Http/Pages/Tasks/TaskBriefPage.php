<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Attributes\DataResolver;
use Domain\Tasks\Http\Layouts\Tasks\TaskShowPageLayout;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskBriefDataResolver;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task's Brief tab: what the task asks, drawn from its Markdown.
 *
 * @deprecated
 */
#[TypeScript]
class TaskBriefPage extends TaskShowPageLayout
{
    public const string ROUTE = 'tasks.brief';

    /**
     * The brief as safe HTML: its Markdown drawn, nothing in it run.
     */
    #[DataResolver(TaskBriefDataResolver::class)]
    public ClosureLazy|string $brief;

    public static function key(): string
    {
        return 'brief';
    }

    public static function label(): string
    {
        return 'Brief';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 40;
    }

    protected static function tabComponentPath(): string
    {
        return 'pages/tasks/TaskBriefTab';
    }
}
