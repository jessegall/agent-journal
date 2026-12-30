<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\Option;
use App\Engine\Records\Enums\OwnerGroup;
use App\Engine\Records\OwnerChoiceReader;
use App\Engine\Records\RecordOwnerFilter;
use App\Http\Filters\Contracts\ListFilter;
use BackedEnum;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Override;

/**
 * A tool that lists a domain's records a page at a time, narrowed by the domain's own filter; every index answers in
 * one shape: the items of the page, the page, its size and how many records there are in all.
 *
 * @template TModel of Model
 */
#[ReadsWholeTable('a list counts every record it is asked for, and gives its pages in its own order')]
abstract class IndexTool extends JournalTool
{
    /**
     * How many records a page holds when the agent names no size.
     */
    private const int PAGE_SIZE = 20;

    /**
     * The most records a page may hold.
     */
    private const int PAGE_SIZE_LIMIT = 100;

    /**
     * The scope every numbered record takes from MatchesNumber.
     */
    private const string NUMBER_SCOPE = 'withNumber';

    /**
     * Whether the records have a number users call them by, which the list gives beside the id and finds them by.
     */
    protected bool $isNumbered = true;

    /**
     * Whether each record says whose it is, for a list that also gives those of others.
     */
    protected bool $namesOwner = false;

    /**
     * Gives the page of the records the filter leaves.
     */
    final public function handle(
        Request $request,
        RecordOwnerFilter $owners,
        OwnerChoiceReader $choices,
        CurrentActor $current,
        ActorNameReader $names,
    ): Response {
        $query = $this->query($request);

        if ($this->ownerGroups() !== [] && $this->numberIn($request)->isEmpty()) {
            $owner = $choices->read($request->string('owner')->toString(), $this->ownerGroups());

            $owners->limit($query, $owner, $current->actor()->actorId());
        }

        $page = max(1, $request->integer('page', 1));

        $asked = $this->numberIn($request);

        if ($request->filled('filter') || $asked->isEmpty()) {
            $this->filterOf($request->string('filter')->toString())->filter($query);
        }

        $itemOf = $this->identifiedItemOf(...);

        foreach ($asked as $number) {
            $query->scopes([self::NUMBER_SCOPE => $number]);

            $itemOf = $this->detailedItemOf(...);
        }

        $records = $this->pageOf($query, $page, self::pageSizeOf($request));
        $ownerNames = $this->ownerNamesOf($names, $records);
        $facts = $this->pageFactsOf($records->getCollection());
        $items = [];

        foreach ($records->items() as $record) {
            $items[] = [...$itemOf($record), ...self::factsOf($record, $facts), ...self::ownerOf($record, $ownerNames)];
        }

        return Response::json([
            'items' => $items,
            'page' => $records->currentPage(),
            'pageSize' => $records->perPage(),
            'total' => $records->total(),
        ]);
    }

    /**
     * What the page read for the record beside its item; nothing for a record it has none of.
     *
     * @param  Model  $record
     * @param  array<int|string, array<string, mixed>>  $facts
     * @return array<string, mixed>
     */
    private static function factsOf(Model $record, array $facts): array
    {
        return Option::fromArraysValue($facts, $record->getKey())->getOrElse([]);
    }

    /**
     * The name of the actor the record belongs to; nothing for a list that names no owners.
     *
     * @param  Model  $record
     * @param  array<string, string>  $ownerNames
     * @return array<string, string>
     */
    private static function ownerOf(Model $record, array $ownerNames): array
    {
        if ($ownerNames === []) {
            return [];
        }

        return Option::fromArraysValue($ownerNames, $record->getAttribute('actor_id'))
            ->map(static fn (string $name): array => ['owner' => $name])
            ->getOrElse([]);
    }

    /**
     * The number to find; none for records without numbers.
     *
     * @param  Request  $request
     * @return Option<int>
     */
    private function numberIn(Request $request): Option
    {
        return Option::when($this->isNumbered, static fn (): string => $request->string('number')->toString())
            ->flatMap(Option::fromValue(...))
            ->map(intval(...));
    }

    /**
     * How many records a page holds: the number the call names, up to the limit.
     */
    private static function pageSizeOf(Request $request): int
    {
        $requested = max(1, $request->integer('page_size', self::PAGE_SIZE));

        return min($requested, self::PAGE_SIZE_LIMIT);
    }

