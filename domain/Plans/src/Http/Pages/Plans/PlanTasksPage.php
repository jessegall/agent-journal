<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Pages\Attributes\Resolver;
use Domain\Plans\Data\PlanTasksTabData;
use Domain\Plans\Http\Layouts\Plans\PlanShowPageLayout;
use Domain\Plans\Http\Pages\Plans\Resolvers\PlanTasksTabResolver;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A plan at its Tasks tab, the plan's own address: its brief, outline and review.
 */
#[TypeScript]
final class PlanTasksPage extends PlanShowPageLayout
{
    public const string ROUTE = 'plans.plan';

    #[Resolver(PlanTasksTabResolver::class)]
    public ClosureLazy|PlanTasksTabData $outline;

    public static function key(): string
    {
        return 'tasks';
    }

    public static function label(): string
    {
        return 'Tasks';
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
        return 'pages/plans/partials/PlanTasksTab';
    }
}
