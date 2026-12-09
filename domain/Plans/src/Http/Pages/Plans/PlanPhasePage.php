<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Plans\Data\PhaseTaskPageData;
use Domain\Plans\Data\PlanPhasePageTargetData;
use Domain\Plans\Http\Layouts\Plans\PlansPageLayout;
use Domain\Plans\Http\Pages\Plans\Resolvers\PlanPhasePageTargetDataResolver;
use Domain\Plans\Http\Requests\PhaseRequest;
use Domain\Plans\Http\Support\PhaseTaskPageReader;
use Inertia\ScrollProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\LiteralTypeScriptType;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One phase of a plan beside the Plans list: its tallies, its tasks and its latest check.
 */
#[TypeScript]
final class PlanPhasePage extends PlansPageLayout
{
    #[DataResolver(PlanPhasePageTargetDataResolver::class)]
    public ClosureLazy|PlanPhasePageTargetData $target;

    #[Hidden, FromContainer(PhaseRequest::class)]
    public PhaseRequest $request;

    #[Hidden, FromContainer(PhaseTaskPageReader::class)]
    public PhaseTaskPageReader $phaseTaskReader;

    /** @var ClosureLazy|array<string, PhaseTaskPageData|ScrollProp<PhaseTaskPageData>> */
    #[Computed, LiteralTypeScriptType('Record<string, %Page%>', references: ['Page' => PhaseTaskPageData::class])]
    public ClosureLazy|array $phaseTasks {
        get => Lazy::closure($this->phaseTaskProps(...));
    }

    protected function slotComponent(): PageComponentData
    {
        return $this->relativeComponent('pages/plans/partials/PhaseDetail');
    }

    protected function selectedKey(): string
    {
        return (string) $this->request->planNumber();
    }

    /**
     * @return array<string, PhaseTaskPageData|ScrollProp<PhaseTaskPageData>>
     */
    private function phaseTaskProps(): array
    {
        return $this->phaseTaskReader->forPhase($this->request->phase(), $this->request->outlinePageRequest());
    }
}
