<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Agents\Resolvers;

use App\Agents\Contracts\AgentRecordList;
use App\Agents\Data\AgentItemPageData;
use App\Deprecated\Http\ChildPages\ChildPageRegistry;
use App\Deprecated\Http\Contracts\ScrollPageResolver;
use App\Deprecated\Http\Layouts\Agents\AgentRecordsPageLayout;
use App\Deprecated\Http\Layouts\Agents\AgentShowPageLayout;
use App\Deprecated\Http\Pages\ChildPages\Contracts\ChildPage;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Agents\AgentsRequest;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\ItemNotFoundException;
use Inertia\ScrollMetadata;

/**
 * The page of the record list the address's tab shows, such as the agent's tasks, searched for its words; Inertia's
 * infinite scroll adds each next page.
 *
 * @extends PageDataResolver<AgentItemPageData>
 *
 * @implements ScrollPageResolver<AgentItemPageData>
 */
#[Scoped]
final class AgentRecordsDataResolver extends PageDataResolver implements ScrollPageResolver
{
    public function __construct(
        private readonly ChildPageRegistry $children,
        private readonly AgentsRequest $request,
        private readonly ReflectorFactory $reflectors,
    ) {}

    protected function resolveValue(): AgentItemPageData
    {
        $search = $this->request->searchWords();
        $list = $this->shownList();

        $position = $this->request->recordPage();
        $page = $list->pageOf($this->request->targetId(), $search, $position);

        return AgentItemPageData::from([
            'items' => $page->items,
            'total' => $page->total,
            'search' => $search,
            'page' => $position->number,
        ]);
    }

    public static function itemsField(): string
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

    /**
     * The record list of the agent's tab the request's route opens; only those tabs name this resolver.
     */
    private function shownList(): AgentRecordList
    {
        foreach ($this->children->childrenOf(AgentShowPageLayout::class) as $tab) {
            if ($this->matchesRecordsPage($tab)) {
                $layout = $this->reflectors->make($tab)->name();

                return $this->children->recordListOf($layout);
            }
        }

        throw new ItemNotFoundException();
    }

    /**
     * @param  class-string<ChildPage>  $tab
     *
     * @phpstan-assert-if-true =class-string<AgentRecordsPageLayout&ChildPage> $tab
     */
    private function matchesRecordsPage(string $tab): bool
    {
        return $this->reflectors->isSubclassOf($tab, AgentRecordsPageLayout::class)
            && $this->request->routeIs($tab::route());
    }
}
