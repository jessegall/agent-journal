<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Attributes\Resolver;
use Domain\Plans\Data\PhaseTaskPageData;
use Domain\Plans\Data\PlanOutlineData;
use Domain\Plans\Data\PlanTasksTabData;
use Domain\Plans\Http\Layouts\Plans\PlanShowPageLayout;
use Domain\Plans\Http\Pages\Plans\Resolvers\PlanHeadingsResolver;
use Domain\Plans\Http\Pages\Plans\Resolvers\PlanTasksTabResolver;
use Domain\Plans\Http\Support\PhaseTaskProps;
use Domain\Plans\Models\Phase;
use Inertia\ScrollProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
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

    /** @var ScrollProp<PlanOutlineData>|PlanOutlineData */
    #[Resolver(PlanHeadingsResolver::class, scrollIdentity: 'number')]
    public ScrollProp|PlanOutlineData $phaseHeadings;

    #[Hidden, FromContainer(PhaseTaskProps::class)]
    public PhaseTaskProps $phaseTaskReader;

    /** @var ClosureLazy|array<string, PhaseTaskPageData|ScrollProp<PhaseTaskPageData>> */
    #[Computed, LiteralTypeScriptType('Record<string, %Page%>', references: ['Page' => PhaseTaskPageData::class])]
    public ClosureLazy|array $phaseTasks {
        get => Lazy::closure($this->phaseTaskProps(...));
    }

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

    /**
     * @return array<string, PhaseTaskPageData|ScrollProp<PhaseTaskPageData>>
     */
    private function phaseTaskProps(): array
    {
        $input = $this->request->outlinePageRequest();

        if ($input->phase === null) {
            return [];
        }

        $phase = Phase::findNumberedInPlanId($this->request->targetId(), $input->phase);

        return $this->phaseTaskReader->forPhase($phase, $input);
    }
}
