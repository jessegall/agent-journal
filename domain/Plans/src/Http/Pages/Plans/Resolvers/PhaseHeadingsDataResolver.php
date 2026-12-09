<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans\Resolvers;

use App\Http\Contracts\ScrollPageResolver;
use App\Http\Pages\PageDataResolver;
use Domain\Plans\Data\PlanOutlineData;
use Domain\Plans\Http\Requests\PlanRequest;
use Domain\Plans\Resolvers\PhaseResolver;
use Domain\Plans\Resolvers\PlanResolver;
use Illuminate\Container\Attributes\Scoped;
use Inertia\ScrollMetadata;

/**
 * @extends PageDataResolver<PlanOutlineData>
 *
 * @implements ScrollPageResolver<PlanOutlineData>
 */
#[Scoped]
final class PhaseHeadingsDataResolver extends PageDataResolver implements ScrollPageResolver
{
    public function __construct(private readonly PlanRequest $request) {}

    protected function resolveValue(): PlanOutlineData
    {
        $plan = $this->request->targetId();
        $current = PlanResolver::one($plan)->resolve()->currentPhaseNumber();
        $after = $this->request->outlinePageRequest()->phasesAfter;
        $headings = PhaseResolver::headingsIn($plan, $after, PlanOutlineData::PHASES_PER_PAGE + 1)->resolve();

        return PlanOutlineData::ofHeadings($headings, $current, $after);
    }

    public static function itemsField(): string
    {
        return 'phases';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        $nextPage = is_string($page->nextPhasesAfter) ? $page->nextPhasesAfter : null;

        return new ScrollMetadata('phases_after', nextPage: $nextPage, currentPage: $page->phasesAfter);
    }
}
