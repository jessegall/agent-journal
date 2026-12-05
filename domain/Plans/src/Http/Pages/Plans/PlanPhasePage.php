<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Plans\Data\PlanPhasePageTargetData;
use Domain\Plans\Http\Layouts\Plans\PlansPageLayout;
use Domain\Plans\Http\Pages\Plans\Resolvers\PlanPhasePageTargetResolver;
use Domain\Plans\Http\Requests\PhaseRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One phase of a plan beside the Plans list: its tallies, its tasks and its latest check.
 */
#[TypeScript]
final class PlanPhasePage extends PlansPageLayout
{
    #[Resolver(PlanPhasePageTargetResolver::class)]
    public ClosureLazy|PlanPhasePageTargetData $target;

    #[Hidden, FromContainer(PhaseRequest::class)]
    public PhaseRequest $request;

    protected function slotComponent(): PageComponentData
    {
        return $this->relativeComponent('pages/plans/partials/PhaseDetail');
    }

    protected function selectedKey(): string
    {
        return (string) $this->request->planNumber();
    }
}
