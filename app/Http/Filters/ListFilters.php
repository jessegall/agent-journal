<?php

declare(strict_types=1);

namespace App\Http\Filters;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\ListFilterGroupData;
use App\Http\Data\ListFiltersData;
use App\Http\Data\ListOwnerFilterData;
use App\Http\Data\ListSearchData;
use App\Http\Data\PageLinkData;
use App\Http\Data\PageNoticeData;
use App\Http\Dto\ChosenOwnerGroup;
use App\Http\Dto\OwnerFilter;
use App\Http\Support\ListPageAddress;
use App\Http\Support\OwnerFilterReader;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Optional;

/**
 * What a list page can be narrowed by and what the address chose of it: the page's own groups, those of other domains
 * and the chats its records belong to. Each is read once.
 */
#[ReadsWholeTable('it counts every record for the choice of a list that leaves nothing out')]
final class ListFilters
{
    /**
     * The groups, as first read; none before.
     *
     * @var list<ListFilterGroup>
     */
    private array $groups;

    /**
     * The links of each group by its name, as first counted; none before.
     *
     * @var array<string, list<PageLinkData>>
     */
    private array $choices;

    /**
     * The chats, as first read; none before.
     *
     * @var Option<OwnerFilter>
     */
    private Option $ownerFilter;

    /**
     * @param  ListSource<covariant object>  $source
     * @param  ListPageAddress  $address
     * @param  ListScopes  $scopes
     * @param  OwnerFilterReader  $owners
     * @param  AddedFilterReader  $added
     * @param  Closure(): list<ListFilterGroup>  $ownGroups  the groups the page itself declares
     */
    public function __construct(
        private readonly ListSource $source,
        private readonly ListPageAddress $address,
        private readonly ListScopes $scopes,
        private readonly OwnerFilterReader $owners,
        private readonly AddedFilterReader $added,
        private readonly Closure $ownGroups,
    ) {}

    // ----------[ Chosen ]----------

    /**
     * Narrows the query to what is chosen in each group and to the chosen chat.
     *
     * @param  Builder<covariant Model>  $query
     */
    public function narrow(Builder $query): void
    {
        foreach ($this->groups() as $group) {
            ($group->narrow)($query, $group->chosenIn($this->address));
        }

        foreach ($this->chosenOwners() as $chosen) {
            $chosen->filter($query, $this->source->ownerColumn()->get());
        }
    }

    /**
     * Whether another choice than the first of a group is chosen, or a chat.
     */
    public function isAnyChosen(): bool
    {
        return $this->hasChosenGroup() || $this->chosenOwners()->isDefined();
    }

    /**
     * The chat, or the other group, the address narrows the list to; none for the records of all of them.
     *
     * @return Option<ChosenOwnerGroup>
     */
    public function chosenOwners(): Option
    {
        return Option::fromValue($this->address->groupValue(ListPageAddress::CHAT))
            ->flatMap(fn (): Option => $this->ownerFilter())
            ->flatMap(static fn (OwnerFilter $filter): Option => $filter->chosen);
    }

    /**
     * The words of every choice that is on; none while each group is on its first one and no chat is chosen.
     *
     * @return Option<string>
     */
    public function chosenWords(): Option
    {
        $filters = array_merge(...array_map(array_slice(?, 1), array_values($this->choices())));
        $chosen = array_filter($filters, static fn (PageLinkData $choice): bool => $choice->isCurrent);
        $chat = $this->chosenOwners()->map(static fn (ChosenOwnerGroup $owners): string => $owners->group->label);

        return Option::fromValue(implode(' · ', [...array_column($chosen, 'label'), ...$chat]));
    }

    /**
     * What is chosen in each group that stands on another choice than its first, by the name of the group.
     *
     * @return array<string, string>
     */
    public function chosenValues(): array
    {
        $chosen = [];

        foreach ($this->groups() as $group) {
            $value = $group->chosenIn($this->address);

            if ($value !== $group->firstValue()) {
                $chosen[$group->name] = $value;
            }
        }

        return $chosen;
    }

    /**
     * What is chosen, searched and paged now, as the query of an address; empty for the list as it starts.
     */
    public function state(): string
    {
        return http_build_query($this->address->listValues($this->groupNames()));
    }

    // ----------[ Shown ]----------

    /**
     * The chats and the other groups the list can be narrowed to; none for records that belong to nobody.
     *
     * @return Option<OwnerFilter>
     */
    public function ownerFilter(): Option
    {
        return $this->ownerFilter ??= $this->source->ownerColumn()->map(
            fn (string $column): OwnerFilter => $this->owners->read(
                $this->source,
                $column,
                $this->scopes->applyTo(...),
                $this->address->groupValue(ListPageAddress::CHAT),
            ),
        );
    }

