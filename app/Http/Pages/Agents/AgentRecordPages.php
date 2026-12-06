<?php

declare(strict_types=1);

namespace App\Http\Pages\Agents;

use App\Agents\Contracts\AgentRecordList;
use App\Agents\Data\AgentItemPageData;
use App\Http\Contracts\ScrollPages;
use App\Http\Requests\Agents\AgentsRequest;
use Inertia\ScrollMetadata;

/**
 * The pages of one record list of an agent that its tab's infinite scroll grows: the page the request asks for,
 * searched for its words, and whether a next page is left.
 *
 * @implements ScrollPages<AgentItemPageData>
 */
final readonly class AgentRecordPages implements ScrollPages
{
    public function __construct(private AgentRecordList $list, private AgentsRequest $request) {}

    public function resolve(): AgentItemPageData
    {
        $search = $this->request->searchWords();

        $position = $this->request->recordPage();
        $page = $this->list->pageOf($this->request->targetId(), $search, $position);

        return AgentItemPageData::from([
            'items' => $page->items,
            'total' => $page->total,
            'search' => $search,
            'page' => $position->number,
        ]);
    }

    public function itemsField(): string
    {
        return 'items';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        $number = $this->request->recordPage()->number;
        $hasNext = $page->items !== [] && $number * AgentsRequest::RECORD_PAGE_LIMIT < $page->total;
        $next = $hasNext ? $number + 1 : null;
        $previous = $number > 1 ? $number - 1 : null;

        return new ScrollMetadata(AgentsRequest::PAGE, $previous, $next, $number);
    }
}
