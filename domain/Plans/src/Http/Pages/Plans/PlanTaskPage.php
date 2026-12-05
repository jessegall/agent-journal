<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Plans\Http\Layouts\Plans\PlansPageLayout;
use Domain\Plans\Http\Pages\Plans\Data\PlanTaskPageTargetData;
use Domain\Plans\Http\Pages\Plans\Resolvers\PlanTaskPageTargetResolver;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of a plan's tasks beside the Plans list, as the plan shows it, with the ways back to the plan and on to the task.
 */
#[TypeScript]
final class PlanTaskPage extends PlansPageLayout
{
    #[Resolver(PlanTaskPageTargetResolver::class)]
    public PlanTaskPageTargetData $target;

    protected function slotComponent(): PageComponentData
    {
        return $this->relativeComponent('pages/plans/partials/PlanTaskDetail');
    }

    protected function selectedKey(): string
    {
        return $this->target->planNumber;
    }
}
