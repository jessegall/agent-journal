<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use Domain\Tasks\Http\Layouts\Tasks\TaskShowPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task's Brief tab: what the task asks, drawn from its Markdown.
 */
#[TypeScript]
class TaskBriefPage extends TaskShowPageLayout
{
    public const string ROUTE = 'tasks.brief';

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