    /**
     * The arguments of the tool: the filter, the page and its size.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $filters = array_map(self::valueOf(...), ($this->filterType())::cases());

        return [
            ...$this->ownerArgument($schema),
            ...$this->arguments($schema),
            ...$this->numberArgument($schema),
            'filter' => $schema->string()->enum($filters)->description(__('core.mcp.index_tool.filter')),
            'page' => $schema->integer()->description(__('core.mcp.index_tool.page')),
            'page_size' => $schema->integer()->description(__('core.mcp.index_tool.page_size')),
        ];
    }

    /**
     * Every record the tool lists, in its order, before a filter narrows them.
     *
     * @param  Request  $request
     * @return Builder<TModel>
     */
    abstract protected function query(Request $request): Builder;

    /**
     * The page of the records the filter left, in the order of the query; a tool whose order has parts reads the page
     * from each part.
     *
     * @param  Builder<TModel>  $query
     * @param  int  $page
     * @param  int  $size
     * @return LengthAwarePaginator<int, TModel>
     */
    protected function pageOf(Builder $query, int $page, int $size): LengthAwarePaginator
    {
        return $query->paginate($size, ['*'], 'page', $page);
    }

    /**
     * What the items show from elsewhere, by the id of the record. It is read here at once for the whole page, as each
     * item would ask for its own.
     *
     * @param  Collection<int, TModel>  $records
     * @return array<int|string, array<string, mixed>>
     */
    protected function pageFactsOf(Collection $records): array
    {
        return [];
    }

    /**
     * The arguments the tool takes beside the filter and the page, such as the inbox whose messages it lists.
     *
     * @param  JsonSchema  $schema
     * @return array<string, mixed>
     */
    protected function arguments(JsonSchema $schema): array
    {
        return [];
    }

    /**
     * The groups of owners an agent lists the records of; none for records that belong to nobody, such as projects.
     *
     * @return list<OwnerGroup>
     */
    protected function ownerGroups(): array
    {
        return [];
    }

    /**
     * The argument that names the owner of the records to list; none for records that belong to nobody.
     *
     * @param  JsonSchema  $schema
     * @return array<string, mixed>
     */
    private function ownerArgument(JsonSchema $schema): array
    {
        $choices = array_map(self::valueOf(...), $this->ownerGroups());

        if ($choices === []) {
            return [];
        }

        $description = in_array(OwnerGroup::Project->value, $choices, true)
            ? __('core.mcp.index_tool.owner')
            : __('core.mcp.index_tool.owner_without_project');

        return ['owner' => $schema->string()->description($description)];
    }

    /**
     * One record as the agent reads it, beside its id and number.
     *
     * @param  TModel  $record
     * @return array<string, mixed>
     */
    abstract protected function itemOf(Model $record): array;

    /**
     * What an agent reads besides of the one record it requested by its number, such as the brief of a task.
     *
     * @param  TModel  $record
     * @return array<string, mixed>
     */
    protected function detailsOf(Model $record): array
    {
        return [];
    }

    /**
     * The filters the tool narrows by, the one it uses unless another is requested first.
     *
     * @return class-string<ListFilter&BackedEnum>
     */
    abstract protected function filterType(): string;

    /**
     * The filter of the value; the first filter for a value it does not know.
     */
    private function filterOf(string $value): ListFilter
    {
        $type = $this->filterType();

        return $type::tryFrom($value) ?? $type::cases()[0];
    }

    /**
     * The value a filter is named by.
     */
    private static function valueOf(BackedEnum $filter): string|int
    {
        return $filter->value;
    }

    /**
     * The argument that finds one record by its number; none for records without one.
     *
     * @param  JsonSchema  $schema
     * @return array<string, mixed>
     */
    private function numberArgument(JsonSchema $schema): array
    {
        if (! $this->isNumbered) {
            return [];
        }

        return ['number' => $schema->integer()->description(__('core.mcp.index_tool.number'))];
    }

    /**
     * The record with the id every tool takes and the number users call it by.
     *
     * @param  TModel  $record
     * @return array<string, mixed>
     */
    private function identifiedItemOf(Model $record): array
    {
        if (! $this->isNumbered) {
            return $this->itemOf($record);
        }

        return [
            'id' => $record->getKey(),
            'number' => $record->getAttribute('number'),
            ...$this->itemOf($record),
        ];
    }

    /**
     * The record and its details when requested by number.
     *
     * @param  TModel  $record
     * @return array<string, mixed>
     */
    private function detailedItemOf(Model $record): array
    {
        return [...$this->identifiedItemOf($record), ...$this->detailsOf($record)];
    }

    /**
     * The names of the owners, when the list names them.
     *
     * @param  ActorNameReader  $names
     * @param  LengthAwarePaginator<int, TModel>  $records
     * @return array<string, string>
     */
    private function ownerNamesOf(ActorNameReader $names, LengthAwarePaginator $records): array
    {
        if (! $this->namesOwner) {
            return [];
        }

        return $names->namesOfOwners($records->getCollection());
    }
}
