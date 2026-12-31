<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Layouts;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Attributes\Dialog;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListSectionData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Filters\ListFilterGroup;
use App\Http\Layouts\ListPageLayout;
use Domain\Automation\Data\AutomationLandingData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Events\AutomationDraftEvent;
use Domain\Automation\Events\AutomationDraftsEvent;
use Domain\Automation\Http\Dialogs\UseExampleDialog;
use Domain\Automation\Http\Resolvers\AutomationStartReader;
use Domain\Automation\Http\Support\AutomationHomePages;
use Domain\Automation\Http\Support\AutomationListItemReader;
use Domain\Automation\Http\Support\DraftListItemReader;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\CheckRunnerRegistry;
use Illuminate\Database\Eloquent\Builder;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The journal's automations, grouped by the places they stand in.
 *
 * @extends ListPageLayout<Automation>
 */
#[Dialog(UseExampleDialog::class)]
abstract class AutomationsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $viewer;

    #[Hidden, FromContainer(AutomationHomePages::class)]
    public AutomationHomePages $places;

    #[Hidden, FromContainer(AutomationStartReader::class)]
    public AutomationStartReader $starts;

    #[Hidden, FromContainer(AutomationListItemReader::class)]
    public AutomationListItemReader $rows;

    #[Hidden, FromContainer(ActorNameReader::class)]
    public ActorNameReader $names;

    #[Hidden, FromContainer(CheckRunnerRegistry::class)]
    public CheckRunnerRegistry $checkRunners;

    #[Hidden, FromContainer(DraftListItemReader::class)]
    public DraftListItemReader $drafts;

    /**
     * @var array<string, string>
     */
    private array $visiblePlaces;

    /**
     * @var list<ListSectionData>
     */
    private array $groups = [];

    /**
     * @var list<ListPageItemData>
     */
    private array $readDrafts;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return __('automation.page.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
    {
        $query = $this->visibleQuery()
            ->select('automations.*')
            ->selectRaw('count(*) over (partition by place) as place_total')
            ->orderBy('place')
            ->newestNumberFirst();

        if ($this->searchWords() !== '') {
            $this->limitSearchToReadableDefinitions($query);
        }

        return new ListQuery($query);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function isSearchable(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function searchScope(): string
    {
        return 'containingDefinition';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('automations.index');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function itemComponent(): Option
    {
        return self::relativeComponent('components/list/AutomationItem');
    }

    /**
     * The one page file of the automations, which draws the start of a new one while there is none.
     */
    #[Override]
    final public function component(): string
    {
        return 'automation/Index';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $new = PageActionData::visit(__('automation.draft.new'), route('automations.new'));

        return PageActionSetData::withPrimary($new);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function hasCards(): bool
    {
        return false;
    }

    /**
     * The start of a new automation: a box for a wish, and the examples.
     */
    #[Override]
    final protected function landing(): Option
    {
        return new Some(AutomationLandingData::from(['start' => $this->starts->read()]));
    }

    /**
     * None: the examples are always the same, and no automation changes where a new one can start.
     */
    #[Override]
    final protected function landingReloadSignals(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Effort,
            'title' => __('automation.page.empty'),
        ]);
    }

    /**
     * The filter choices come only from automations the viewer can see.
     *
     * @return list<ListFilterGroup>
     */
    #[Override]
    final protected function filterGroups(): array
    {
        $makers = $this->visibleQuery()->distinct()->pluck('actor_id')->map(strval(...))->values()->all();
        $unknown = array_fill_keys($makers, __('automation.page.unknown_maker'));
        $names = $this->names->namesOf($makers) + $unknown;
        $statuses = [];

        foreach (AutomationStatus::listed() as $status) {
            $statuses[$status->value] = $status->label();
        }

        return [
            self::filterGroup('chat', __('automation.page.chat'), $this->visiblePlaces(), 'place'),
            self::filterGroup('state', __('automation.page.state'), $statuses, 'status'),
            self::filterGroup('maker', __('automation.page.maker'), $names, 'actor_id'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function resultReloadSignals(): array
    {
        return [...parent::resultReloadSignals(), AutomationDraftEvent::class, AutomationDraftsEvent::class];
    }

    /**
     * The drafts, which no page of the automations holds; none while a search, a state or a maker narrows the list.
     *
     * @return list<ListPageItemData>
     */
    #[Override]
    final protected function itemsOnTop(): array
    {
        $items = $this->shownDrafts();

        if ($items !== []) {
            $label = __('automation.draft.group');

            $section = ListSectionData::from([
                'key' => DraftListItemReader::SECTION,
                'label' => $label,
                'total' => count($items),
            ]);

            array_unshift($this->groups, $section);
        }

        return $items;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function countedOnTop(): int
    {
        return count($this->shownDrafts());
    }

    /**
     * Groups that have visible items on this page, with totals across the filtered list.
     *
     * @param  int  $total
     * @return list<ListSectionData>
     */
    #[Override]
    final protected function sections(int $total): array
    {
        return $this->groups;
    }

    /**
     * The sections and rows of the page, with labels read in batches.
     *
     * @param  list<Automation>  $records
     * @return list<ListPageItemData>
     */
    #[Override]
    final protected function itemsOf(array $records): array
    {
        $places = $this->visiblePlaces();
        $groups = [];

        foreach ($records as $record) {
            $total = (int) $record->getAttribute('place_total');

            $groups[$record->place] ??= ListSectionData::from([
                'key' => $record->place,
                'label' => $places[$record->place],
                'total' => $total,
            ]);
        }

        $this->groups = array_values($groups);

        return $this->rows->items($this->viewer->actor(), $records);
    }

    /**
     * The automations whose homes are readable by the viewer.
     *
     * @return ModelQuery<Automation>
     */
    private function visibleQuery(): ModelQuery
    {
        $places = array_keys($this->visiblePlaces());

        return Automation::offeredQuery()->whereIn('place', $places);
    }

    /**
     * The drafts the search and the filters leave, read once.
     *
     * @return list<ListPageItemData>
     */
    private function shownDrafts(): array
    {
        if (isset($this->readDrafts)) {
            return $this->readDrafts;
        }

        $chosen = $this->chosenFilterValues();

        if (Option::fromValue($this->searchWords())->isDefined() || array_diff_key($chosen, ['chat' => true]) !== []) {
            return $this->readDrafts = [];
        }

        return $this->readDrafts = $this->drafts->of($this->viewer->actor(), Option::fromArraysValue($chosen, 'chat'));
    }

    /**
     * The labels and references of the readable homes, shared by the results and filters.
     *
     * @return array<string, string>
     */
    private function visiblePlaces(): array
    {
        if (! isset($this->visiblePlaces)) {
            $places = Automation::query()->distinct()->pluck('place')->map(strval(...))->values()->all();

            $this->visiblePlaces = $this->places->visiblePlaces($this->viewer->actor(), $places);
        }

        return $this->visiblePlaces;
    }

    /**
     * Keeps a search from revealing the contents of a definition with a private source or destination.
     *
     * @param  ModelQuery<Automation>  $query
     */
    private function limitSearchToReadableDefinitions(ModelQuery $query): void
    {
        $sources = $this->visibleQuery()->whereNotNull('said_place')->distinct()->toBase()
            ->pluck('said_place')->map(strval(...))->values()->all();

        $destinations = $this->visibleQuery()->whereNotNull('destination')->distinct()->toBase()
            ->pluck('destination')->map(strval(...))->values()->all();

        $visible = $this->places->visiblePlaces($this->viewer->actor(), [...$sources, ...$destinations]);
        $references = array_keys($visible);

        foreach (['said_place', 'destination'] as $column) {
            $query->where(static fn (Builder $allowed) => $allowed
                ->whereNull($column)
                ->orWhereIn($column, $references));
        }

        $checkType = TriggerType::Check->value;

        $targets = $this->visibleQuery()->where('trigger->type', $checkType)
            ->select('trigger->target as check_target')->distinct()->toBase()
            ->pluck('check_target')->filter(is_string(?));

        $viewer = $this->viewer->actor();
        $readable = [];

        foreach ($targets as $target) {
            $reference = RecordReference::fromText($target);

            if ($this->checkRunners->allowsTarget($viewer, $reference)) {
                $readable[] = $target;
            }
        }

        $query->where(static fn (Builder $allowed) => $allowed
            ->whereNull('trigger->type')
            ->orWhere('trigger->type', '!=', $checkType)
            ->orWhereIn('trigger->target', $readable));
    }

    /**
     * A filter for one of the list's columns, with its all choice first.
     *
     * @param  string  $name
     * @param  string  $title
     * @param  array<string, string>  $choices
     * @param  string  $column
     * @return ListFilterGroup
     */
    private static function filterGroup(string $name, string $title, array $choices, string $column): ListFilterGroup
    {
        asort($choices, SORT_NATURAL | SORT_FLAG_CASE);

        return new ListFilterGroup(
            $name,
            $title,
            [
                'all' => __('automation.page.all'),
                ...$choices,
            ],
            static function (Builder $query, string $value) use ($column): void {
                if ($value !== 'all') {
                    $query->where($column, $value);
                }
            },
        );
    }
}