    /**
     * The links of the page's own filter, which its menu has too; empty for a page without one.
     *
     * @return list<PageLinkData>
     */
    public function pageChoices(): array
    {
        return $this->choices()[ListPageAddress::FILTER] ?? [];
    }

    /**
     * The filters as the page shows them, with the address of the list without any.
     *
     * @param  string  $listHref
     * @param  Option<ListSearchData>  $search
     * @param  Option<PageNoticeData>  $noneHere  what stands there when the choices leave nothing
     * @return ListFiltersData
     */
    public function shownAt(string $listHref, Option $search, Option $noneHere): ListFiltersData
    {
        $unfiltered = [ListPageAddress::PAGE, ListPageAddress::CHAT, ...$this->groupNames()];
        $clearHref = $this->address->linkWith(array_fill_keys($unfiltered, null));

        return ListFiltersData::ofChoices(
            rtrim("{$listHref}?{$this->state()}", '?'),
            $this->pageChoices(),
            $search,
            $noneHere,
            new Some($clearHref),
            $this->shownGroups(),
            $this->ownerFilter()->map($this->shownOwnerFilter(...)),
        );
    }

    // ----------[ Internals ]----------

    /**
     * Every group beside the page's own filter, with its links.
     *
     * @return list<ListFilterGroupData>
     */
    private function shownGroups(): array
    {
        $choices = $this->choices();
        $groups = [];

        foreach ($this->groups() as $group) {
            if ($group->name !== ListPageAddress::FILTER) {
                $groups[] = ListFilterGroupData::from([
                    'title' => $group->title,
                    'choices' => $choices[$group->name],
                    'searchHint' => $group->searchField()->getOrCall(Optional::create(...)),
                ]);
            }
        }

        return $groups;
    }

    /**
     * The filter by whose the records are, as the page shows it.
     */
    private function shownOwnerFilter(OwnerFilter $filter): ListOwnerFilterData
    {
        return ListOwnerFilterData::of($filter, $this->address);
    }

    /**
     * The groups the list is narrowed by: the page's own first.
     *
     * @return list<ListFilterGroup>
     */
    private function groups(): array
    {
        return $this->groups ??= [...($this->ownGroups)(), ...$this->addedGroups()];
    }

    /**
     * What other domains let the list be narrowed by; nothing for records the page reads no query of.
     *
     * @return list<ListFilterGroup>
     */
    private function addedGroups(): array
    {
        return $this->source->records()
            ->map($this->scopes->applyTo(...))
            ->map(fn (Builder $records): array => $this->added->groupsFor($records, $this->address))
            ->getOrElse([]);
    }

    /**
     * The values of the address that hold the choices of the groups.
     *
     * @return list<string>
     */
    private function groupNames(): array
    {
        return array_column($this->groups(), 'name');
    }

    /**
     * Whether another choice than the first of a group is chosen.
     */
    private function hasChosenGroup(): bool
    {
        return $this->chosenValues() !== [];
    }

    /**
     * The links of each group by its name.
     *
     * @return array<string, list<PageLinkData>>
     */
    private function choices(): array
    {
        return $this->choices ??= array_combine(
            $this->groupNames(),
            array_map($this->choicesOf(...), $this->groups()),
        );
    }

    /**
     * A link per choice of the group, the chosen one marked current; the first choice leaves the address.
     *
     * @param  ListFilterGroup  $group
     * @return list<PageLinkData>
     */
    private function choicesOf(ListFilterGroup $group): array
    {
        $chosen = $group->chosenIn($this->address);
        $links = [];

        foreach (array_map(strval(...), array_keys($group->choices)) as $value) {
            $href = $this->address->linkWith([
                $group->name => $value === $group->firstValue() ? null : $value,
                ListPageAddress::PAGE => null,
            ]);

            $link = PageLinkData::of($group->choices[$value], $href, $value === $chosen);

            $links[] = $this->countOf($group, $value)->map($link->withCount(...))->getOrElse($link);
        }

        return $links;
    }

    /**
     * How many records the choice leaves; none for a group that does not count them, or a list that cannot.
     *
     * @param  ListFilterGroup  $group
     * @param  string  $value
     * @return Option<int>
     */
    private function countOf(ListFilterGroup $group, string $value): Option
    {
        if (array_key_exists($value, $group->counts)) {
            return new Some($group->counts[$value]);
        }

        if (! $group->isCounted) {
            return new None();
        }

        return $this->source->count(function (Builder $query) use ($group, $value): void {
            ($group->narrow)($this->scopes->applyTo($query), $value);
        });
    }
}
