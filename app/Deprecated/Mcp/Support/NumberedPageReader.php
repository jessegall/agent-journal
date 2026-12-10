<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Support;

use App\Deprecated\Mcp\Contracts\NumberedPageReader as NumberedPageReaderContract;
use App\Deprecated\Mcp\Data\NextAction;
use App\Deprecated\Mcp\Data\NumberedPageContent;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Exceptions\ContinuationInvalid;
use App\Deprecated\Mcp\Exceptions\ContinuationStale;
use Closure;
use App\Deprecated\Mcp\Support\ResultBudget;
use App\Deprecated\Mcp\Support\RetainedPageStore;
use App\Deprecated\Mcp\Support\ContinuationCodec;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Support\McpReadContinuation;
use App\Deprecated\Mcp\Support\ListedPage;
use App\Deprecated\Mcp\Support\RetainedEntryReader;

/**
 * Answers a numbered list tool: a first page read from the tool's filters, or the continuation of a page the byte
 * budget shortened. A shortened page keeps its remaining references and continues with them, read again under the
 * caller's current authorization, before the next numbered page, which is a new live read.
 *
 * @deprecated
 */
final readonly class NumberedPageReader implements NumberedPageReaderContract
{
    private const string SELECTOR = 'caller';

    public function __construct(
        private ResultBudget $budget,
        private RetainedPageStore $retained,
        private ContinuationCodec $continuations,
    ) {}

    /**
     * @param  Closure(ToolArgumentSet): array<string, mixed>  $filtersOf  the first-page filters, with the page number
     *                                                                     under page
     * @param  Closure(ToolArgumentSet): ListedPage  $read  the owner's reader for those filters
     *
     * @throws ContinuationInvalid
     * @throws ContinuationStale
     */
    public function reply(string $tool, ToolArgumentSet $arguments, Closure $filtersOf, Closure $read): ToolResult
    {
        $cursor = $arguments->continuation();

        if ($cursor === null) {
            return $this->firstPage($arguments, $filtersOf, $read, $tool);
        }

        $continuation = $this->continuations->open($cursor, $tool, self::SELECTOR);

        return $this->continuedPage($continuation, $read);
    }

    /**
     * The cards from the continuation's offset that fit the budget, and the call that goes on: the rest of this page
     * when the budget cut it, else the next numbered page when there is one.
     *
     * @param  RetainedEntryReader<array<string, mixed>>  $retainedCards
     */
    private function fit(
        McpReadContinuation $continuation,
        ListedPage $page,
        RetainedEntryReader $retainedCards,
    ): ToolResult {
        $cards = $retainedCards->records;
        $count = count($cards);

        while ($count > 1 && ! $this->budget->doesPayloadFit(
            $this->payload($page, array_slice($cards, 0, $count), $retainedCards->unavailableCount),
        )) {
            $count--;
        }

        $nextActions = match (true) {
            $count < count($cards) => [
                $this->rest($continuation, $page, $retainedCards->offsets[array_keys($cards)[$count]]),
            ],
            $page->hasNextPage() => [
                new NextAction($continuation->tool, [...$continuation->filters, 'page' => $page->page + 1]),
            ],
            default => [],
        };

        $responseFields = $this->payload($page, array_slice($cards, 0, $count), $retainedCards->unavailableCount);

        return ToolResult::succeeded(
            $responseFields,
            $nextActions,
        );
    }

    private function rest(McpReadContinuation $continuation, ListedPage $page, int $offset): NextAction
    {
        $retainedPageId = $continuation->retainedPageId ?? $this->retained->keep(
            array_map(strval(...), array_keys($page->cards)),
        );

        $cursor = $this->continuations->issue(
            new McpReadContinuation(
                $continuation->tool,
                self::SELECTOR,
                $continuation->filters,
                $offset,
                retainedPageId: $retainedPageId,
            ),
        );

        return new NextAction($continuation->tool, ['continuation' => $cursor]);
    }

    /**
     * @param  array<string, array<string, mixed>>  $cards
     * @return array<string, mixed>
     */
    private function payload(ListedPage $page, array $cards, int $unavailableCount): array
    {
        return NumberedPageContent::from([
            'cards' => array_values($cards),
            'page' => $page->page,
            'perPage' => $page->perPage,
            'total' => $page->total,
            'unavailableCount' => $unavailableCount,
        ])->toArray();
    }

    /**
     * @param  Closure(ToolArgumentSet): array<string, mixed>  $filtersOf
     * @param  Closure(ToolArgumentSet): ListedPage  $read
     */
    private function firstPage(ToolArgumentSet $arguments, Closure $filtersOf, Closure $read, string $tool): ToolResult
    {
        $filters = $filtersOf($arguments);
        $pageArguments = ToolArgumentSet::fromPageFilters($filters);
        $page = $read($pageArguments);

        $firstContinuation = new McpReadContinuation($tool, self::SELECTOR, $filters, 0);
        $entries = RetainedEntryReader::wholePage($page->cards);

        return $this->fit($firstContinuation, $page, $entries);
    }

    /** @param Closure(ToolArgumentSet): ListedPage $read */
    private function continuedPage(McpReadContinuation $continuation, Closure $read): ToolResult
    {
        $retainedPageId = $continuation->retainedPageId ?? throw ContinuationInvalid::unreadable();
        $pageArguments = ToolArgumentSet::fromPageFilters($continuation->filters);
        $page = $read($pageArguments);

        $retainedCards = $this->retained->resolve(
            $retainedPageId,
            $continuation->offset,
            fn (array $references): array => $page->cards,
        );

        return $this->fit(
            $continuation,
            $page,
            $retainedCards,
        );
    }
}
