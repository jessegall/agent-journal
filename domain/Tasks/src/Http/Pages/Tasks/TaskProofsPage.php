<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks;

use App\Http\Attributes\DataResolver;
use Domain\Tasks\Data\TaskProofsData;
use Domain\Tasks\Http\Layouts\Tasks\TaskShowPageLayout;
use Domain\Tasks\Http\Pages\Tasks\Resolvers\TaskProofsDataResolver;
use Inertia\ScrollProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task's Proofs tab: a page of the proofs written for it.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskProofsPage extends TaskShowPageLayout
{
    public const string ROUTE = 'tasks.proofs';

    /**
     * @var ScrollProp<TaskProofsData>|TaskProofsData
     */
    #[DataResolver(TaskProofsDataResolver::class, scrollIdentity: 'id')]
    public ScrollProp|TaskProofsData $proofs;

    public static function key(): string
    {
        return 'proofs';
    }

    public static function label(): string
    {
        return 'Proofs';
    }

    public static function route(): string
    {
        return self::ROUTE;
    }

    public static function position(): int
    {
        return 20;
    }

    protected static function tabComponentPath(): string
    {
        return 'pages/tasks/TaskProofsTab';
    }
}
