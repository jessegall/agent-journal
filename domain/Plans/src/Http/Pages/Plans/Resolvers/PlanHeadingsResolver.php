<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Http\Contracts\ScrollPages;
use App\Http\Pages\PageDataResolver;
use Domain\Plans\Data\PlanOutlineData;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Http\Support\PlanOutline;
use Domain\Plans\Models\Phase;
use Illuminate\Container\Attributes\Scoped;
use Inertia\ScrollMetadata;

/**
 * @extends PageDataResolver<PlanOutlineData>
 *
 * @implements ScrollPages<PlanOutlineData>
 */
#[Scoped]
final class PlanHeadingsResolver extends PageDataResolver implements ScrollPages
{
    public function __construct(
        private readonly PlanRequest $request,
        private readonly PlanOutline $outline,
    ) {}

    protected function resolveValue(): PlanOutlineData
    {
        $plan = $this->request->targetId();
        $current = Phase::resolveCurrentNumbersOf([$plan])[$plan] ?? null;

        return $this->outline->headingsOf($plan, $current, $this->request->outlinePageRequest()->phasesAfter);
    }

    public function itemsField(): string
    {
        return 'phases';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        return new ScrollMetadata(
            'phases_after',
            nextPage: is_string($page->nextPhasesAfter) ? $page->nextPhasesAfter : null,
            currentPage: $page->phasesAfter,
        );
    }
}
