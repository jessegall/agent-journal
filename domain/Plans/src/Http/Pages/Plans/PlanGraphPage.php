<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Attributes\DataResolver;
use Domain\Plans\Http\Layouts\Plans\PlanShowPageLayout;
use Domain\Plans\Http\Pages\Plans\Resolvers\PlanGraphDataResolver;
use Domain\Tasks\Data\TaskGraph;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A plan at its Graph tab: its tasks as a graph; a task chosen in it has an address of its own on the same page.
 *
 * @deprecated
 */
#[TypeScript]
final class PlanGraphPage extends PlanShowPageLayout
{
    public const string ROUTE = 'plans.plan-graph';

    #[DataResolver(PlanGraphDataResolver::class)]
    public ClosureLazy|TaskGraph $graph;

    public static function key(): string
    {
        return 'graph';
    }

    public static function label(): string
    {
        return 'Graph';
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
        return 'pages/plans/partials/PlanGraphTab';
    }
}
