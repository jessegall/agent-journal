<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Pages\Plans;

use App\Http\Navigation\Contracts\DraftProducers;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\CreationFieldData;
use App\Http\Pages\ListPage\Data\CreationOptionData;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\ListPage\Data\ListPageRowData;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\ListPage\ListPage;
use App\Http\Pages\ListPage\Search\TitleSearch;
use App\Projects\Contracts\ProjectRowLabel;
use Domain\Plans\Data\PhaseReaderData;
use Domain\Plans\Dtos\PlanCard;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Http\Pages\Plans\Resolvers\PlanPhaseResolver;
use Domain\Plans\Http\Pages\Plans\Resolvers\PlanReaderResolver;
use Domain\Plans\Http\Pages\Plans\Resolvers\PlanTaskResolver;
use Domain\Plans\Http\View\PlanReaderView;
use Domain\Plans\Http\View\PlanTaskView;
use Domain\Plans\Models\Plan;
use Domain\Plans\Repositories\PlanRepository as PlanCardResolver;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Plans page: every plan, searched and paged, what a new plan may be, and the plan, phase or plan's task open beside
 * the list when one is.
 *
 * @extends ListPage<Plan>
 */
#[TypeScript]
final class PlansPage extends ListPage
{
    public const string COMPONENT = 'plans/Index';

    private const string NEW_PLAN = 'plan';

    public function __construct(
        #[Hidden, FromContainer(ProjectRowLabel::class)]
        public readonly ProjectRowLabel $projectLabels,
        #[Hidden, FromContainer(DraftProducers::class)]
        public readonly DraftProducers $producers,
        #[Hidden, FromContainer(Request::class)]
        public readonly Request $request,
        #[Hidden, FromContainer(PlanCardResolver::class)]
        public readonly PlanCardResolver $cards,
        #[Resolver(PlanReaderResolver::class)]
        public readonly Lazy|PlanReaderView|Optional $reader,
        #[Resolver(PlanPhaseResolver::class)]
        public readonly Lazy|PhaseReaderData|Optional $phase,
        #[Resolver(PlanTaskResolver::class)]
        public readonly Lazy|PlanTaskView|Optional $planTask,
    ) {}

    // ----------[ Resolvers ]----------

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function title(): string
    {
        return 'Plans';
    }

    protected function query(): Builder
    {
        return $this->cards->query();
    }

    protected function rowsOf(Collection $items): array
    {
        $plans = new EloquentCollection($items->all());

        return array_map($this->rowOf(...), $this->cards->cardsOfPlans($plans));
    }

    protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(
            Icon::Plan,
            'No plans yet',
            'A plan breaks bigger work into phases and tasks that agents can pick up.',
        );
    }

    protected function startNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Plan, 'Plans', 'A plan breaks bigger work into phases and tasks. Choose one to read it.');
    }

    protected function actions(): PageActionSetData
    {
        $newPlan = PageActionData::dialog('New plan', self::NEW_PLAN);

        $ways = [
            PageActionData::dialog('Write it yourself', self::NEW_PLAN),
            PageActionData::draft('Plan it with an agent', self::NEW_PLAN),
        ];

        $offered = $this->canDraft() ? $ways : [];

        return PageActionSetData::led($newPlan->withOptions($offered, 'More ways to make a plan'));
    }

    protected function creationForms(): array
    {
        $types = array_map(fn (PlanType $type) => CreationOptionData::named($type->value), PlanType::cases());

        $fields = [
            CreationFieldData::line('title', 'Title'),
            CreationFieldData::line('brief', 'Goal'),
            CreationFieldData::choice('type', 'Type', $types),
        ];

        $url = route('plans.create-plan', absolute: false);
        $noun = $this->canDraft() ? 'plan' : null;

        $form = FormData::forRecord(self::NEW_PLAN, 'New plan', $url, $fields, 'Create plan', 'Plan created');

        return [$form->draftedAs($noun, 'Plan it with an agent')];
    }

    protected function selectedKey(): string|null
    {
        $plan = $this->request->route('plan');

        if (is_string($plan)) {
            return $plan;
        }

        return null;
    }

    protected function searchLabel(): string
    {
        return 'Search plans';
    }

    protected function searchProvider(): string
    {
        return TitleSearch::class;
    }

    /**
     * Whether an agent can plan new work after asking a few questions.
     */
    private function canDraft(): bool
    {
        return $this->producers->offersGuided('plan');
    }

    private function rowOf(PlanCard $card): ListPageRowData
    {
        $address = route('plans.plan', ['plan' => $card->number], false);
        $href = $this->keepingListQuery($address);

        $progress = $this->progressOf($card);
        $line = $this->projectLabels->lineFor($card->owner, $progress);

        return new ListPageRowData(
            key: (string) $card->number,
            label: "Plan {$card->number} · {$card->title}",
            line: $line,
            href: $href,
            icon: Icon::Plan,
        );
    }

    /**
     * Where a plan stands, in words: cancelled, no tasks yet, or how many of its tasks are done.
     */
    private function progressOf(PlanCard $card): string
    {
        return match (true) {
            $card->status === PlanStatus::Cancelled => 'Cancelled',
            $card->progress->total === 0 => 'No tasks',
            default => "{$card->progress->finished} of {$card->progress->total} tasks done",
        };
    }
}
