<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\ListPage\Data\PageComponentData;
use Domain\Plans\Http\Layouts\Plans\PlansPageLayout;
use Domain\Plans\Http\Pages\Plans\Data\PlanTaskPageTargetData;
use Domain\Plans\Http\Pages\Plans\Resolvers\PlanTaskPageTargetDataResolver;
use Domain\Plans\Http\Requests\PlanTaskRequest;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One of a plan's tasks beside the Plans list, as the plan shows it, with the ways back to the plan and on to the task.
 *
 * @deprecated
 */
#[TypeScript]
final class PlanTaskPage extends PlansPageLayout
{
    #[DataResolver(PlanTaskPageTargetDataResolver::class)]
    public ClosureLazy|PlanTaskPageTargetData $target;

    #[Hidden, FromContainer(PlanTaskRequest::class)]
    public PlanTaskRequest $request;

    protected function slotComponent(): PageComponentData
    {
        return $this->relativeComponent('pages/plans/partials/PlanTaskDetail');
    }

    protected function selectedKey(): string
    {
        return (string) $this->request->planNumber();
    }
}
