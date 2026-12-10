<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Attributes\DataResolver;
use Domain\Comments\Data\CommentList;
use Domain\Tasks\Http\Layouts\Tasks\TaskShowPageLayout;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskCommentsDataResolver;
use Inertia\ScrollProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task's Comments tab: a page of its comments and the way to add one.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskCommentsPage extends TaskShowPageLayout
{
    public const string ROUTE = 'tasks.comments';

    /**
     * @var ScrollProp<CommentList>|CommentList
     */
    #[DataResolver(TaskCommentsDataResolver::class)]
    public ScrollProp|CommentList $comments;

    public static function key(): string
    {
        return 'comments';
    }

    public static function label(): string
    {
        return 'Comments';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 30;
    }

    protected static function tabComponentPath(): string
    {
        return 'pages/tasks/TaskCommentsTab';
    }
}
