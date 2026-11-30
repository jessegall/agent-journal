<?php

declare(strict_types=1);

namespace Domain\Plans\Http\View;

use App\Http\Components\Layout\Contracts\ProjectRowLabel;
use App\Navigation\Contracts\DraftProducers;
use Domain\Plans\Contracts\PlanResolver;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Data\PlanFiltersData;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Http\Requests\PlansRequest;
use Domain\Plans\Values\PlanCard;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Plans page: the filters it was asked with, the page of plans they find, and what a new plan may be.
 */
#[TypeScript]
final class PlansPage extends Data
{
    public readonly PlanFiltersData $filters;

    public readonly Lazy|PlanListView $plans;

    /** Whether an agent can plan new work after asking a few questions. */
    public readonly bool $canDraft;

    /** @var list<PlanType> */
    public readonly array $types;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(PlanResolver::class)]
        public readonly PlanResolver $resolver,
        #[Hidden, FromContainer(ProjectRowLabel::class)]
        public readonly ProjectRowLabel $projectLabels,
        #[Hidden, FromContainer(DraftProducers::class)]
        public readonly DraftProducers $producers,
        #[Hidden, FromContainer(PlansRequest::class)]
        public readonly PlansRequest $request,
    ) {
        $this->filters = $this->request->filters();
        $this->canDraft = $this->producers->offersGuided('plan');
        $this->types = PlanType::cases();
        $this->plans = Lazy::closure(fn () => $this->resolvePlans());
    }

    // ----------[ Resolvers ]----------

    private function resolvePlans(): PlanListView
    {
        $page = $this->resolver->list($this->filters->toDomain());

        return new PlanListView(
            array_map(fn (PlanCard $card) => new PlanRow(
                PlanCardData::fromPlanCard($card),
                $this->projectLabels->labelFor($card->owner),
            ), $page->cards),
            $page->total,
            $page->page,
            max(1, $page->lastPage),
        );
    }
}
