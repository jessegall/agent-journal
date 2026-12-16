<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Http\Filters\Contracts\ListFilter;
use BackedEnum;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Override;

/**
 * A tool that lists a domain's records a page at a time, narrowed by the domain's own filter; every index answers in
 * one shape: the items of the page, the page, its size and how many records there are in all.
 *
 * @template TModel of Model
 */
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
     * Gives the page of the records the filter leaves.
     */
    final public function handle(Request $request): Response
    {
        $query = $this->query($request);
        $page = max(1, $request->integer('page', 1));
        $size = min(max(1, $request->integer('page_size', self::PAGE_SIZE)), self::PAGE_SIZE_LIMIT);

        $this->filterOf($request->string('filter')->toString())->filter($query);

        $records = $query->paginate($size, ['*'], 'page', $page);
        $items = array_map($this->itemOf(...), $records->items());

        return Response::json([
            'items' => $items,
            'page' => $records->currentPage(),
            'pageSize' => $records->perPage(),
            'total' => $records->total(),
        ]);
    }

    /**
     * The arguments of the tool: the filter, the page and its size.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $filters = array_map(self::valueOf(...), ($this->filterType())::cases());

        return [
            ...$this->arguments($schema),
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
     * One record as the agent reads it.
     *
     * @param  TModel  $record
     * @return array<string, mixed>
     */
    abstract protected function itemOf(Model $record): array;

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
}
