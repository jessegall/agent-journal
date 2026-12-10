<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Attributes\DataResolver;
use App\Http\PagePropertySet;
use Domain\Plans\Data\PhaseTaskPageData;
use Domain\Plans\Data\PlanOutlineData;
use Domain\Plans\Data\PlanTasksTabData;
use Domain\Plans\Http\Layouts\Plans\PlanShowPageLayout;
use Domain\Plans\Http\Pages\Plans\Resolvers\OutlinePhaseResolver;
use Domain\Plans\Http\Pages\Plans\Resolvers\PhaseHeadingsDataResolver;
use Domain\Plans\Http\Pages\Plans\Resolvers\PlanTasksTabDataResolver;
use Domain\Plans\Http\Support\PhaseTaskPageReader;
use Inertia\ScrollProp;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A plan at its Tasks tab, the plan's own address: its brief, outline and review.
 *
 * @deprecated
 */
#[TypeScript]
final class PlanTasksPage extends PlanShowPageLayout
{
    public const string ROUTE = 'plans.plan';

    #[DataResolver(PlanTasksTabDataResolver::class)]
    public ClosureLazy|PlanTasksTabData $outline;

    /**
     * @var ScrollProp<PlanOutlineData>|PlanOutlineData
     */
    #[DataResolver(PhaseHeadingsDataResolver::class, scrollIdentity: 'number')]
    public ScrollProp|PlanOutlineData $phaseHeadings;

    #[Hidden, FromContainer(PhaseTaskPageReader::class)]
    public PhaseTaskPageReader $phaseTaskReader;

    #[Hidden, FromContainer(OutlinePhaseResolver::class)]
    public OutlinePhaseResolver $outlinePhase;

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
     * The tasks of the phase the visit names, under that phase's own key: sent with the visit that opens the phase and
     * read on a partial reload only when selected; a visit that names no positive phase declares none.
     */
    protected function contributePageProperties(PagePropertySet $fields): void
    {
        $number = $this->request->outlinePageRequest()->phase;

        if (! self::isPhaseNumber($number)) {
            return;
        }

        $phaseTasks = [PhaseTaskPageReader::keyOf($number) => $this->phaseTasks(...)];
        $fields->add(PhaseTaskPageReader::class, $phaseTasks);
    }

    /**
     * @return PhaseTaskPageData|ScrollProp<PhaseTaskPageData>
     */
    private function phaseTasks(): PhaseTaskPageData|ScrollProp
    {
        $input = $this->request->outlinePageRequest();
        $phase = $this->outlinePhase->resolve()->get();

        return $this->phaseTaskReader->forPhase($phase, $input);
    }

    /**
     * @phpstan-assert-if-true !null $number
     */
    private static function isPhaseNumber(int|null $number = null): bool
    {
        return $number !== null && $number > 0;
    }
}
