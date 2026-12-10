<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Layouts\Plans;

use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;
use App\Http\Layouts\ListPage\ListPageLayout;
use App\Http\ListPage\ProjectItemLabel;
use App\Http\ListPage\Search\TitleSearch;
use App\Http\Navigation\Contracts\DraftBuilderRegistry;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\CreationFieldData;
use App\Http\Pages\ListPage\Data\CreationOptionData;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use Domain\Plans\Dtos\PlanCard;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Enums\PlanType;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanSource as PlanCardSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every Plans page: every plan, searched and paged, and what a new plan may be; a page about one plan, one of its phases
 * or one of its tasks extends it and fills the space beside the list.
 *
 * @extends ListPageLayout<Plan>
 *
 * @deprecated
 */
#[TypeScript]
abstract class PlansPageLayout extends ListPageLayout
{
    public const string COMPONENT = 'plans/Index';

    private const string NEW_PLAN = 'plan';

    #[Hidden, FromContainer(TitleSearch::class)]
    public TitleSearch $search;

    /**
     * The plans page, with what it reads the plans from.
     */
    public function __construct(
        #[Hidden, FromContainer(ProjectItemLabel::class)]
        public readonly ProjectItemLabel $projectLabels,
        #[Hidden, FromContainer(DraftBuilderRegistry::class)]
        public readonly DraftBuilderRegistry $builders,
        #[Hidden, FromContainer(PlanCardSource::class)]
        public readonly PlanCardSource $cards,
    ) {}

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

    protected function itemsOf(Collection $items): array
    {
        $plans = new EloquentCollection($items->all());

        return array_map($this->itemOf(...), $this->cards->cardsOfPlans($plans));
    }

    protected function listSubjects(): array
    {
        return [ListSubject::of(PageData::Plans)];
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

    protected function searchLabel(): string
    {
        return 'Search plans';
    }

    protected function searchProvider(): TitleSearch
    {
        return $this->search;
    }

    /**
     * Whether an agent can plan new work after asking a few questions.
     */
    private function canDraft(): bool
    {
        return $this->builders->offersGuided('plan');
    }

    private function itemOf(PlanCard $card): ListPageItemData
    {
        $address = route('plans.plan', ['plan' => $card->number], false);
        $href = $this->keepingListQuery($address);

        $progress = $this->progressOf($card);
        $line = $this->projectLabels->lineFor($card->owner, $progress);

        $key = (string) $card->number;
        $label = "Plan {$card->number} · {$card->title}";

        return ListPageItemData::link($key, $label, $line, $href, Icon::Plan);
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
